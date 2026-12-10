<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Player;
use App\Models\Transaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // Read the configured daily reset time (default: 18:00 / 6:00 PM)
    private function getResetTime(): string
    {
        $path = storage_path('app/game_settings.json');

        if (file_exists($path)) {
            $data = json_decode(file_get_contents($path), true);
            if (!empty($data['reset_time']) && preg_match('/^\d{2}:\d{2}$/', $data['reset_time'])) {
                return $data['reset_time'];
            }
        }

        return '18:00';
    }

    // Determine the active game date: entries at or after cutoff (e.g., 6:00 PM) belong to tomorrow's sheet
    private function getGameDate(): string
    {
        $now = Carbon::now();
        $resetTime = $this->getResetTime();
        [$hour, $minute] = array_map('intval', explode(':', $resetTime));
        $cutoff = $now->copy()->setTime($hour, $minute, 0);

        return $now->greaterThanOrEqualTo($cutoff)
            ? $now->copy()->addDay()->toDateString()
            : $now->toDateString();
    }

    // Get the exact 24-hour window: previous day cutoff to current game date before cutoff
    private function getGameWindow(string $gameDate): array
    {
        $resetTime = $this->getResetTime();
        [$hour, $minute] = array_map('intval', explode(':', $resetTime));

        $start = Carbon::parse($gameDate)->subDay()->setTime($hour, $minute, 0);
        $end = $start->copy()->addDay()->subSecond();

        return [$start, $end];
    }
    // Get the 30-hour payment window (24h game sheet + 6h buffer until 11:59:59 PM)
    private function getPaymentWindow(string $gameDate): array
    {
        $resetTime = $this->getResetTime();
        [$hour, $minute] = array_map('intval', explode(':', $resetTime));

        $start = Carbon::parse($gameDate)->subDay()->setTime($hour, $minute, 0);
        $end = $start->copy()->addHours(30)->subSecond();

        return [$start, $end];
    }

    // Calculate each player's paid amount within the 30-hour window and total due as of that date
    private function getPlayerHistoryMetrics(array $playerIds, string $selectedDate, Carbon $payStart, Carbon $payEnd): array
    {
        if (empty($playerIds)) {
            return [];
        }

        // Sum payments made by each player within the 30-hour window
        $paidInWindow = Payment::whereIn('player_id', $playerIds)
            ->whereBetween('created_at', [$payStart, $payEnd])
            ->selectRaw('player_id, SUM(amount) as total_paid')
            ->groupBy('player_id')
            ->pluck('total_paid', 'player_id');

        // Sum transactions occurring on future game sheets after selectedDate
        $futureTransactions = Transaction::whereIn('player_id', $playerIds)
            ->where('game_date', '>', $selectedDate)
            ->selectRaw('player_id, SUM(total_amount) as total_future_tx')
            ->groupBy('player_id')
            ->pluck('total_future_tx', 'player_id');

        // Sum payments occurring after the 30-hour payment window ended
        $futurePayments = Payment::whereIn('player_id', $playerIds)
            ->where('created_at', '>', $payEnd)
            ->selectRaw('player_id, SUM(amount) as total_future_pay')
            ->groupBy('player_id')
            ->pluck('total_future_pay', 'player_id');

        $players = Player::whereIn('id', $playerIds)->pluck('balance', 'id');

        $metrics = [];
        foreach ($playerIds as $playerId) {
            $currentBalance = (float) ($players[$playerId] ?? 0);
            $futureTx = (float) ($futureTransactions[$playerId] ?? 0);
            $futurePay = (float) ($futurePayments[$playerId] ?? 0);

            // Reconstruct the player's exact balance as of the end of the 30-hour payment window
            $balanceAsOfDate = $currentBalance + $futureTx - $futurePay;

            $metrics[$playerId] = [
                'paid_amount' => (float) ($paidInWindow[$playerId] ?? 0),
                'due_amount' => $balanceAsOfDate < 0 ? abs($balanceAsOfDate) : 0,
            ];
        }

        return $metrics;
    }

    // Update the daily square sheet start/reset time
    public function updateResetTime(Request $request)
    {
        $request->validate([
            'reset_time' => 'required|date_format:H:i',
        ]);

        $path = storage_path('app/game_settings.json');
        file_put_contents($path, json_encode([
            'reset_time' => $request->reset_time,
        ], JSON_PRETTY_PRINT));

        $formattedTime = Carbon::createFromFormat('H:i', $request->reset_time)->format('h:i A');

        return back()->with('success', "Daily sheet start time updated to {$formattedTime}!");
    }

    public function index()
    {
        $gameDate = $this->getGameDate();
        $resetTime = $this->getResetTime();

        // Fetch raw transactions for the current game date
        $rawTransactions = Transaction::with('player')
            ->where('game_date', $gameDate)
            ->latest()
            ->get();

        // Group transactions by player and exact creation minute
        $transactions = $rawTransactions->groupBy(function ($item) {
            return $item->player_id . '-' . $item->created_at->format('Y-m-d H:i');
        })->map(function ($group) {
            $boxes = [];
            foreach ($group as $item) {
                $boxes[] = str_pad($item->box_number, 2, '0', STR_PAD_LEFT) . ' (x' . $item->quantity . ')';
            }

            return (object) [
                'created_at' => $group->first()->created_at,
                'player' => $group->first()->player,
                'combined_boxes' => implode(', ', $boxes),
                'total_amount' => $group->sum('total_amount'),
                'items' => $group->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'box_number' => $item->box_number,
                        'quantity' => $item->quantity,
                        'total_amount' => $item->total_amount,
                    ];
                })->values()->toArray(),
            ];
        })->values();

        // Summary calculations within the active 24-hour game window
        $totalRevenue = $rawTransactions->sum('total_amount');
        [$windowStart, $windowEnd] = $this->getGameWindow($gameDate);
        $cashCollected = Payment::whereBetween('created_at', [$windowStart, $windowEnd])->sum('amount');
        $dailyPending = max(0, $totalRevenue - $cashCollected);
        $totalBoxes = $rawTransactions->sum('quantity');

        // Live board stats (00-99)
        $boxStats = Transaction::where('game_date', $gameDate)
            ->selectRaw('box_number, SUM(quantity) as total_sold')
            ->groupBy('box_number')
            ->pluck('total_sold', 'box_number')
            ->toArray();

        // Build per-player daily summaries for WhatsApp clipboard copy
        $playerDailySummaries = $this->buildPlayerDailySummaries($rawTransactions, $gameDate);

        return view('dashboard', compact(
            'transactions',
            'totalRevenue',
            'cashCollected',
            'dailyPending',
            'totalBoxes',
            'boxStats',
            'gameDate',
            'resetTime',
            'playerDailySummaries'
        ));
    }

    public function store(Request $request)
    {
        // Validate form inputs
        $request->validate([
            'player_name' => 'required|string|max:255',
            'box_number' => 'required|array',
            'box_number.*' => 'required|integer|min:0|max:99',
            'quantity' => 'required|array',
            'quantity.*' => 'required|integer|min:1|max:20',
            'cash_paid' => 'required|numeric|min:0',
        ]);

        $gameDate = $this->getGameDate();
        $unitPrice = 100; // Price per single sheet

        DB::beginTransaction();

        try {
            $playerName = trim($request->player_name);

            // Find existing player or create a new record
            $player = Player::firstOrCreate(
                ['name' => $playerName],
                ['balance' => 0]
            );

            $totalGameCost = 0;

            // Process each box transaction
            foreach ($request->box_number as $index => $boxNo) {
                $qty = $request->quantity[$index];
                $cost = $qty * $unitPrice;
                $totalGameCost += $cost;

                // Enforce the 20-sheet maximum limit per box
                $soldQty = Transaction::where('game_date', $gameDate)
                    ->where('box_number', $boxNo)
                    ->lockForUpdate()
                    ->sum('quantity');

                $available = 20 - $soldQty;

                if ($qty > $available) {
                    throw new \Exception("Box No {$boxNo} only has {$available} sheets available.");
                }

                Transaction::create([
                    'game_date' => $gameDate,
                    'player_id' => $player->id,
                    'box_number' => $boxNo,
                    'quantity' => $qty,
                    'total_amount' => $cost,
                ]);
            }

            // Restrict overpayments exceeding total bill plus prior debt
            $pastDebt = $player->balance < 0 ? abs($player->balance) : 0;
            $maximumPayable = $totalGameCost + $pastDebt;

            if ($request->cash_paid > $maximumPayable) {
                throw new \Exception("Overpayment restricted. Total Due is Rs. {$maximumPayable} (Bill: Rs. {$totalGameCost} + Debt: Rs. {$pastDebt}). Advance payments are not allowed.");
            }

            // Record payment if cash was received
            if ($request->cash_paid > 0) {
                Payment::create([
                    'player_id' => $player->id,
                    'amount' => $request->cash_paid,
                    'type' => 'Game Payment',
                ]);
            }

            // Update player balance
            $player->balance = $player->balance - $totalGameCost + $request->cash_paid;
            $player->save();

            DB::commit();
            return back()->with('success', 'Entry & Payment Saved Successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    // Search players for autocomplete dropdowns
    public function searchPlayers(Request $request)
    {
        $query = $request->get('q');

        if (!$query) {
            return response()->json([]);
        }

        $players = Player::where('name', 'LIKE', '%' . $query . '%')
            ->limit(10)
            ->get(['id', 'name', 'balance']);

        return response()->json($players);
    }

    public function directoryIndex(Request $request)
    {
        $search = $request->query('search');
        $activeGameDate = $this->getGameDate();

        $players = Player::when($search, function ($query, $search) {
            return $query->where('name', 'LIKE', '%' . $search . '%');
        })->orderBy('name')->get();

        // Calculate total pending debt across all players
        $totalPendingPayments = abs(Player::where('balance', '<', 0)->sum('balance'));

        return view('directory', compact('players', 'search', 'totalPendingPayments', 'activeGameDate'));
    }

    public function playerDetails($id)
    {
        $player = Player::findOrFail($id);

        return response()->json([
            'id' => $player->id,
            'name' => $player->name,
            'balance' => $player->balance,
        ]);
    }

    public function settleDebt(Request $request)
    {
        $request->validate([
            'player_id' => 'required|exists:players,id',
            'amount' => 'required|numeric|min:1',
        ]);

        DB::beginTransaction();

        try {
            $player = Player::lockForUpdate()->findOrFail($request->player_id);

            $dueAmount = $player->balance < 0 ? abs($player->balance) : 0;

            if ($dueAmount == 0) {
                throw new \Exception("This player has no pending debts.");
            }

            if ($request->amount > $dueAmount) {
                throw new \Exception("Cannot pay more than the total due (Rs. {$dueAmount}).");
            }

            Payment::create([
                'player_id' => $player->id,
                'amount' => $request->amount,
                'type' => 'Debt Settlement',
            ]);

            $player->balance = $player->balance + $request->amount;
            $player->save();

            DB::commit();
            return back()->with('success', 'Debt settled successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function historyIndex(Request $request)
    {
        $activeGameDate = $this->getGameDate();
        $selectedDate = $request->query('date', $activeGameDate);
        $search = $request->query('search');

        [$payStart, $payEnd] = $this->getPaymentWindow($selectedDate);

        // Summaries for the selected game sheet using the 30-hour payment window
        $allDayTransactions = Transaction::with('player')->where('game_date', $selectedDate)->get();
        $totalRevenue = $allDayTransactions->sum('total_amount');
        $totalBoxes = $allDayTransactions->sum('quantity');
        $cashCollected = Payment::whereBetween('created_at', [$payStart, $payEnd])->sum('amount');
        $dailyPending = max(0, $totalRevenue - $cashCollected);
        $playerDailySummaries = $this->buildPlayerDailySummaries($allDayTransactions, $selectedDate);

        // Fetch and group transactions with optional player search
        $txQuery = Transaction::with('player')->where('game_date', $selectedDate);
        if ($search) {
            $txQuery->whereHas('player', function ($q) use ($search) {
                $q->where('name', 'LIKE', '%' . $search . '%');
            });
        }
        $rawTransactions = $txQuery->latest()->get();

        // Precompute paid amount and historical due amount for all players in the table
        $playerIds = $rawTransactions->pluck('player_id')->unique()->values()->toArray();
        $playerMetrics = $this->getPlayerHistoryMetrics($playerIds, $selectedDate, $payStart, $payEnd);

        $groupedTransactions = $rawTransactions->groupBy(function ($item) {
            return $item->player_id . '-' . $item->created_at->format('Y-m-d H:i');
        })->map(function ($group) use ($playerMetrics) {
            $boxes = [];
            foreach ($group as $item) {
                $boxes[] = str_pad($item->box_number, 2, '0', STR_PAD_LEFT) . ' (x' . $item->quantity . ')';
            }
            $playerId = $group->first()->player_id;

            return (object) [
                'created_at' => $group->first()->created_at,
                'player' => $group->first()->player,
                'combined_boxes' => implode(', ', $boxes),
                'total_amount' => $group->sum('total_amount'),
                'paid_amount' => $playerMetrics[$playerId]['paid_amount'] ?? 0,
                'due_amount' => $playerMetrics[$playerId]['due_amount'] ?? 0,
            ];
        })->values();

        // Manually paginate the grouped collection
        $txPage = $request->input('tx_page', 1);
        $txPerPage = 20;
        $transactions = new LengthAwarePaginator(
            $groupedTransactions->forPage($txPage, $txPerPage),
            $groupedTransactions->count(),
            $txPerPage,
            $txPage,
            ['path' => $request->url(), 'query' => $request->query(), 'pageName' => 'tx_page']
        );

        // Fetch paginated payments within the 30-hour payment window with optional player search
        $payQuery = Payment::with('player')->whereBetween('created_at', [$payStart, $payEnd]);
        if ($search) {
            $payQuery->whereHas('player', function ($q) use ($search) {
                $q->where('name', 'LIKE', '%' . $search . '%');
            });
        }
        $payments = $payQuery->latest()->paginate(20, ['*'], 'pay_page')->appends($request->query());

        return view('history', compact(
            'activeGameDate',
            'selectedDate',
            'totalRevenue',
            'totalBoxes',
            'cashCollected',
            'dailyPending',
            'transactions',
            'payments',
            'search',
            'playerDailySummaries'
        ));
    }

    // Generate and directly download a PDF report for the selected game date
    public function downloadHistory(Request $request)
    {
        $selectedDate = $request->query('date', $this->getGameDate());
        $search = $request->query('search');

        [$windowStart, $windowEnd] = $this->getGameWindow($selectedDate);
        [$payStart, $payEnd] = $this->getPaymentWindow($selectedDate);

        // Calculate summary card metrics using the 30-hour payment window
        $allDayTransactions = Transaction::with('player')->where('game_date', $selectedDate)->get();
        $totalRevenue = $allDayTransactions->sum('total_amount');
        $totalBoxes = $allDayTransactions->sum('quantity');
        $cashCollected = Payment::whereBetween('created_at', [$payStart, $payEnd])->sum('amount');
        $dailyPending = max(0, $totalRevenue - $cashCollected);

        // Fetch and group all game entries for the selected date
        $txQuery = Transaction::with('player')->where('game_date', $selectedDate);
        if ($search) {
            $txQuery->whereHas('player', function ($q) use ($search) {
                $q->where('name', 'LIKE', '%' . $search . '%');
            });
        }
        $rawTransactions = $txQuery->oldest()->get();

        // Precompute paid amount and historical due amount for all players in the report
        $playerIds = $rawTransactions->pluck('player_id')->unique()->values()->toArray();
        $playerMetrics = $this->getPlayerHistoryMetrics($playerIds, $selectedDate, $payStart, $payEnd);

        $transactions = $rawTransactions->groupBy(function ($item) {
            return $item->player_id . '-' . $item->created_at->format('Y-m-d H:i');
        })->map(function ($group) use ($playerMetrics) {
            $boxes = [];
            foreach ($group as $item) {
                $boxes[] = str_pad($item->box_number, 2, '0', STR_PAD_LEFT) . ' (x' . $item->quantity . ')';
            }
            $playerId = $group->first()->player_id;

            return (object) [
                'created_at' => $group->first()->created_at,
                'player' => $group->first()->player,
                'combined_boxes' => implode(', ', $boxes),
                'total_amount' => $group->sum('total_amount'),
                'paid_amount' => $playerMetrics[$playerId]['paid_amount'] ?? 0,
                'due_amount' => $playerMetrics[$playerId]['due_amount'] ?? 0,
            ];
        })->values();

        // Fetch all payments within the 30-hour payment window
        $payQuery = Payment::with('player')->whereBetween('created_at', [$payStart, $payEnd]);
        if ($search) {
            $payQuery->whereHas('player', function ($q) use ($search) {
                $q->where('name', 'LIKE', '%' . $search . '%');
            });
        }
        $payments = $payQuery->oldest()->get();

        $generatedAt = Carbon::now()->format('Y-m-d h:i A');
        $fileName = "History_Report_{$selectedDate}.pdf";

        // Resolve DomPDF through the Laravel service container and stream as a direct PDF download
        $pdf = app('dompdf.wrapper');
        $pdf->loadView('history-report', compact(
            'selectedDate',
            'windowStart',
            'windowEnd',
            'payStart',
            'payEnd',
            'totalRevenue',
            'cashCollected',
            'dailyPending',
            'totalBoxes',
            'transactions',
            'payments',
            'generatedAt',
            'search'
        ))->setPaper('a4', 'portrait');

        return $pdf->download($fileName);
    }
   

    public function playerProfile(Request $request)
    {
        $playerId = $request->query('player_id');

        $player = null;
        $transactions = collect();
        $payments = collect();
        $lifetimeSpent = 0;
        $totalGames = 0;

        if ($playerId) {
            $player = Player::findOrFail($playerId);

            $lifetimeSpent = Transaction::where('player_id', $playerId)->sum('total_amount');
            $totalGames = Transaction::where('player_id', $playerId)->distinct('game_date')->count('game_date');

            $rawTransactions = Transaction::where('player_id', $playerId)->latest()->get();
            $groupedTransactions = $rawTransactions->groupBy(function ($item) {
                return $item->created_at->format('Y-m-d H:i');
            })->map(function ($group) {
                $boxes = [];
                foreach ($group as $item) {
                    $boxes[] = str_pad($item->box_number, 2, '0', STR_PAD_LEFT) . ' (x' . $item->quantity . ')';
                }
                return (object) [
                    'created_at' => $group->first()->created_at,
                    'game_date' => $group->first()->game_date,
                    'combined_boxes' => implode(', ', $boxes),
                    'total_amount' => $group->sum('total_amount'),
                ];
            })->values();

            $txPage = $request->input('tx_page', 1);
            $txPerPage = 20;
            $transactions = new LengthAwarePaginator(
                $groupedTransactions->forPage($txPage, $txPerPage),
                $groupedTransactions->count(),
                $txPerPage,
                $txPage,
                ['path' => $request->url(), 'query' => $request->query(), 'pageName' => 'tx_page']
            );

            $payments = Payment::where('player_id', $playerId)
                ->latest()
                ->paginate(20, ['*'], 'pay_page')
                ->appends($request->query());
        }

        return view('player-profile', compact('player', 'transactions', 'payments', 'lifetimeSpent', 'totalGames'));
    }

    public function addOpeningDebt(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'opening_debt' => 'required|numeric|min:0',
        ]);

        DB::beginTransaction();

        try {
            $playerName = trim($request->name);

            // Find existing player or create a new record with zero balance
            $player = Player::lockForUpdate()->where('name', $playerName)->first();

            if (!$player) {
                $player = Player::create([
                    'name' => $playerName,
                    'balance' => 0,
                ]);
            }

            // Deduct opening debt to store pending dues as a negative balance
            if ($request->opening_debt > 0) {
                $player->balance -= $request->opening_debt;
                $player->save();
            }

            DB::commit();
            return back()->with('success', "Opening debt recorded for {$player->name} successfully!");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to save opening debt: ' . $e->getMessage()]);
        }
    }

    private function buildPlayerDailySummaries($transactions, string $date): array
    {
        return $transactions->groupBy('player_id')->map(function ($playerTxs) use ($date) {
            $player = $playerTxs->first()->player;

            // Aggregate quantities per box number for the selected game date
            $boxes = $playerTxs->groupBy('box_number')
                ->sortKeys()
                ->map(function ($boxTxs, $boxNumber) {
                    return [
                        'box' => str_pad($boxNumber, 2, '0', STR_PAD_LEFT),
                        'qty' => $boxTxs->sum('quantity'),
                        'amount' => $boxTxs->sum('total_amount'),
                    ];
                })->values()->toArray();

            return [
                'name' => $player->name,
                'date' => $date,
                'boxes' => $boxes,
                'total_squares' => $playerTxs->sum('quantity'),
                'total_amount' => $playerTxs->sum('total_amount'),
                'pending_due' => $player->balance < 0 ? abs($player->balance) : 0,
            ];
        })->toArray();
    }

    // Update an individual transaction's box number or quantity and recalculate player balance
    public function updateTransaction(Request $request, $id)
    {
        $request->validate([
            'box_number' => 'required|integer|min:0|max:99',
            'quantity' => 'required|integer|min:1|max:20',
        ]);

        $unitPrice = 100;

        DB::beginTransaction();

        try {
            $transaction = Transaction::lockForUpdate()->findOrFail($id);
            $player = Player::lockForUpdate()->findOrFail($transaction->player_id);

            $newBox = (int) $request->box_number;
            $newQty = (int) $request->quantity;

            // Check box availability for the transaction's game date excluding this record
            $otherSoldQty = Transaction::where('game_date', $transaction->game_date)
                ->where('box_number', $newBox)
                ->where('id', '!=', $transaction->id)
                ->lockForUpdate()
                ->sum('quantity');

            $available = 20 - $otherSoldQty;

            if ($newQty > $available) {
                throw new \Exception("Box No " . str_pad($newBox, 2, '0', STR_PAD_LEFT) . " only has {$available} sheets available.");
            }

            $oldAmount = $transaction->total_amount;
            $newAmount = $newQty * $unitPrice;

            $transaction->box_number = $newBox;
            $transaction->quantity = $newQty;
            $transaction->total_amount = $newAmount;
            $transaction->save();

            // Adjust player balance by the cost difference
            $player->balance += ($oldAmount - $newAmount);
            $player->save();

            DB::commit();
            return back()->with('success', 'Transaction updated and player balance adjusted!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    // Delete an individual transaction and refund its cost to the player's balance
    public function deleteTransaction($id)
    {
        DB::beginTransaction();

        try {
            $transaction = Transaction::lockForUpdate()->findOrFail($id);
            $player = Player::lockForUpdate()->findOrFail($transaction->player_id);

            // Reverse the transaction cost from player balance
            $player->balance += $transaction->total_amount;
            $player->save();

            $transaction->delete();

            DB::commit();
            return back()->with('success', 'Transaction deleted and player balance updated!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to delete transaction: ' . $e->getMessage()]);
        }
    }

    // Display bookings active on the selected date (respecting start_date and Book Until date)
    public function bookingsIndex(Request $request)
    {
        $activeGameDate = $this->getGameDate();
        $selectedDate = $request->query('date', $activeGameDate);

        // Fetch bookings that have started on or before selectedDate and have not expired
        $bookings = Booking::with('player')
            ->where('start_date', '<=', $selectedDate)
            ->where(function ($query) use ($selectedDate) {
                $query->where('is_recurring', true)
                    ->orWhere('booking_date', '>=', $selectedDate);
            })
            ->orderByDesc('is_recurring')
            ->orderBy('box_number')
            ->get();

        // Count bookings eligible for the active game date that have not been applied yet
        $pendingTodayCount = Booking::where('start_date', '<=', $activeGameDate)
            ->where(function ($query) use ($activeGameDate) {
                $query->where('is_recurring', true)
                    ->orWhere('booking_date', '>=', $activeGameDate);
            })
            ->where(function ($query) use ($activeGameDate) {
                $query->whereNull('last_applied_date')
                    ->orWhere('last_applied_date', '!=', $activeGameDate);
            })
            ->count();

        return view('bookings', compact(
            'bookings',
            'selectedDate',
            'activeGameDate',
            'pendingTodayCount'
        ));
    }

    // Create a new daily recurring or "Book Until Date" booking with 20-sheet limit validation
    public function storeBooking(Request $request)
    {
        $activeGameDate = $this->getGameDate();
        $isRecurring = $request->boolean('is_recurring');

        $request->validate([
            'player_name' => 'required|string|max:255',
            'box_number' => 'required|integer|min:0|max:99',
            'quantity' => 'required|integer|min:1|max:20',
            'booking_date' => $isRecurring
                ? 'nullable|date'
                : 'required|date|after_or_equal:' . $activeGameDate,
        ], [
            'booking_date.after_or_equal' => "Book Until date cannot be earlier than the active game date ({$activeGameDate}).",
        ]);

        $boxNo = (int) $request->box_number;
        $qty = (int) $request->quantity;
        $endDate = $isRecurring ? null : $request->booking_date;

        // Check total booked quantity across overlapping active bookings for this box
        $overlappingQuery = Booking::where('box_number', $boxNo)
            ->where(function ($query) use ($activeGameDate) {
                $query->where('is_recurring', true)
                    ->orWhere('booking_date', '>=', $activeGameDate);
            });

        if (!$isRecurring) {
            $overlappingQuery->where('start_date', '<=', $endDate);
        }

        $bookedQty = $overlappingQuery->sum('quantity');
        $remaining = max(0, 20 - $bookedQty);

        if ($qty > $remaining) {
            $boxLabel = str_pad($boxNo, 2, '0', STR_PAD_LEFT);
            return back()->withErrors([
                'error' => "Box No {$boxLabel} only has {$remaining} sheets available for booking ({$bookedQty} already booked).",
            ]);
        }

        $player = Player::firstOrCreate(
            ['name' => trim($request->player_name)],
            ['balance' => 0]
        );

        Booking::create([
            'player_id' => $player->id,
            'box_number' => $boxNo,
            'quantity' => $qty,
            'start_date' => $activeGameDate,
            'booking_date' => $endDate,
            'is_recurring' => $isRecurring,
        ]);

        return back()->with('success', 'Booking saved successfully!');
    }

    

    // Update an existing booking, revert any applied entry on the active live board, and re-enable Apply Now
    public function updateBooking(Request $request, $id)
    {
        $activeGameDate = $this->getGameDate();
        $isRecurring = $request->boolean('is_recurring');

        $request->validate([
            'box_number' => 'required|integer|min:0|max:99',
            'quantity' => 'required|integer|min:1|max:20',
            'booking_date' => $isRecurring
                ? 'nullable|date'
                : 'required|date|after_or_equal:' . $activeGameDate,
        ], [
            'booking_date.after_or_equal' => "Book Until date cannot be earlier than the active game date ({$activeGameDate}).",
        ]);

        DB::beginTransaction();

        try {
            $booking = Booking::lockForUpdate()->findOrFail($id);
            $boxNo = (int) $request->box_number;
            $qty = (int) $request->quantity;
            $startDate = $booking->start_date ?? $activeGameDate;
            $endDate = $isRecurring ? null : $request->booking_date;

            // Check total booked quantity across other overlapping bookings for this box
            $overlappingQuery = Booking::where('box_number', $boxNo)
                ->where('id', '!=', $booking->id)
                ->where(function ($query) use ($startDate) {
                    $query->where('is_recurring', true)
                        ->orWhere('booking_date', '>=', $startDate);
                });

            if (!$isRecurring) {
                $overlappingQuery->where('start_date', '<=', $endDate);
            }

            $bookedQty = $overlappingQuery->sum('quantity');
            $remaining = max(0, 20 - $bookedQty);

            if ($qty > $remaining) {
                $boxLabel = str_pad($boxNo, 2, '0', STR_PAD_LEFT);
                throw new \Exception("Box No {$boxLabel} only has {$remaining} sheets available for booking ({$bookedQty} already booked).");
            }

            $wasAppliedToday = ($booking->last_applied_date === $activeGameDate);

            // If this booking was already applied to today's live board, remove that transaction and refund balance
            if ($wasAppliedToday) {
                $appliedTx = Transaction::where('game_date', $activeGameDate)
                    ->where('player_id', $booking->player_id)
                    ->where('box_number', $booking->box_number)
                    ->where('quantity', $booking->quantity)
                    ->lockForUpdate()
                    ->latest()
                    ->first();

                if ($appliedTx) {
                    $player = Player::lockForUpdate()->findOrFail($booking->player_id);
                    $player->balance += $appliedTx->total_amount;
                    $player->save();
                    $appliedTx->delete();
                }
            }

            // Save updated booking details and reset last_applied_date so Apply Now becomes enabled
            $booking->update([
                'box_number' => $boxNo,
                'quantity' => $qty,
                'booking_date' => $endDate,
                'is_recurring' => $isRecurring,
                'last_applied_date' => $wasAppliedToday ? null : $booking->last_applied_date,
            ]);

            DB::commit();

            $message = $wasAppliedToday
                ? "Booking updated and live board refreshed. Click 'Apply Now' to apply the updated entry to {$activeGameDate}!"
                : 'Booking updated successfully!';

            return back()->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    // Delete a booking and remove its applied entry from the active daily live board if present
    public function deleteBooking($id)
    {
        $activeGameDate = $this->getGameDate();

        DB::beginTransaction();

        try {
            $booking = Booking::lockForUpdate()->findOrFail($id);

            // Revert the transaction on today's live board and refund the player's balance if already applied
            if ($booking->last_applied_date === $activeGameDate) {
                $appliedTx = Transaction::where('game_date', $activeGameDate)
                    ->where('player_id', $booking->player_id)
                    ->where('box_number', $booking->box_number)
                    ->where('quantity', $booking->quantity)
                    ->lockForUpdate()
                    ->latest()
                    ->first();

                if ($appliedTx) {
                    $player = Player::lockForUpdate()->findOrFail($booking->player_id);
                    $player->balance += $appliedTx->total_amount;
                    $player->save();
                    $appliedTx->delete();
                }
            }

            $booking->delete();

            DB::commit();
            return back()->with('success', 'Booking deleted and daily live board updated!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to delete booking: ' . $e->getMessage()]);
        }
    }

    // Apply a single eligible booking to the currently active game sheet
    public function applySingleBooking($id)
    {
        $gameDate = $this->getGameDate();
        $unitPrice = 100;

        DB::beginTransaction();

        try {
            $booking = Booking::with('player')->lockForUpdate()->findOrFail($id);

            $isEligible = $booking->start_date <= $gameDate
                && ($booking->is_recurring || $booking->booking_date >= $gameDate);

            if (!$isEligible) {
                throw new \Exception("This booking is not active for {$gameDate}.");
            }

            if ($booking->last_applied_date === $gameDate) {
                throw new \Exception("This booking has already been applied to {$gameDate}.");
            }

            $soldQty = Transaction::where('game_date', $gameDate)
                ->where('box_number', $booking->box_number)
                ->lockForUpdate()
                ->sum('quantity');

            $available = 20 - $soldQty;

            if ($booking->quantity > $available) {
                throw new \Exception("Box No " . str_pad($booking->box_number, 2, '0', STR_PAD_LEFT) . " only has {$available} sheets available.");
            }

            $cost = $booking->quantity * $unitPrice;

            Transaction::create([
                'game_date' => $gameDate,
                'player_id' => $booking->player_id,
                'box_number' => $booking->box_number,
                'quantity' => $booking->quantity,
                'total_amount' => $cost,
            ]);

            $player = Player::lockForUpdate()->findOrFail($booking->player_id);
            $player->balance -= $cost;
            $player->save();

            $booking->last_applied_date = $gameDate;
            $booking->save();

            DB::commit();
            return back()->with('success', "Booking applied to {$gameDate} sheet!");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    // Apply all pending active bookings for the active game date at once
    public function applyTodayBookings()
    {
        $gameDate = $this->getGameDate();
        $unitPrice = 100;
        $appliedCount = 0;
        $skippedMessages = [];

        $pendingBookings = Booking::with('player')
            ->where('start_date', '<=', $gameDate)
            ->where(function ($query) use ($gameDate) {
                $query->where('is_recurring', true)
                    ->orWhere('booking_date', '>=', $gameDate);
            })
            ->where(function ($query) use ($gameDate) {
                $query->whereNull('last_applied_date')
                    ->orWhere('last_applied_date', '!=', $gameDate);
            })
            ->get();

        if ($pendingBookings->isEmpty()) {
            return back()->withErrors(['error' => "No pending bookings to apply for {$gameDate}."]);
        }

        DB::beginTransaction();

        try {
            foreach ($pendingBookings as $booking) {
                $soldQty = Transaction::where('game_date', $gameDate)
                    ->where('box_number', $booking->box_number)
                    ->lockForUpdate()
                    ->sum('quantity');

                $available = 20 - $soldQty;

                if ($booking->quantity > $available) {
                    $boxLabel = str_pad($booking->box_number, 2, '0', STR_PAD_LEFT);
                    $skippedMessages[] = "{$booking->player->name} (Box {$boxLabel} only has {$available} left)";
                    continue;
                }

                $cost = $booking->quantity * $unitPrice;

                Transaction::create([
                    'game_date' => $gameDate,
                    'player_id' => $booking->player_id,
                    'box_number' => $booking->box_number,
                    'quantity' => $booking->quantity,
                    'total_amount' => $cost,
                ]);

                $player = Player::lockForUpdate()->findOrFail($booking->player_id);
                $player->balance -= $cost;
                $player->save();

                $booking->last_applied_date = $gameDate;
                $booking->save();

                $appliedCount++;
            }

            DB::commit();

            if (!empty($skippedMessages)) {
                return back()->withErrors([
                    'error' => "Applied {$appliedCount} bookings. Skipped due to limit: " . implode(', ', $skippedMessages),
                ]);
            }

            return back()->with('success', "Successfully applied {$appliedCount} bookings to {$gameDate} sheet!");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to apply bookings: ' . $e->getMessage()]);
        }
    }
}