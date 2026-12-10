@extends('layouts.app')

@section('content')
    <div class="max-w-[1920px] mx-auto flex flex-col gap-6">

        <!-- Header, Search & Date Filter -->
        <div class="bg-white p-8 rounded-3xl border border-purple-100 shadow-sm flex justify-between items-center">
            <div>
                <h2 class="text-3xl font-bold text-slate-800">System History</h2>
                <p class="text-sm text-slate-500 font-medium mt-1">
                    Active Game Sheet: <span class="font-bold text-purple-700">{{ $activeGameDate }}</span>
                </p>
            </div>

            <form action="{{ url('/history') }}" method="GET" class="flex items-center gap-4">

                <!-- Search Bar with Autocomplete & Clear -->
                <div class="relative w-72">
                    <input type="text" name="search" id="history-search-input" value="{{ $search ?? '' }}"
                        placeholder="Search player..." autocomplete="off"
                        class="w-full pl-5 pr-10 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 font-medium text-slate-700">

                    @if (request('search'))
                        <!-- Clear Search Button -->
                        <a href="{{ url('/history?date=' . $selectedDate) }}"
                            class="absolute right-10 top-1/2 -translate-y-1/2 text-rose-400 hover:text-rose-600 transition-colors bg-white rounded-full p-0.5">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="3"
                                stroke="currentColor" class="w-4 h-4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </a>
                    @endif

                    <button type="submit"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-purple-600 cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                            stroke="currentColor" class="w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </button>

                    <!-- Suggestions Dropdown -->
                    <ul id="history-suggestions"
                        class="absolute z-20 w-full bg-white border border-purple-100 rounded-xl shadow-lg mt-2 hidden max-h-60 overflow-y-auto">
                    </ul>
                </div>

                <!-- Download History Document Button -->
                <a href="{{ url('/history/download?date=' . $selectedDate . ($search ? '&search=' . urlencode($search) : '')) }}"
                    class="bg-purple-600 hover:bg-purple-700 text-white font-bold px-5 py-3 rounded-xl shadow-sm transition-colors flex items-center gap-2 shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.2"
                        stroke="currentColor" class="w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span>Download Report</span>
                </a>

                <!-- Date Filter -->
                <div class="flex items-center gap-2 bg-slate-50 border border-slate-200 rounded-xl px-3">
                    <label for="date-filter" class="font-semibold text-slate-500">Date:</label>
                    <input type="date" name="date" id="date-filter" value="{{ $selectedDate }}"
                        onchange="this.form.submit()"
                        class="px-2 py-3 bg-transparent focus:outline-none font-bold text-slate-700 cursor-pointer">
                </div>
            </form>
        </div>

        <!-- Summary Cards for Selected Date -->
        <div class="grid grid-cols-4 gap-6">
            <div class="bg-white p-6 rounded-3xl border border-purple-100 shadow-sm flex items-center gap-5">
                <div
                    class="w-14 h-14 rounded-full bg-purple-50 flex items-center justify-center text-purple-600 border border-purple-100 shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                        stroke="currentColor" class="w-7 h-7">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M21 12a2.25 2.25 0 00-2.25-2.25H15a3 3 0 11-6 0H5.25A2.25 2.25 0 003 12m18 0v6a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 9m18 0V6a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 6v3" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-semibold text-slate-500 uppercase tracking-wide">Total Revenue</p>
                    <h3 class="text-2xl font-bold text-slate-800">Rs. {{ number_format($totalRevenue, 2) }}</h3>
                </div>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-purple-100 shadow-sm flex items-center gap-5">
                <div
                    class="w-14 h-14 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 border border-emerald-100 shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                        stroke="currentColor" class="w-7 h-7">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-semibold text-slate-500 uppercase tracking-wide">Cash Collected</p>
                    <h3 class="text-2xl font-bold text-slate-800">Rs. {{ number_format($cashCollected, 2) }}</h3>
                </div>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-rose-100 shadow-sm flex items-center gap-5">
                <div
                    class="w-14 h-14 rounded-full bg-rose-50 flex items-center justify-center text-rose-600 border border-rose-100 shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                        stroke="currentColor" class="w-7 h-7">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-semibold text-slate-500 uppercase tracking-wide">Daily Debt (Pending)</p>
                    <h3 class="text-2xl font-bold text-rose-600">Rs. {{ number_format($dailyPending, 2) }}</h3>
                </div>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-purple-100 shadow-sm flex items-center gap-5">
                <div
                    class="w-14 h-14 rounded-full bg-blue-50 flex items-center justify-center text-blue-600 border border-blue-100 shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                        stroke="currentColor" class="w-7 h-7">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-semibold text-slate-500 uppercase tracking-wide">Boxes Sold</p>
                    <h3 class="text-2xl font-bold text-slate-800">{{ $totalBoxes }}</h3>
                </div>
            </div>
        </div>

        <!-- Data Tables with Tabs -->
        <div class="bg-white rounded-3xl border border-purple-100 shadow-sm overflow-hidden flex-1">

            <div class="flex border-b border-slate-200 bg-slate-50 px-6 pt-4 gap-4">
                <button id="btn-tab-games" onclick="switchTab('games')"
                    class="px-6 py-3 font-bold text-purple-700 border-b-4 border-purple-600 transition-colors cursor-pointer">
                    Game Entries
                </button>
                <button id="btn-tab-payments" onclick="switchTab('payments')"
                    class="px-6 py-3 font-bold text-slate-500 border-b-4 border-transparent hover:text-purple-600 transition-colors cursor-pointer">
                    Payment History
                </button>
            </div>

            <div class="p-8">
                <!-- Games Tab -->
                <!-- Games Tab -->
                <div id="tab-games" class="block">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b-2 border-slate-100 text-slate-500 text-base">
                                <th class="py-4 font-semibold">Time</th>
                                <th class="py-4 font-semibold">Player Name</th>
                                <th class="py-4 font-semibold">Box Details</th>
                                <th class="py-4 font-semibold text-right">Amount</th>
                                <th class="py-4 font-semibold text-right">Paid Amount</th>
                                <th class="py-4 font-semibold text-right">Due Amount</th>
                                <th class="py-4 font-semibold text-center">Copy</th>
                            </tr>
                        </thead>
                        <tbody class="text-slate-700">
                            @forelse ($transactions as $tx)
                                <tr class="border-b border-slate-50 hover:bg-slate-50 transition-colors">
                                    <td class="py-4 text-sm font-medium">{{ $tx->created_at->format('h:i A') }}</td>
                                    <td class="py-4 font-bold">{{ $tx->player->name }}</td>
                                    <td class="py-4 font-semibold text-purple-700">
                                        {{ $tx->combined_boxes }}
                                    </td>
                                    <td class="py-4 font-bold text-right">Rs. {{ number_format($tx->total_amount, 2) }}
                                    </td>
                                    <td class="py-4 font-bold text-right text-emerald-600">
                                        Rs. {{ number_format($tx->paid_amount, 2) }}
                                    </td>
                                    <td class="py-4 font-bold text-right">
                                        @if ($tx->due_amount > 0)
                                            <span class="text-rose-600">Rs. {{ number_format($tx->due_amount, 2) }}</span>
                                        @else
                                            <span class="text-emerald-600">Cleared</span>
                                        @endif
                                    </td>
                                    <td class="py-4 text-center">
                                        <button type="button" onclick="copyPlayerSummary({{ $tx->player->id }}, this)"
                                            class="bg-emerald-50 text-emerald-700 hover:bg-emerald-600 hover:text-white border border-emerald-200 px-3 py-1.5 rounded-lg text-xs font-bold inline-flex items-center gap-1.5 transition-all duration-200 active:scale-95 cursor-pointer">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                stroke-width="2.2" stroke="currentColor" class="w-4 h-4">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M15.666 3.888A2.25 2.25 0 0013.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 01-.75.75H9a.75.75 0 01-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 01-2.25 2.25H6.75A2.25 2.25 0 014.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 011.927-.184" />
                                            </svg>
                                            <span>Copy</span>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-12 text-center text-slate-400 font-medium">No game
                                        entries found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    <div class="mt-6">
                        {{ $transactions->appends(request()->query())->links() }}
                    </div>
                </div>

                <!-- Payments Tab -->
                <div id="tab-payments" class="hidden">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b-2 border-slate-100 text-slate-500 text-base">
                                <th class="py-4 font-semibold">Time</th>
                                <th class="py-4 font-semibold">Player Name</th>
                                <th class="py-4 font-semibold">Payment Type</th>
                                <th class="py-4 font-semibold text-right">Amount Paid</th>
                            </tr>
                        </thead>
                        <tbody class="text-slate-700">
                            @forelse ($payments as $payment)
                                <tr class="border-b border-slate-50 hover:bg-slate-50 transition-colors">
                                    <td class="py-4 text-sm font-medium">{{ $payment->created_at->format('h:i A') }}</td>
                                    <td class="py-4 font-bold">{{ $payment->player->name }}</td>
                                    <td class="py-4">
                                        <span
                                            class="px-3 py-1 rounded-lg text-xs font-bold {{ $payment->type == 'Debt Settlement' ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700' }}">
                                            {{ $payment->type }}
                                        </span>
                                    </td>
                                    <td class="py-4 font-bold text-right text-emerald-600">Rs.
                                        {{ number_format($payment->amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-12 text-center text-slate-400 font-medium">No payments
                                        found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    <div class="mt-6">
                        {{ $payments->appends(request()->query())->links() }}
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script>
        const PLAYER_DAILY_SUMMARIES = @json($playerDailySummaries);

        function copyToClipboard(text, btnElement) {
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text)
                    .then(() => animateCopiedButton(btnElement))
                    .catch(() => fallbackCopyText(text, btnElement));
            } else {
                fallbackCopyText(text, btnElement);
            }
        }

        function fallbackCopyText(text, btnElement) {
            const textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            document.body.appendChild(textarea);
            textarea.focus();
            textarea.select();

            try {
                document.execCommand('copy');
                animateCopiedButton(btnElement);
            } catch (err) {
                console.error('Clipboard copy failed:', err);
            }

            document.body.removeChild(textarea);
        }

        function animateCopiedButton(btn) {
            if (!btn) return;

            if (!btn.dataset.originalHtml) {
                btn.dataset.originalHtml = btn.innerHTML;
                btn.dataset.originalClass = btn.className;
            }

            if (btn._copyTimeout) {
                clearTimeout(btn._copyTimeout);
            }

            btn.innerHTML = `
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.8" stroke="currentColor" class="w-4 h-4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                </svg>
                <span>Copied!</span>
            `;

            btn.classList.remove('bg-emerald-50', 'text-emerald-700');
            btn.classList.add('bg-emerald-600', 'text-white', 'scale-105', 'shadow-md');

            btn._copyTimeout = setTimeout(() => {
                btn.innerHTML = btn.dataset.originalHtml;
                btn.className = btn.dataset.originalClass;
            }, 2000);
        }

        function copyPlayerSummary(playerId, btn) {
            const summary = PLAYER_DAILY_SUMMARIES[playerId];
            if (!summary) return;

            const boxLines = summary.boxes.map(item =>
                `• ${item.box} (x${item.qty}) - Rs. ${Number(item.amount).toLocaleString('en-US')}`
            );

            const lines = [
                `*දිනය :  ${summary.date}*`,
                `නම : *${summary.name}*`,
                '',
                'කැපූ කොටු ප්‍රමාණය:',
                ...boxLines,
                '',
                `මුළු කොටු ගණන : *${summary.total_squares}*`,
                `අද දිනට අදාළ මුදල : *Rs. ${Number(summary.total_amount).toLocaleString('en-US', { minimumFractionDigits: 2 })}*`
            ];

            if (summary.pending_due > 0) {
                lines.push(
                    `ගෙවිය යුතු මුළු මුදල (ණය ඇතුළුව) : *Rs. ${Number(summary.pending_due).toLocaleString('en-US', { minimumFractionDigits: 2 })}*`
                    );
            } else {
                lines.push(`Account Status: *Cleared*`);
            }

            copyToClipboard(lines.join('\n'), btn);
        }

        function switchTab(tabName) {
            const tabGames = document.getElementById('tab-games');
            const tabPayments = document.getElementById('tab-payments');
            const btnGames = document.getElementById('btn-tab-games');
            const btnPayments = document.getElementById('btn-tab-payments');

            if (tabName === 'games') {
                tabGames.classList.remove('hidden');
                tabPayments.classList.add('hidden');

                btnGames.className =
                    'px-6 py-3 font-bold text-purple-700 border-b-4 border-purple-600 transition-colors cursor-pointer';
                btnPayments.className =
                    'px-6 py-3 font-bold text-slate-500 border-b-4 border-transparent hover:text-purple-600 transition-colors cursor-pointer';
            } else {
                tabGames.classList.add('hidden');
                tabPayments.classList.remove('hidden');

                btnPayments.className =
                    'px-6 py-3 font-bold text-purple-700 border-b-4 border-purple-600 transition-colors cursor-pointer';
                btnGames.className =
                    'px-6 py-3 font-bold text-slate-500 border-b-4 border-transparent hover:text-purple-600 transition-colors cursor-pointer';
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('pay_page')) {
                switchTab('payments');
            }
        });

        const searchInput = document.getElementById('history-search-input');
        const suggestionsBox = document.getElementById('history-suggestions');
        let currentFocusIndex = -1;

        function updateActiveSuggestion(items) {
            items.forEach((item, index) => {
                if (index === currentFocusIndex) {
                    item.classList.add('bg-purple-100');
                    item.scrollIntoView({
                        block: 'nearest'
                    });
                } else {
                    item.classList.remove('bg-purple-100');
                }
            });
        }

        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const query = this.value.trim();
                currentFocusIndex = -1;

                if (query.length < 1) {
                    suggestionsBox.classList.add('hidden');
                    return;
                }

                fetch(`/players/search?q=${encodeURIComponent(query)}`)
                    .then(res => res.json())
                    .then(players => {
                        suggestionsBox.innerHTML = '';
                        currentFocusIndex = -1;

                        if (players.length > 0) {
                            suggestionsBox.classList.remove('hidden');
                            players.forEach(player => {
                                const li = document.createElement('li');
                                li.className =
                                    'px-5 py-3 hover:bg-purple-50 cursor-pointer border-b border-slate-50 last:border-0 font-bold text-slate-700';
                                li.innerText = player.name;
                                li.addEventListener('click', () => {
                                    searchInput.value = player.name;
                                    suggestionsBox.classList.add('hidden');
                                    currentFocusIndex = -1;
                                    searchInput.closest('form').submit();
                                });
                                suggestionsBox.appendChild(li);
                            });
                        } else {
                            suggestionsBox.classList.add('hidden');
                        }
                    })
                    .catch(err => console.error(err));
            });

            searchInput.addEventListener('keydown', function(e) {
                const items = suggestionsBox.querySelectorAll('li');
                if (suggestionsBox.classList.contains('hidden') || items.length === 0) return;

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    currentFocusIndex = (currentFocusIndex + 1) % items.length;
                    updateActiveSuggestion(items);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    currentFocusIndex = (currentFocusIndex - 1 + items.length) % items.length;
                    updateActiveSuggestion(items);
                } else if (e.key === 'Enter' && currentFocusIndex > -1) {
                    e.preventDefault();
                    items[currentFocusIndex].click();
                } else if (e.key === 'Escape') {
                    suggestionsBox.classList.add('hidden');
                    currentFocusIndex = -1;
                }
            });

            document.addEventListener('click', function(e) {
                if (!searchInput.contains(e.target) && !suggestionsBox.contains(e.target)) {
                    suggestionsBox.classList.add('hidden');
                    currentFocusIndex = -1;
                }
            });
        }
    </script>
@endsection
