@extends('layouts.app')

@section('content')
    <!-- Success and Error Toast Notifications -->
    @if (session('success'))
        <div id="toast-alert"
            class="fixed top-8 right-8 bg-emerald-500 text-white px-6 py-4 rounded-2xl shadow-xl flex items-center gap-3 z-[200] transition-opacity duration-500">
            <span class="text-lg font-semibold">{{ session('success') }}</span>
        </div>
    @endif
    @if ($errors->any())
        <div id="toast-alert-error"
            class="fixed top-8 right-8 bg-rose-500 text-white px-6 py-4 rounded-2xl shadow-xl flex items-center gap-3 z-[200] transition-opacity duration-500">
            <span class="text-lg font-semibold">{{ $errors->first() }}</span>
        </div>
    @endif

    <div class="max-w-[1920px] mx-auto flex flex-col gap-6">
        <!-- Header, Live Search, and Add Old Debt Action -->
        <div
            class="bg-white p-8 rounded-3xl border border-purple-100 shadow-sm mb-6 flex justify-between items-center gap-6">
            <div>
                <h2 class="text-3xl font-bold text-slate-800">Players & Settlements</h2>
                <p class="text-sm text-slate-500 font-medium mt-1">
                    Active Game Sheet: <span class="font-bold text-purple-700">{{ $activeGameDate }}</span>
                </p>
            </div>

            <div class="flex items-center gap-4">
                <!-- Live Search Input -->
                <div class="relative w-80">
                    <input type="text" id="player-search-input" placeholder="Search player name..." autocomplete="off"
                        class="w-full pl-5 pr-12 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 transition-all font-medium text-slate-700">
                    <div class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                            stroke="currentColor" class="w-6 h-6">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </div>
                </div>

                <!-- Add Old Debt Button -->
                <button type="button" onclick="openOpeningDebtModal()"
                    class="bg-purple-600 hover:bg-purple-700 text-white font-bold px-5 py-3 rounded-xl shadow-sm transition-colors flex items-center gap-2 shrink-0 cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                        stroke="currentColor" class="w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Add Old Debt
                </button>
            </div>
        </div>

        <!-- Total Pending Payments Summary Card -->
        <div class="bg-white p-6 rounded-3xl border border-rose-100 shadow-sm mb-6 flex items-center justify-between">
            <div class="flex items-center gap-5">
                <div
                    class="w-14 h-14 rounded-full bg-rose-50 flex items-center justify-center text-rose-600 border border-rose-100 shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                        stroke="currentColor" class="w-7 h-7">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-semibold text-slate-500 uppercase tracking-wide">Total Pending Payments (All
                        Players)</p>
                    <h3 class="text-3xl font-bold text-rose-600 mt-0.5">Rs. {{ number_format($totalPendingPayments, 2) }}
                    </h3>
                </div>
            </div>
            <span class="bg-rose-50 text-rose-700 px-4 py-2 rounded-xl text-sm font-bold border border-rose-200">
                {{ floor($totalPendingPayments / 100) }} Total Squares Pending
            </span>
        </div>

        <!-- Players Directory Table -->
        <div class="bg-white p-8 rounded-3xl border border-purple-100 shadow-sm">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b-2 border-slate-100 text-slate-500 text-lg">
                        <th class="py-4 font-semibold w-1/2">Player Name</th>
                        <th class="py-4 font-semibold cursor-pointer hover:text-purple-600 transition-colors select-none"
                            onclick="sortByStatus()">
                            <div class="flex items-center gap-2">
                                Status
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="2.5" stroke="currentColor" class="w-4 h-4">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M3 7.5L7.5 3m0 0L12 7.5M7.5 3v13.5m13.5 0L16.5 21m0 0L12 16.5m4.5 4.5V7.5" />
                                </svg>
                            </div>
                        </th>
                        <th class="py-4 font-semibold text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="text-lg text-slate-700" id="players-table-body">
                    @forelse ($players as $player)
                        <tr class="border-b border-slate-50 hover:bg-slate-50 transition-colors player-row">
                            <td class="py-5 font-bold text-slate-800 player-name">{{ $player->name }}</td>
                            <td class="py-5">
                                @if ($player->balance < 0)
                                    <span
                                        class="bg-rose-100 text-rose-700 px-4 py-1.5 rounded-xl text-sm font-bold border border-rose-200">
                                        Due: Rs. {{ number_format(abs($player->balance), 2) }}
                                    </span>
                                @else
                                    <span
                                        class="bg-emerald-100 text-emerald-700 px-4 py-1.5 rounded-xl text-sm font-bold border border-emerald-200">
                                        Cleared
                                    </span>
                                @endif
                            </td>
                            <td class="py-5 text-right">
                                <button type="button" onclick="openPlayerModal({{ $player->id }})"
                                    class="bg-purple-100 text-purple-700 hover:bg-purple-600 hover:text-white px-5 py-2 rounded-xl text-sm font-bold transition-colors border border-purple-200 hover:border-purple-600 shadow-sm cursor-pointer">
                                    View Details
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr id="empty-row">
                            <td colspan="3" class="py-16 text-center text-slate-400 font-medium text-lg">
                                No players found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Player Debt Settlement Modal -->
    <div id="player-modal" class="fixed inset-0 z-[100] hidden">
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" onclick="closePlayerModal()"></div>

        <div
            class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] bg-white rounded-3xl shadow-2xl flex flex-col overflow-hidden">
            <!-- Modal Header -->
            <div class="px-8 py-6 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                <div>
                    <h3 class="text-2xl font-bold text-slate-800" id="modal-player-name">Loading...</h3>
                    <div class="text-sm font-semibold mt-1" id="modal-player-status"></div>
                </div>
                <button type="button" onclick="closePlayerModal()"
                    class="w-10 h-10 bg-slate-200 text-slate-500 rounded-full flex items-center justify-center hover:bg-rose-100 hover:text-rose-600 transition-colors cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                        stroke="currentColor" class="w-6 h-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Modal Content -->
            <div class="p-8 bg-white">
                <!-- Debt Settlement Form -->
                <div id="settlement-section" class="bg-rose-50 border border-rose-200 p-6 rounded-2xl hidden">
                    <h4 class="text-lg font-bold text-rose-800 mb-4">Settle Pending Debt</h4>
                    <form action="{{ url('/settle-debt') }}" method="POST" class="flex gap-4 items-end">
                        @csrf
                        <input type="hidden" name="player_id" id="settle-player-id">
                        <div class="flex-1">
                            <label class="block text-sm font-semibold text-rose-700 mb-2">Amount to Pay (Rs.)</label>
                            <input type="number" name="amount" id="settle-amount-input" required min="1"
                                class="w-full px-5 py-3 text-xl font-bold text-slate-800 bg-white border border-rose-300 rounded-xl focus:outline-none focus:ring-4 focus:ring-rose-100 focus:border-rose-500 transition-all">
                        </div>
                        <button type="submit"
                            class="bg-rose-600 hover:bg-rose-700 text-white font-bold text-lg px-8 py-3 rounded-xl shadow-md transition-colors h-[54px] cursor-pointer">
                            Pay Now
                        </button>
                    </form>
                </div>

                <!-- Cleared Account Message -->
                <div id="no-debt-message" class="text-center py-8 hidden">
                    <div
                        class="w-16 h-16 bg-emerald-100 text-emerald-500 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="3"
                            stroke="currentColor" class="w-8 h-8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                    </div>
                    <h4 class="text-xl font-bold text-slate-800">No Pending Debts</h4>
                    <p class="text-slate-500 mt-2">This player's account is completely cleared.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Opening Debt Modal -->
    <div id="opening-debt-modal" class="fixed inset-0 z-[100] hidden">
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" onclick="closeOpeningDebtModal()"></div>

        <div
            class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[500px] bg-white rounded-3xl shadow-2xl flex flex-col">
            <div class="px-8 py-6 border-b border-slate-100 flex justify-between items-center bg-slate-50 rounded-t-3xl">
                <div>
                    <h3 class="text-2xl font-bold text-slate-800">Add Old Debt</h3>
                    <p class="text-sm text-slate-500 font-medium mt-1">Import previous balance without affecting today's
                        board</p>
                </div>
                <button type="button" onclick="closeOpeningDebtModal()"
                    class="w-10 h-10 bg-slate-200 text-slate-500 rounded-full flex items-center justify-center hover:bg-rose-100 hover:text-rose-600 transition-colors cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                        stroke="currentColor" class="w-6 h-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form action="{{ url('/players/opening-debt') }}" method="POST"
                class="p-8 flex flex-col gap-5 bg-white rounded-b-3xl">
                @csrf
                <div class="relative">
                    <label class="block text-sm font-bold text-slate-700 mb-2">Player Name</label>
                    <input type="text" name="name" id="opening-debt-name" required autocomplete="off"
                        placeholder="Enter player name"
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 font-semibold text-slate-800">

                    <!-- Player Autocomplete Suggestions Dropdown -->
                    <ul id="opening-debt-suggestions"
                        class="absolute z-30 w-full bg-white border border-purple-100 rounded-xl shadow-lg mt-2 hidden max-h-52 overflow-y-auto">
                    </ul>
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">Old Debt Amount (Rs.)</label>
                    <input type="number" name="opening_debt" required min="0" step="1"
                        placeholder="e.g. 1500"
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 font-bold text-lg text-slate-800">
                </div>

                <div class="flex justify-end gap-3 mt-2">
                    <button type="button" onclick="closeOpeningDebtModal()"
                        class="px-5 py-3 rounded-xl font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-colors cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit"
                        class="px-6 py-3 rounded-xl font-bold text-white bg-purple-600 hover:bg-purple-700 shadow-md transition-colors cursor-pointer">
                        Save Old Debt
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-dismiss success and error toast alerts
            const toastSuccess = document.getElementById('toast-alert');
            const toastError = document.getElementById('toast-alert-error');
            if (toastSuccess) {
                setTimeout(() => {
                    toastSuccess.style.opacity = '0';
                    setTimeout(() => toastSuccess.remove(), 500);
                }, 3000);
            }
            if (toastError) {
                setTimeout(() => {
                    toastError.style.opacity = '0';
                    setTimeout(() => toastError.remove(), 500);
                }, 5000);
            }

            // Frontend live search filtering across player rows
            const searchInput = document.getElementById('player-search-input');
            const playerRows = document.querySelectorAll('.player-row');

            searchInput.addEventListener('input', function() {
                const query = this.value.toLowerCase().trim();
                let visibleCount = 0;

                playerRows.forEach(row => {
                    const name = row.querySelector('.player-name').innerText.toLowerCase();
                    if (name.includes(query)) {
                        row.style.display = '';
                        visibleCount++;
                    } else {
                        row.style.display = 'none';
                    }
                });

                let emptyRow = document.getElementById('empty-row');
                if (visibleCount === 0) {
                    if (!emptyRow) {
                        const tbody = document.getElementById('players-table-body');
                        tbody.insertAdjacentHTML('beforeend',
                            '<tr id="empty-row"><td colspan="3" class="py-16 text-center text-slate-400 font-medium text-lg">No players found matching your search.</td></tr>'
                        );
                    } else {
                        emptyRow.style.display = '';
                    }
                } else if (emptyRow) {
                    emptyRow.style.display = 'none';
                }
            });

            // Opening debt modal player autocomplete with keyboard navigation
            const debtNameInput = document.getElementById('opening-debt-name');
            const debtSuggestionsBox = document.getElementById('opening-debt-suggestions');
            let debtFocusIndex = -1;

            function updateDebtSuggestionHighlight(items) {
                items.forEach((item, index) => {
                    if (index === debtFocusIndex) {
                        item.classList.add('bg-purple-100');
                        item.scrollIntoView({
                            block: 'nearest'
                        });
                    } else {
                        item.classList.remove('bg-purple-100');
                    }
                });
            }

            debtNameInput.addEventListener('input', function() {
                const query = this.value.trim();
                debtFocusIndex = -1;

                if (query.length < 1) {
                    debtSuggestionsBox.classList.add('hidden');
                    debtSuggestionsBox.innerHTML = '';
                    return;
                }

                fetch(`/players/search?q=${encodeURIComponent(query)}`)
                    .then(res => res.json())
                    .then(players => {
                        debtSuggestionsBox.innerHTML = '';
                        debtFocusIndex = -1;

                        if (players.length > 0) {
                            debtSuggestionsBox.classList.remove('hidden');
                            players.forEach(player => {
                                const li = document.createElement('li');
                                li.className =
                                    'px-4 py-3 hover:bg-purple-50 cursor-pointer border-b border-slate-50 last:border-0 flex justify-between items-center transition-colors';

                                let balanceBadge = '';
                                if (player.balance < 0) {
                                    balanceBadge =
                                        `<span class="bg-rose-100 text-rose-700 px-2 py-0.5 rounded-lg text-xs font-bold border border-rose-200">Due: Rs. ${Math.abs(player.balance).toLocaleString()}</span>`;
                                }

                                li.innerHTML =
                                    `<span class="font-bold text-slate-700">${player.name}</span> ${balanceBadge}`;

                                li.addEventListener('click', () => {
                                    debtNameInput.value = player.name;
                                    debtSuggestionsBox.classList.add('hidden');
                                    debtFocusIndex = -1;
                                });

                                debtSuggestionsBox.appendChild(li);
                            });
                        } else {
                            debtSuggestionsBox.classList.add('hidden');
                        }
                    })
                    .catch(err => console.error('Error loading players:', err));
            });

            // Handle ArrowDown, ArrowUp, Enter, and Escape keys for autocomplete
            debtNameInput.addEventListener('keydown', function(e) {
                const items = debtSuggestionsBox.querySelectorAll('li');
                if (debtSuggestionsBox.classList.contains('hidden') || items.length === 0) return;

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    debtFocusIndex = (debtFocusIndex + 1) % items.length;
                    updateDebtSuggestionHighlight(items);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    debtFocusIndex = (debtFocusIndex - 1 + items.length) % items.length;
                    updateDebtSuggestionHighlight(items);
                } else if (e.key === 'Enter' && debtFocusIndex > -1) {
                    e.preventDefault();
                    items[debtFocusIndex].click();
                } else if (e.key === 'Escape') {
                    debtSuggestionsBox.classList.add('hidden');
                    debtFocusIndex = -1;
                }
            });

            document.addEventListener('click', function(e) {
                if (!debtNameInput.contains(e.target) && !debtSuggestionsBox.contains(e.target)) {
                    debtSuggestionsBox.classList.add('hidden');
                    debtFocusIndex = -1;
                }
            });
        });

        const modal = document.getElementById('player-modal');
        const openingDebtModal = document.getElementById('opening-debt-modal');

        // Fetch player balance and open the settlement modal
        function openPlayerModal(playerId) {
            modal.classList.remove('hidden');

            document.getElementById('modal-player-name').innerText = 'Loading details...';
            document.getElementById('modal-player-status').innerHTML = '';
            document.getElementById('settlement-section').classList.add('hidden');
            document.getElementById('no-debt-message').classList.add('hidden');

            fetch(`/api/players/${playerId}/details`)
                .then(res => res.json())
                .then(data => {
                    document.getElementById('modal-player-name').innerText = data.name;

                    const statusEl = document.getElementById('modal-player-status');
                    const settlementSec = document.getElementById('settlement-section');
                    const noDebtMsg = document.getElementById('no-debt-message');
                    const settleInput = document.getElementById('settle-amount-input');
                    const settlePlayerId = document.getElementById('settle-player-id');

                    if (data.balance < 0) {
                        let due = Math.abs(data.balance);
                        let squaresCount = Math.floor(due / 100);

                        statusEl.innerHTML = `
                            <div class="flex items-center gap-5 mt-2">
                                <span class="text-rose-600 text-lg font-bold">Total Due: Rs. ${due.toLocaleString()}</span>
                                <span class="bg-rose-100 text-rose-800 px-3 py-1 rounded-lg text-sm font-extrabold border border-rose-300 shadow-sm">
                                    ${squaresCount} Squares Pending
                                </span>
                            </div>
                        `;
                        settlementSec.classList.remove('hidden');
                        settleInput.max = due;
                        settleInput.value = due;
                        settlePlayerId.value = data.id;
                    } else {
                        statusEl.innerHTML = `<span class="text-emerald-600">Account Cleared</span>`;
                        noDebtMsg.classList.remove('hidden');
                    }
                })
                .catch(err => console.error(err));
        }

        function closePlayerModal() {
            modal.classList.add('hidden');
        }

        // Toggle sorting to bring players with pending dues to the top
        let isDueFirst = false;

        function sortByStatus() {
            const tbody = document.getElementById('players-table-body');
            const rows = Array.from(tbody.querySelectorAll('.player-row'));

            isDueFirst = !isDueFirst;

            rows.sort((a, b) => {
                const statusA = a.cells[1].innerText.toLowerCase();
                const statusB = b.cells[1].innerText.toLowerCase();

                const hasDueA = statusA.includes('due');
                const hasDueB = statusB.includes('due');

                if (hasDueA && !hasDueB) return isDueFirst ? -1 : 1;
                if (!hasDueA && hasDueB) return isDueFirst ? 1 : -1;
                return 0;
            });

            rows.forEach(row => tbody.appendChild(row));
        }

        // Open and close the Add Old Debt modal
        function openOpeningDebtModal() {
            openingDebtModal.classList.remove('hidden');
            document.getElementById('opening-debt-name').focus();
        }

        function closeOpeningDebtModal() {
            openingDebtModal.classList.add('hidden');
            const suggestions = document.getElementById('opening-debt-suggestions');
            if (suggestions) {
                suggestions.classList.add('hidden');
                suggestions.innerHTML = '';
            }
        }
    </script>
@endsection
