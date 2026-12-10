<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>History Report - {{ $selectedDate }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            color: #1e293b;
            margin: 0;
            padding: 20px;
            font-size: 11px;
        }
        .header {
            border-bottom: 2px solid #cbd5e1;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .header h1 {
            margin: 0;
            font-size: 20px;
            color: #0f172a;
        }
        .header p {
            margin: 4px 0 0;
            font-size: 10px;
            color: #64748b;
        }
        .cards-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 20px -8px;
        }
        .card {
            width: 25%;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            vertical-align: top;
        }
        .card-debt {
            background-color: #fff1f2;
            border-color: #fecdd3;
        }
        .card-label {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748b;
            margin: 0 0 5px 0;
        }
        .card-value {
            font-size: 14px;
            font-weight: bold;
            margin: 0;
            color: #0f172a;
        }
        .card-debt .card-value { color: #e11d48; }
        .card-cash .card-value { color: #059669; }
        h2 {
            font-size: 14px;
            margin: 20px 0 8px;
            color: #1e293b;
            border-left: 4px solid #7c3aed;
            padding-left: 8px;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
            font-size: 10px;
        }
        table.data-table th {
            background-color: #f1f5f9;
            color: #475569;
            text-align: left;
            padding: 8px 8px;
            border-bottom: 2px solid #cbd5e1;
        }
        table.data-table td {
            padding: 8px 8px;
            border-bottom: 1px solid #e2e8f0;
        }
        .text-right { text-align: right; }
        .bold { font-weight: bold; }
        .purple { color: #6d28d9; font-weight: bold; }
        .green { color: #059669; font-weight: bold; }
        .red { color: #e11d48; font-weight: bold; }
        .empty { text-align: center; color: #94a3b8; padding: 16px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Game Sheet History Report — {{ $selectedDate }}</h1>
        <p>Game Sheet Window: {{ $windowStart->format('Y-m-d h:i A') }} to {{ $windowEnd->format('Y-m-d h:i A') }}</p>
        <p>Payment Window (30h): {{ $payStart->format('Y-m-d h:i A') }} to {{ $payEnd->format('Y-m-d h:i A') }}</p>
        <p>Generated At: {{ $generatedAt }} @if($search) | Filtered Player: <strong>{{ $search }}</strong> @endif</p>
    </div>

    <!-- Summary Cards -->
    <table class="cards-table">
        <tr>
            <td class="card">
                <p class="card-label">Total Revenue</p>
                <p class="card-value">Rs. {{ number_format($totalRevenue, 2) }}</p>
            </td>
            <td class="card card-cash">
                <p class="card-label">Cash Collected</p>
                <p class="card-value">Rs. {{ number_format($cashCollected, 2) }}</p>
            </td>
            <td class="card card-debt">
                <p class="card-label">Daily Debt (Pending)</p>
                <p class="card-value">Rs. {{ number_format($dailyPending, 2) }}</p>
            </td>
            <td class="card">
                <p class="card-label">Boxes Sold</p>
                <p class="card-value">{{ $totalBoxes }}</p>
            </td>
        </tr>
    </table>

    <!-- Game Entries Table -->
    <h2>Game Entries ({{ $transactions->count() }})</h2>
    <table class="data-table">
        <thead>
            <tr>
                <th>Time</th>
                <th>Player Name</th>
                <th>Box Details</th>
                <th class="text-right">Amount</th>
                <th class="text-right">Paid Amount</th>
                <th class="text-right">Due Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transactions as $tx)
                <tr>
                    <td>{{ $tx->created_at->format('h:i A') }}</td>
                    <td class="bold">{{ $tx->player->name }}</td>
                    <td class="purple">{{ $tx->combined_boxes }}</td>
                    <td class="text-right bold">Rs. {{ number_format($tx->total_amount, 2) }}</td>
                    <td class="text-right green">Rs. {{ number_format($tx->paid_amount, 2) }}</td>
                    <td class="text-right">
                        @if ($tx->due_amount > 0)
                            <span class="red">Rs. {{ number_format($tx->due_amount, 2) }}</span>
                        @else
                            <span class="green">Cleared</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty">No game entries recorded for this date.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Payment History Table -->
    <h2>Payment History ({{ $payments->count() }})</h2>
    <table class="data-table">
        <thead>
            <tr>
                <th>Time</th>
                <th>Player Name</th>
                <th>Payment Type</th>
                <th class="text-right">Amount Paid</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($payments as $payment)
                <tr>
                    <td>{{ $payment->created_at->format('h:i A') }}</td>
                    <td class="bold">{{ $payment->player->name }}</td>
                    <td>{{ $payment->type }}</td>
                    <td class="text-right green">Rs. {{ number_format($payment->amount, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="empty">No payments recorded for this window.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>