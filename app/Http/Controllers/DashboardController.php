<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Player;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // Read the configured daily reset time (default: 20:00 / 8:00 PM)
    private function getResetTime(): string
    {
        $path = storage_path('app/game_settings.json');

        if (file_exists($path)) {
            $data = json_decode(file_get_contents($path), true);
            if (!empty($data['reset_time']) && preg_match('/^\d{2}:\d{2}$/', $data['reset_time'])) {
                return $data['reset_time'];
            }
        }

        return '20:00';
    }

    // Determine the active game date based on the configured reset time
    private function getGameDate(): string
    {
        $now = Carbon::now();
        $resetTime = $this->getResetTime();
        [$hour, $minute] = array_map('intval', explode(':', $resetTime));
        $cutoff = $now->copy()->setTime($hour, $minute, 0);

        return $now->greaterThanOrEqualTo($cutoff)
            ? $now->toDateString()
            : $now->copy()->subDay()->toDateString();
    }

    // Get the exact 24-hour start and end timestamps for a given game date
    private function getGameWindow(string $gameDate): array
    {
        $resetTime = $this->getResetTime();
        [$hour, $minute] = array_map('intval', explode(':', $resetTime));

        $start = Carbon::parse($gameDate)->setTime($hour, $minute, 0);
        $end = $start->copy()->addDay()->subSecond();

        return [$start, $end];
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
            ];
        })->values();

        // Summary calculations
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
                    'type' => 'Game Payment'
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

        $players = Player::when($search, function ($query, $search) {
            return $query->where('name', 'LIKE', '%' . $search . '%');
        })->orderBy('name')->get();

        // Calculate total pending debt across all players
        $totalPendingPayments = abs(Player::where('balance', '<', 0)->sum('balance'));

        return view('directory', compact('players', 'search', 'totalPendingPayments'));
    }

    public function playerDetails($id)
    {
        $player = Player::findOrFail($id);

        return response()->json([
            'id' => $player->id,
            'name' => $player->name,
            'balance' => $player->balance
        ]);
    }

    public function settleDebt(Request $request)
    {
        $request->validate([
            'player_id' => 'required|exists:players,id',
            'amount' => 'required|numeric|min:1'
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
                'type' => 'Debt Settlement'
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
        $selectedDate = $request->query('date', $this->getGameDate());
        $search = $request->query('search');

        [$windowStart, $windowEnd] = $this->getGameWindow($selectedDate);

        // Summaries for the selected game sheet window
        $allDayTransactions = Transaction::with('player')->where('game_date', $selectedDate)->get();
        $totalRevenue = $allDayTransactions->sum('total_amount');
        $totalBoxes = $allDayTransactions->sum('quantity');
        $cashCollected = Payment::whereBetween('created_at', [$windowStart, $windowEnd])->sum('amount');
        $playerDailySummaries = $this->buildPlayerDailySummaries($allDayTransactions, $selectedDate);

        // Fetch and group transactions with optional player search
        $txQuery = Transaction::with('player')->where('game_date', $selectedDate);
        if ($search) {
            $txQuery->whereHas('player', function ($q) use ($search) {
                $q->where('name', 'LIKE', '%' . $search . '%');
            });
        }
        $rawTransactions = $txQuery->latest()->get();

        $groupedTransactions = $rawTransactions->groupBy(function ($item) {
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

        // Fetch paginated payments within the game sheet window with optional player search
        $payQuery = Payment::with('player')->whereBetween('created_at', [$windowStart, $windowEnd]);
        if ($search) {
            $payQuery->whereHas('player', function ($q) use ($search) {
                $q->where('name', 'LIKE', '%' . $search . '%');
            });
        }
        $payments = $payQuery->latest()->paginate(20, ['*'], 'pay_page')->appends($request->query());

        return view('history', compact(
            'selectedDate',
            'totalRevenue',
            'totalBoxes',
            'cashCollected',
            'transactions',
            'payments',
            'search',
            'playerDailySummaries'
        ));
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
}
