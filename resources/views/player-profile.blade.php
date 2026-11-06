@extends('layouts.app')

@section('content')
    <div class="max-w-7xl mx-auto flex flex-col gap-6">
        
        <!-- Header & Search -->
        <div class="bg-white p-8 rounded-3xl border border-purple-100 shadow-sm flex justify-between items-center z-30">
            <div>
                <h2 class="text-3xl font-bold text-slate-800">Player Profile & Statement</h2>
                <p class="text-slate-500 font-medium mt-1">View lifetime history of any player</p>
            </div>
            
            <div class="relative w-96">
                <input type="text" id="profile-search-input" placeholder="Search player name..." autocomplete="off"
                    class="w-full pl-5 pr-12 py-4 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 font-bold text-slate-700 text-lg transition-all">
                
                @if($player)
                    <a href="{{ url('/player-profile') }}" class="absolute right-12 top-1/2 -translate-y-1/2 text-rose-400 hover:text-rose-600 transition-colors bg-white rounded-full p-1 shadow-sm border border-slate-100">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor" class="w-4 h-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </a>
                @endif

                <div class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-6 h-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                </div>

                <ul id="profile-suggestions" class="absolute z-50 w-full bg-white border border-purple-200 rounded-2xl shadow-2xl mt-2 hidden max-h-64 overflow-y-auto"></ul>
            </div>
        </div>

        @if($player)
            <!-- Lifetime Summary Cards -->
            <div class="grid grid-cols-3 gap-6">
                
                <!-- Account Status Card -->
                <div class="bg-white p-6 rounded-3xl border border-purple-100 shadow-sm flex items-center gap-5 relative overflow-hidden">
                    <div class="absolute top-0 left-0 w-2 h-full {{ $player->balance < 0 ? 'bg-rose-500' : 'bg-emerald-500' }}"></div>
                    <div class="w-16 h-16 rounded-full {{ $player->balance < 0 ? 'bg-rose-50 text-rose-600 border-rose-100' : 'bg-emerald-50 text-emerald-600 border-emerald-100' }} flex items-center justify-center border-2 shrink-0 ml-3">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-8 h-8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-2xl font-black text-slate-800">{{ $player->name }}</h3>
                        @if($player->balance < 0)
                            <p class="text-rose-600 font-bold mt-1">Due: Rs. {{ number_format(abs($player->balance), 2) }}</p>
                        @else
                            <p class="text-emerald-600 font-bold mt-1">Account Cleared</p>
                        @endif
                    </div>
                </div>

                <!-- Lifetime Spent -->
                <div class="bg-white p-6 rounded-3xl border border-purple-100 shadow-sm flex items-center gap-5">
                    <div class="w-14 h-14 rounded-full bg-purple-50 flex items-center justify-center text-purple-600 border border-purple-100 shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-7 h-7">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-slate-500 uppercase tracking-wide">Lifetime Spent</p>
                        <h3 class="text-2xl font-bold text-slate-800">Rs. {{ number_format($lifetimeSpent, 2) }}</h3>
                    </div>
                </div>

                <!-- Days Played -->
                <div class="bg-white p-6 rounded-3xl border border-purple-100 shadow-sm flex items-center gap-5">
                    <div class="w-14 h-14 rounded-full bg-blue-50 flex items-center justify-center text-blue-600 border border-blue-100 shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-7 h-7">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-slate-500 uppercase tracking-wide">Days Played</p>
                        <h3 class="text-2xl font-bold text-slate-800">{{ $totalGames }} <span class="text-lg text-slate-500">Days</span></h3>
                    </div>
                </div>
            </div>

            <!-- Detailed Tables with Tabs -->
            <div class="bg-white rounded-3xl border border-purple-100 shadow-sm overflow-hidden flex-1">
                
                <div class="flex border-b border-slate-200 bg-slate-50 px-6 pt-4 gap-4">
                    <button id="btn-tab-games" onclick="switchTab('games')" class="px-6 py-3 font-bold text-purple-700 border-b-4 border-purple-600 transition-colors">
                        Lifetime Games
                    </button>
                    <button id="btn-tab-payments" onclick="switchTab('payments')" class="px-6 py-3 font-bold text-slate-500 border-b-4 border-transparent hover:text-purple-600 transition-colors">
                        Lifetime Payments
                    </button>
                </div>

                <div class="p-8">
                    <!-- Games Tab -->
                    <div id="tab-games" class="block">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b-2 border-slate-100 text-slate-500 text-base">
                                    <th class="py-4 font-semibold">Game Date</th>
                                    <th class="py-4 font-semibold">Time Play</th>
                                    <th class="py-4 font-semibold">Squares Bought</th>
                                    <th class="py-4 font-semibold text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="text-slate-700">
                                @forelse ($transactions as $tx)
                                    <tr class="border-b border-slate-50 hover:bg-slate-50 transition-colors">
                                        <td class="py-4 font-bold text-purple-700">{{ $tx->game_date }}</td>
                                        <td class="py-4 text-sm font-medium">{{ $tx->created_at->format('h:i A') }}</td>
                                        <td class="py-4 font-semibold text-slate-800">{{ $tx->combined_boxes }}</td>
                                        <td class="py-4 font-bold text-right">Rs. {{ number_format($tx->total_amount, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-12 text-center text-slate-400 font-medium">No games played yet.</td>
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
                                    <th class="py-4 font-semibold">Payment Date</th>
                                    <th class="py-4 font-semibold">Time</th>
                                    <th class="py-4 font-semibold">Payment Type</th>
                                    <th class="py-4 font-semibold text-right">Amount Paid</th>
                                </tr>
                            </thead>
                            <tbody class="text-slate-700">
                                @forelse ($payments as $payment)
                                    <tr class="border-b border-slate-50 hover:bg-slate-50 transition-colors">
                                        <td class="py-4 font-bold text-emerald-600">{{ $payment->created_at->format('Y-m-d') }}</td>
                                        <td class="py-4 text-sm font-medium">{{ $payment->created_at->format('h:i A') }}</td>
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
        
        @else
            <!-- Empty State / Start Search Message -->
            <div class="bg-white p-16 rounded-3xl border border-purple-100 shadow-sm flex flex-col items-center justify-center text-center flex-1">
                <div class="w-24 h-24 bg-purple-50 rounded-full flex items-center justify-center text-purple-300 mb-6">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-12 h-12">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                    </svg>
                </div>
                <h3 class="text-2xl font-bold text-slate-800 mb-2">Search for a Player</h3>
                <p class="text-slate-500 font-medium max-w-md">Search and select a player from the bar above to view their complete lifetime history, games played, and account statement.</p>
            </div>
        @endif
    </div>

    <script>
        const searchInput = document.getElementById('profile-search-input');
        const suggestionsBox = document.getElementById('profile-suggestions');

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
                                li.className = 'px-6 py-4 hover:bg-purple-50 cursor-pointer border-b border-slate-50 last:border-0 flex justify-between items-center';
                                
                                const isDue = player.balance < 0;
                                const statusHtml = isDue ? `<span class="text-xs font-bold bg-rose-100 text-rose-600 px-2 py-1 rounded">Due</span>` : '';
                                
                                li.innerHTML = `<span class="font-bold text-slate-700 text-lg">${player.name}</span> ${statusHtml}`;
                                
                                li.addEventListener('click', () => {
                                    window.location.href = `/player-profile?player_id=${player.id}`;
                                });
                                suggestionsBox.appendChild(li);
                            });
                        } else {
                            suggestionsBox.innerHTML = '<li class="px-6 py-4 text-slate-400 font-medium">No player found</li>';
                            suggestionsBox.classList.remove('hidden');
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

        function switchTab(tabName) {
            const tabGames = document.getElementById('tab-games');
            const tabPayments = document.getElementById('tab-payments');
            const btnGames = document.getElementById('btn-tab-games');
            const btnPayments = document.getElementById('btn-tab-payments');

            if (!tabGames || !tabPayments) return;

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
    </script>
@endsection