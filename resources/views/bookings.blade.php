@extends('layouts.app')

@section('content')
    <!-- Success & Error Toast Notifications -->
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
        <!-- Header, Date Filter & Apply All Button -->
        <div class="bg-white p-8 rounded-3xl border border-purple-100 shadow-sm flex justify-between items-center gap-6">
            <div>
                <h2 class="text-3xl font-bold text-slate-800">Advance & Daily Bookings</h2>
                <p class="text-sm text-slate-500 font-medium mt-1">
                    Active Game Sheet: <span class="font-bold text-purple-700">{{ $activeGameDate }}</span>
                </p>
            </div>

            <div class="flex items-center gap-4">
                <!-- Date Filter -->
                <form action="{{ url('/bookings') }}" method="GET"
                    class="flex items-center gap-2 bg-slate-50 border border-slate-200 rounded-xl px-3">
                    <label for="booking-date-filter" class="font-semibold text-slate-500">Date:</label>
                    <input type="date" name="date" id="booking-date-filter" value="{{ $selectedDate }}"
                        onchange="this.form.submit()"
                        class="px-2 py-3 bg-transparent focus:outline-none font-bold text-slate-700 cursor-pointer">
                </form>

                <!-- Apply All Pending Bookings to Today's Active Sheet -->
                <form action="{{ url('/bookings/apply-today') }}" method="POST"
                    onsubmit="return confirm('Apply all pending bookings to the {{ $activeGameDate }} sheet?');">
                    @csrf
                    <button type="submit"
                        class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-5 py-3 rounded-xl shadow-sm transition-colors flex items-center gap-2 cursor-pointer">
                        Apply Today's Bookings ({{ $pendingTodayCount }})
                    </button>
                </form>
            </div>
        </div>

        <!-- Main Grid: Add Booking Form & Bookings Table -->
        <div class="grid grid-cols-3 gap-6">
            <!-- Left: Add New Booking Form -->
            <div class="col-span-1 bg-white p-8 rounded-3xl border border-purple-100 shadow-sm">
                <h3 class="text-2xl font-bold text-slate-800 mb-6 bg-green-100 px-5 py-3.5 rounded-2xl">Add Booking</h3>

                <form action="{{ url('/bookings') }}" method="POST" class="flex flex-col gap-5">
                    @csrf

                    <!-- Player Name with Autocomplete -->
                    <div class="relative">
                        <label class="block text-base font-semibold text-slate-700 mb-2">Player Name</label>
                        <input type="text" name="player_name" id="booking_player_name" required autocomplete="off"
                            placeholder="Enter player name"
                            class="w-full px-4 py-3.5 text-lg bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500">
                        <ul id="booking-player-suggestions"
                            class="absolute z-20 w-full bg-white border border-purple-100 rounded-xl shadow-lg mt-2 hidden max-h-60 overflow-y-auto">
                        </ul>
                    </div>

                    <!-- Box Number & Quantity -->
<div class="flex gap-3">
    <div class="flex-1">
        <label class="block text-base font-semibold text-slate-700 mb-2">Box No.</label>
        <input type="number" name="box_number" id="create-booking-box" required min="0" max="99"
            placeholder="00-99" onwheel="this.blur();"
            class="w-full px-4 py-3.5 text-xl font-bold text-center bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500">
    </div>
    <div class="flex-1">
        <label class="block text-base font-semibold text-slate-700 mb-2">Quantity</label>
        <input type="number" name="quantity" id="create-booking-qty" required min="1" max="20" value="1"
            onwheel="this.blur();"
            class="w-full px-4 py-3.5 text-xl font-bold text-center bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500">
    </div>
</div>

                    <!-- Daily Recurring Checkbox -->
                    <label
                        class="flex items-center gap-3 p-4 bg-purple-50 border border-purple-200 rounded-xl cursor-pointer">
                        <input type="checkbox" name="is_recurring" id="create-is-recurring" value="1"
                            onchange="toggleDateInput('create-is-recurring', 'create-booking-date-wrapper', 'create-booking-date')"
                            class="w-5 h-5 text-purple-600 rounded cursor-pointer">
                        <div>
                            <span class="block font-bold text-purple-800">Every Day (Daily Fixed Booking)</span>
                            <span class="block text-xs text-purple-600">Reserve every day starting from
                                {{ $activeGameDate }}</span>
                        </div>
                    </label>

                    <!-- Book Until Date (From Active Game Date to Selected End Date) -->
                    <div id="create-booking-date-wrapper">
                        <label class="block text-base font-semibold text-slate-700 mb-2">Book Until Date</label>
                        <input type="date" name="booking_date" id="create-booking-date" min="{{ $activeGameDate }}"
                            value="{{ $selectedDate >= $activeGameDate ? $selectedDate : $activeGameDate }}" required
                            class="w-full px-4 py-3.5 text-lg font-bold bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 cursor-pointer">
                        <p class="text-xs text-slate-500 mt-2 font-medium">
                            Applies every day from {{ $activeGameDate }} up to the selected date.
                        </p>
                    </div>

                    <button type="submit"
                        class="w-full bg-purple-600 hover:bg-purple-700 text-white font-bold text-xl py-4 rounded-xl shadow-md transition-colors cursor-pointer">
                        Save Booking
                    </button>
                </form>
            </div>

            <!-- Right: Bookings List Table -->
            <div class="col-span-2 bg-white p-8 rounded-3xl border border-purple-100 shadow-sm flex flex-col">
                <h3 class="text-2xl font-bold text-slate-800 mb-6 bg-green-100 px-5 py-3.5 rounded-2xl">
                    Bookings for {{ $selectedDate }}
                </h3>

                <div class="overflow-y-auto flex-1">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b-2 border-slate-100 text-slate-500 text-base">
                                <th class="py-4 font-semibold">Player Name</th>
                                <th class="py-4 font-semibold">Box & Qty</th>
                                <th class="py-4 font-semibold">Schedule</th>
                                <th class="py-4 font-semibold text-center">Sheet Status</th>
                                <th class="py-4 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="text-base text-slate-700">
                            @forelse ($bookings as $booking)
                                @php
                                    $isCurrentSheet = $selectedDate === $activeGameDate;
                                    $isFutureDate = $selectedDate > $activeGameDate;
                                    $isAppliedToday = $booking->last_applied_date === $activeGameDate;
                                    $isEligibleToday =
                                        $booking->start_date <= $activeGameDate &&
                                        ($booking->is_recurring || $booking->booking_date >= $activeGameDate);
                                @endphp
                                <tr class="border-b border-slate-50 hover:bg-slate-50 transition-colors">
                                    <td class="py-4 font-bold text-slate-800">{{ $booking->player->name }}</td>
                                    <td class="py-4 font-bold text-purple-700">
                                        {{ str_pad($booking->box_number, 2, '0', STR_PAD_LEFT) }}
                                        (x{{ $booking->quantity }})
                                    </td>
                                    <td class="py-4">
                                        @if ($booking->is_recurring)
                                            <span
                                                class="bg-purple-100 text-purple-700 px-3 py-1 rounded-lg text-xs font-bold border border-purple-200">
                                                Every Day (From {{ $booking->start_date }})
                                            </span>
                                        @else
                                            <span
                                                class="bg-blue-100 text-blue-700 px-3 py-1 rounded-lg text-xs font-bold border border-blue-200">
                                                {{ $booking->start_date }} to {{ $booking->booking_date }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-4 text-center">
                                        @if ($isFutureDate)
                                            <span class="text-xs font-semibold text-slate-400">Scheduled</span>
                                        @elseif ($isCurrentSheet && $isAppliedToday)
                                            <span
                                                class="bg-emerald-100 text-emerald-700 px-3 py-1 rounded-lg text-xs font-bold border border-emerald-200">
                                                Applied
                                            </span>
                                        @elseif ($isCurrentSheet && $isEligibleToday)
                                            <form action="{{ url('/bookings/' . $booking->id . '/apply') }}"
                                                method="POST" class="inline">
                                                @csrf
                                                <button type="submit"
                                                    class="bg-emerald-50 text-emerald-700 hover:bg-emerald-600 hover:text-white border border-emerald-200 px-3 py-1 rounded-lg text-xs font-bold transition-colors cursor-pointer">
                                                    Apply Now
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs font-semibold text-slate-400">Past Date</span>
                                        @endif
                                    </td>
                                    <td class="py-4 text-right whitespace-nowrap">
                                        <button type="button" data-id="{{ $booking->id }}"
                                            data-player="{{ $booking->player->name }}"
                                            data-box="{{ $booking->box_number }}" data-qty="{{ $booking->quantity }}"
                                            data-date="{{ $booking->booking_date ?? $activeGameDate }}"
                                            data-recurring="{{ $booking->is_recurring ? '1' : '0' }}"
                                            onclick="openEditBookingModal(this)"
                                            class="bg-purple-100 text-purple-700 hover:bg-purple-600 hover:text-white px-3 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer mr-1">
                                            Edit
                                        </button>
                                        <form action="{{ url('/bookings/' . $booking->id) }}" method="POST"
                                            class="inline" onsubmit="return confirm('Delete this booking?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="bg-rose-100 text-rose-700 hover:bg-rose-600 hover:text-white px-3 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer">
                                                Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-16 text-center text-slate-400 font-medium text-lg">
                                        No bookings found for this date.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Booking Modal -->
    <div id="edit-booking-modal" class="fixed inset-0 z-[120] hidden">
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" onclick="closeEditBookingModal()"></div>

        <div
            class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[480px] bg-white rounded-3xl shadow-2xl flex flex-col overflow-hidden">
            <div class="px-8 py-6 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                <div>
                    <h3 class="text-2xl font-bold text-slate-800">Edit Booking</h3>
                    <p class="text-sm text-purple-700 font-bold mt-1" id="edit-booking-player-name"></p>
                </div>
                <button type="button" onclick="closeEditBookingModal()"
                    class="w-10 h-10 bg-slate-200 text-slate-500 rounded-full flex items-center justify-center hover:bg-rose-100 hover:text-rose-600 transition-colors cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                        stroke="currentColor" class="w-6 h-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form id="edit-booking-form" method="POST" class="p-8 flex flex-col gap-5 bg-white">
                @csrf
                @method('PUT')

                <div class="flex gap-3">
                    <div class="flex-1">
                        <label class="block text-sm font-bold text-slate-700 mb-2">Box No (00-99)</label>
                        <input type="number" name="box_number" id="edit-booking-box" required min="0"
                            max="99"
                            class="w-full px-4 py-3 text-xl font-bold text-center bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500">
                    </div>
                    <div class="flex-1">
                        <label class="block text-sm font-bold text-slate-700 mb-2">Quantity (1-20)</label>
                        <input type="number" name="quantity" id="edit-booking-qty" required min="1"
                            max="20"
                            class="w-full px-4 py-3 text-xl font-bold text-center bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500">
                    </div>
                </div>

                <label class="flex items-center gap-3 p-4 bg-purple-50 border border-purple-200 rounded-xl cursor-pointer">
                    <input type="checkbox" name="is_recurring" id="edit-is-recurring" value="1"
                        onchange="toggleDateInput('edit-is-recurring', 'edit-booking-date-wrapper', 'edit-booking-date')"
                        class="w-5 h-5 text-purple-600 rounded cursor-pointer">
                    <span class="font-bold text-purple-800">Every Day (Daily Fixed Booking)</span>
                </label>

                <div id="edit-booking-date-wrapper">
                    <label class="block text-sm font-bold text-slate-700 mb-2">Book Until Date</label>
                    <input type="date" name="booking_date" id="edit-booking-date" min="{{ $activeGameDate }}"
                        class="w-full px-4 py-3 font-bold bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 cursor-pointer">
                </div>

                <div class="flex justify-end gap-3 mt-2">
                    <button type="button" onclick="closeEditBookingModal()"
                        class="px-5 py-3 rounded-xl font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-colors cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit"
                        class="px-6 py-3 rounded-xl font-bold text-white bg-purple-600 hover:bg-purple-700 shadow-md transition-colors cursor-pointer">
                        Update Booking
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Toggle visibility and required state of the date field based on recurring checkbox
        function toggleDateInput(checkboxId, wrapperId, inputId) {
            const checkbox = document.getElementById(checkboxId);
            const wrapper = document.getElementById(wrapperId);
            const input = document.getElementById(inputId);

            if (checkbox.checked) {
                wrapper.classList.add('hidden');
                input.required = false;
            } else {
                wrapper.classList.remove('hidden');
                input.required = true;
            }
        }

        // Open edit booking modal pre-filled from button data attributes
        function openEditBookingModal(btn) {
            const data = btn.dataset;
            document.getElementById('edit-booking-form').action = `/bookings/${data.id}`;
            document.getElementById('edit-booking-player-name').innerText = 'Player: ' + data.player;
            document.getElementById('edit-booking-box').value = data.box;
            document.getElementById('edit-booking-qty').value = data.qty;
            document.getElementById('edit-is-recurring').checked = data.recurring === '1';
            document.getElementById('edit-booking-date').value = data.date || '{{ $activeGameDate }}';

            toggleDateInput('edit-is-recurring', 'edit-booking-date-wrapper', 'edit-booking-date');
            document.getElementById('edit-booking-modal').classList.remove('hidden');
        }

        function closeEditBookingModal() {
            document.getElementById('edit-booking-modal').classList.add('hidden');
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Auto-hide toast notifications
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

            // Enforce strict numeric bounds for box numbers (00-99) and sheet quantities (1-20)
            const MAX_BOX_NUMBER = 99;
            const MAX_SHEETS_PER_BOX = 20;

            function applyBookingValidation(inputElement, type) {
                if (!inputElement) return;

                inputElement.addEventListener('keydown', function(e) {
                    if (['e', 'E', '+', '-', '.'].includes(e.key)) {
                        e.preventDefault();
                    }
                });

                inputElement.addEventListener('input', function() {
                    this.value = this.value.replace(/\D/g, '');

                    if (this.value !== '') {
                        let val = parseInt(this.value, 10);

                        if (type === 'box') {
                            if (val > MAX_BOX_NUMBER) this.value = MAX_BOX_NUMBER;
                            if (val < 0) this.value = '';
                        } else if (type === 'qty') {
                            if (val > MAX_SHEETS_PER_BOX) this.value = MAX_SHEETS_PER_BOX;
                            if (val < 1) this.value = '';
                        }
                    }
                });
            }

            applyBookingValidation(document.getElementById('create-booking-box'), 'box');
            applyBookingValidation(document.getElementById('create-booking-qty'), 'qty');
            applyBookingValidation(document.getElementById('edit-booking-box'), 'box');
            applyBookingValidation(document.getElementById('edit-booking-qty'), 'qty');

            // Player name autocomplete with keyboard arrow navigation
            const input = document.getElementById('booking_player_name');
            const suggestionsBox = document.getElementById('booking-player-suggestions');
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

            input.addEventListener('input', function() {
                const query = this.value.trim();
                currentFocusIndex = -1;

                if (query.length < 1) {
                    suggestionsBox.classList.add('hidden');
                    suggestionsBox.innerHTML = '';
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
                                    'px-4 py-3 hover:bg-purple-50 cursor-pointer border-b border-slate-50 last:border-0 font-bold text-slate-700';
                                li.innerText = player.name;
                                li.addEventListener('click', () => {
                                    input.value = player.name;
                                    suggestionsBox.classList.add('hidden');
                                    currentFocusIndex = -1;
                                });
                                suggestionsBox.appendChild(li);
                            });
                        } else {
                            suggestionsBox.classList.add('hidden');
                        }
                    })
                    .catch(err => console.error(err));
            });

            // Handle ArrowDown, ArrowUp, Enter, and Escape key navigation
            input.addEventListener('keydown', function(e) {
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
                if (!input.contains(e.target) && !suggestionsBox.contains(e.target)) {
                    suggestionsBox.classList.add('hidden');
                    currentFocusIndex = -1;
                }
            });
        });
    </script>
@endsection
