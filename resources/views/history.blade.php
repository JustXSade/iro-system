@extends('layouts.app')

@section('content')
    <div class="max-w-7xl mx-auto flex flex-col gap-6">
        
        <!-- Header, Search & Date Filter -->
        <div class="bg-white p-8 rounded-3xl border border-purple-100 shadow-sm flex justify-between items-center">
            <h2 class="text-3xl font-bold text-slate-800">System History</h2>
            
            <form action="{{ url('/history') }}" method="GET" class="flex items-center gap-4">
                
                <!-- Search Bar with Autocomplete & Clear -->
                <div class="relative w-72">
                    <input type="text" name="search" id="history-search-input" value="{{ $search ?? '' }}" placeholder="Search player..." autocomplete="off"
                        class="w-full pl-5 pr-10 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 font-medium text-slate-700">
                    
                    @if(request('search'))
                        <!-- Clear Search Button -->
                        <a href="{{ url('/history?date=' . $selectedDate) }}" class="absolute right-10 top-1/2 -translate-y-1/2 text-rose-400 hover:text-rose-600 transition-colors bg-white rounded-full p-0.5">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor" class="w-4 h-4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </a>
                    @endif

                    <button type="submit" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-purple-600">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </button>

                    <!-- Suggestions Dropdown -->
                    <ul id="history-suggestions" class="absolute z-20 w-full bg-white border border-purple-100 rounded-xl shadow-lg mt-2 hidden max-h-60 overflow-y-auto"></ul>
                </div>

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
        <div class="grid grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-3xl border border-purple-100 shadow-sm flex items-center gap-5">
                <div class="w-14 h-14 rounded-full bg-purple-50 flex items-center justify-center text-purple-600 border border-purple-100 shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-7 h-7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 00-2.25-2.25H15a3 3 0 11-6 0H5.25A2.25 2.25 0 003 12m18 0v6a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 9m18 0V6a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 6v3" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-semibold text-slate-500 uppercase tracking-wide">Total Revenue</p>
                    <h3 class="text-2xl font-bold text-slate-800">Rs. {{ number_format($totalRevenue, 2) }}</h3>
                </div>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-purple-100 shadow-sm flex items-center gap-5">
                <div class="w-14 h-14 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 border border-emerald-100 shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-7 h-7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-semibold text-slate-500 uppercase tracking-wide">Cash Collected</p>
                    <h3 class="text-2xl font-bold text-slate-800">Rs. {{ number_format($cashCollected, 2) }}</h3>
                </div>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-purple-100 shadow-sm flex items-center gap-5">
                <div class="w-14 h-14 rounded-full bg-blue-50 flex items-center justify-center text-blue-600 border border-blue-100 shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-7 h-7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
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
                <button id="btn-tab-games" onclick="switchTab('games')" class="px-6 py-3 font-bold text-purple-700 border-b-4 border-purple-600 transition-colors">
                    Game Entries
                </button>
                <button id="btn-tab-payments" onclick="switchTab('payments')" class="px-6 py-3 font-bold text-slate-500 border-b-4 border-transparent hover:text-purple-600 transition-colors">
                    Payment History
                </button>
            </div>

            <div class="p-8">
                <!-- Games Tab -->
                <div id="tab-games" class="block">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b-2 border-slate-100 text-slate-500 text-base">
                                <th class="py-4 font-semibold">Time</th>
                                <th class="py-4 font-semibold">Player Name</th>
                                <th class="py-4 font-semibold">Box Details</th>
                                <th class="py-4 font-semibold text-right">Amount</th>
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
                                    <td class="py-4 font-bold text-right">Rs. {{ number_format($tx->total_amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-12 text-center text-slate-400 font-medium">No game entries found.</td>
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
                                        <span class="px-3 py-1 rounded-lg text-xs font-bold {{ $payment->type == 'Debt Settlement' ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700' }}">
                                            {{ $payment->type }}
                                        </span>
                                    </td>
                                    <td class="py-4 font-bold text-right text-emerald-600">Rs. {{ number_format($payment->amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-12 text-center text-slate-400 font-medium">No payments found.</td>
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
        function switchTab(tabName) {
            const tabGames = document.getElementById('tab-games');
            const tabPayments = document.getElementById('tab-payments');
            const btnGames = document.getElementById('btn-tab-games');
            const btnPayments = document.getElementById('btn-tab-payments');

            if (tabName === 'games') {
                tabGames.classList.remove('hidden');
                tabPayments.classList.add('hidden');
                
                btnGames.className = 'px-6 py-3 font-bold text-purple-700 border-b-4 border-purple-600 transition-colors';
                btnPayments.className = 'px-6 py-3 font-bold text-slate-500 border-b-4 border-transparent hover:text-purple-600 transition-colors';
            } else {
                tabGames.classList.add('hidden');
                tabPayments.classList.remove('hidden');
                
                btnPayments.className = 'px-6 py-3 font-bold text-purple-700 border-b-4 border-purple-600 transition-colors';
                btnGames.className = 'px-6 py-3 font-bold text-slate-500 border-b-4 border-transparent hover:text-purple-600 transition-colors';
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

        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const query = this.value.trim();
                if (query.length < 1) {
                    suggestionsBox.classList.add('hidden');
                    return;
                }
                
                fetch(`/players/search?q=${encodeURIComponent(query)}`)
                    .then(res => res.json())
                    .then(players => {
                        suggestionsBox.innerHTML = '';
                        if (players.length > 0) {
                            suggestionsBox.classList.remove('hidden');
                            players.forEach(player => {
                                const li = document.createElement('li');
                                li.className = 'px-5 py-3 hover:bg-purple-50 cursor-pointer border-b border-slate-50 last:border-0 font-bold text-slate-700';
                                li.innerText = player.name;
                                li.addEventListener('click', () => {
                                    searchInput.value = player.name;
                                    suggestionsBox.classList.add('hidden');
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

            document.addEventListener('click', function(e) {
                if (!searchInput.contains(e.target) && !suggestionsBox.contains(e.target)) {
                    suggestionsBox.classList.add('hidden');
                }
            });
        }

    </script>
@endsection