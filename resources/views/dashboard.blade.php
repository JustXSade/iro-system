@extends('layouts.app')

@section('content')
    <!-- Success & Error Alerts -->
    @if (session('success'))
        <div id="toast-alert"
            class="fixed top-8 right-8 bg-emerald-500 text-white px-6 py-4 rounded-2xl shadow-xl flex items-center gap-3 z-50 transition-opacity duration-500">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                class="w-6 h-6">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span class="text-lg font-semibold">{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div id="toast-alert-error"
            class="fixed top-8 right-8 bg-rose-500 text-white px-6 py-4 rounded-2xl shadow-xl flex items-center gap-3 z-50 transition-opacity duration-500">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                stroke="currentColor" class="w-6 h-6">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <span class="text-lg font-semibold">{{ $errors->first() }}</span>
        </div>
    @endif

    <!-- Live Board Section -->
    <div id="live-board-section"
        class="bg-white p-8 rounded-3xl border border-purple-100 shadow-sm mt-6 mb-6 transition-all duration-300">
        <div class="flex justify-between items-center mb-8">
            <div class="flex items-center gap-3">
                <h2 class="text-3xl font-bold text-slate-800">Live Board Status
                    <span class="text-xl text-slate-500 font-medium">(00-99)</span>
                </h2>

                <!-- Full Screen Toggle Button -->
                <button type="button" id="fullscreen-btn"
                    class="bg-purple-100 text-purple-700 hover:bg-purple-200 px-4 py-2 rounded-xl text-sm font-bold flex items-center gap-2 transition-colors shadow-sm cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                        stroke="currentColor" class="w-4 h-4">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15" />
                    </svg>
                    Full Screen
                </button>

                <!-- Copy Full Board Status for WhatsApp Group -->
                <button type="button" id="copy-board-btn" onclick="copyBoardStatus(this)"
                    class="bg-emerald-100 text-emerald-700 hover:bg-emerald-600 hover:text-white px-4 py-2 rounded-xl text-sm font-bold flex items-center gap-2 transition-all duration-200 active:scale-95 shadow-sm cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.2"
                        stroke="currentColor" class="w-4 h-4">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M15.666 3.888A2.25 2.25 0 0013.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 01-.75.75H9a.75.75 0 01-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 01-2.25 2.25H6.75A2.25 2.25 0 014.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 011.927-.184" />
                    </svg>
                    <span>Copy Board</span>
                </button>

                <!-- Sheet Start Time Settings Button -->
                <button type="button" onclick="openResetTimeModal()" title="Sheet Start Time Settings"
                    class="bg-slate-100 text-slate-600 hover:bg-slate-200 hover:text-purple-700 p-2 rounded-xl transition-colors shadow-sm cursor-pointer flex items-center gap-1.5 px-3 text-sm font-bold">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                        stroke="currentColor" class="w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>{{ \Carbon\Carbon::createFromFormat('H:i', $resetTime)->format('h:i A') }}</span>
                </button>
            </div>

            <!-- Status Indicators -->
            <div class="flex gap-6 text-base font-semibold">
                <span class="flex items-center gap-2 text-green-600">
                    <div class="w-4 h-4 rounded-full bg-green-500"></div> Available
                </span>
                <span class="flex items-center gap-2 text-amber-500">
                    <div class="w-4 h-4 rounded-full bg-amber-400"></div> Ending Soon
                </span>
                <span class="flex items-center gap-2 text-slate-400">
                    <div class="w-4 h-4 rounded-full bg-slate-200"></div> Sold Out
                </span>
            </div>
        </div>

        <!-- 10x10 Grid (00 to 99) -->
        <div class="grid grid-cols-10 gap-3">
            @for ($i = 0; $i <= 99; $i++)
                @php
                    $sold = $boxStats[$i] ?? 0;
                    $available = 20 - $sold;
                    $boxLabel = str_pad($i, 2, '0', STR_PAD_LEFT);

                    $bgClass = 'bg-green-50 border-green-200 hover:bg-green-100';
                    $textClass = 'text-green-700';
                    $badgeClass = 'bg-green-200/50 text-green-700';
                    $cursorClass = 'cursor-pointer';

                    if ($available == 0) {
                        $bgClass = 'bg-slate-50 border-slate-200 opacity-70';
                        $textClass = 'text-slate-400';
                        $badgeClass = 'bg-slate-200/50 text-slate-500';
                        $cursorClass = 'cursor-not-allowed';
                    } elseif ($available <= 5) {
                        $bgClass = 'bg-amber-50 border-amber-200 hover:bg-amber-100';
                        $textClass = 'text-amber-600';
                        $badgeClass = 'bg-amber-200/50 text-amber-700';
                    }
                @endphp

                <button type="button" {{ $available == 0 ? 'disabled' : '' }}
                    class="{{ $bgClass }} border rounded-xl py-3 px-2 flex flex-col items-center justify-center transition-colors shadow-sm {{ $cursorClass }}">
                    <span class="text-3xl font-bold {{ $textClass }}">{{ $boxLabel }}</span>
                    <span class="text-sm font-bold {{ $badgeClass }} px-3 py-1 rounded-full mt-1.5">
                        {{ $available == 0 ? 'Sold Out' : $available . ' left' }}
                    </span>
                </button>
            @endfor
        </div>
    </div>

    <div class="flex flex-col gap-6">
        <!-- Top Section: Summary Cards -->
        <div class="grid grid-cols-4 gap-6">

            <!-- 1. Total Revenue Card -->
            <div
                class="bg-white p-8 rounded-3xl border border-purple-100 shadow-sm flex items-center gap-6 hover:shadow-md transition-shadow">
                <div
                    class="w-16 h-16 rounded-full bg-purple-50 flex items-center justify-center text-purple-600 border border-purple-100 shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                        stroke="currentColor" class="w-9 h-9">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M21 12a2.25 2.25 0 00-2.25-2.25H15a3 3 0 11-6 0H5.25A2.25 2.25 0 003 12m18 0v6a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 9m18 0V6a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 6v3" />
                    </svg>
                </div>
                <div>
                    <p class="text-base font-semibold text-slate-500 uppercase tracking-wide">Total Revenue</p>
                    <h3 class="text-3xl font-bold text-slate-800 mt-1">Rs. {{ number_format($totalRevenue, 2) }}</h3>
                </div>
            </div>

            <!-- 2. Cash Collected Card -->
            <div
                class="bg-white p-8 rounded-3xl border border-purple-100 shadow-sm flex items-center gap-6 hover:shadow-md transition-shadow">
                <div
                    class="w-16 h-16 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 border border-emerald-100 shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                        stroke="currentColor" class="w-9 h-9">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <div>
                    <p class="text-base font-semibold text-slate-500 uppercase tracking-wide">Cash Collected</p>
                    <h3 class="text-3xl font-bold text-slate-800 mt-1">Rs. {{ number_format($cashCollected, 2) }}</h3>
                </div>
            </div>

            <!-- 3. Daily Pending Payments Card -->
            <div
                class="bg-white p-8 rounded-3xl border border-purple-100 shadow-sm flex items-center gap-6 hover:shadow-md transition-shadow">
                <div
                    class="w-16 h-16 rounded-full bg-rose-50 flex items-center justify-center text-rose-600 border border-rose-100 shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                        stroke="currentColor" class="w-9 h-9">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div>
                    <p class="text-base font-semibold text-slate-500 uppercase tracking-wide">Daily Pending</p>
                    <h3 class="text-3xl font-bold text-slate-800 mt-1">Rs. {{ number_format($dailyPending, 2) }}</h3>
                </div>
            </div>

            <!-- 4. Total Boxes Card -->
            <div
                class="bg-white p-8 rounded-3xl border border-purple-100 shadow-sm flex items-center gap-6 hover:shadow-md transition-shadow">
                <div
                    class="w-16 h-16 rounded-full bg-blue-50 flex items-center justify-center text-blue-600 border border-blue-100 shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                        stroke="currentColor" class="w-9 h-9">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                    </svg>
                </div>
                <div>
                    <p class="text-base font-semibold text-slate-500 uppercase tracking-wide">Total Boxes</p>
                    <h3 class="text-3xl font-bold text-slate-800 mt-1">{{ $totalBoxes }}</h3>
                </div>
            </div>
        </div>

        <!-- Bottom Section: Form & Table -->
        <div class="grid grid-cols-3 gap-6">

            <!-- Left: Quick Entry Form (1/3 Width) -->
            <div class="col-span-1 bg-white p-8 rounded-3xl border border-purple-100 shadow-sm min-h-[500px]">
                <h2 class="text-2xl font-bold text-slate-800 mb-6 bg-green-100 px-5 py-3.5 rounded-2xl">Add New Entry</h2>

                <!-- Entry Form -->
                <form action="{{ url('/store-entry') }}" method="POST" id="quickEntryForm">
                    @csrf

                    <!-- Player Name Input with Autocomplete -->
                    <div class="mb-5 relative">
                        <label class="block text-base font-semibold text-slate-700 mb-2">Player Name</label>
                        <input type="text" name="player_name" id="player_name" required autocomplete="off"
                            class="w-full px-4 py-3.5 text-lg bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all placeholder:text-slate-400"
                            placeholder="Enter player name">

                        <!-- Suggestions Dropdown Box -->
                        <ul id="player-suggestions"
                            class="absolute z-10 w-full bg-white border border-purple-100 rounded-xl shadow-lg mt-2 hidden max-h-60 overflow-y-auto">
                        </ul>
                    </div>

                    <!-- Dynamic Box Entries Container -->
                    <div id="box-entries-container">
                        <!-- First Entry Row (Cannot be removed) -->
                        <div class="flex gap-3 mb-4 items-end">
                            <div class="flex-1">
                                <label class="block text-base font-semibold text-slate-700 mb-2">Box No.</label>
                                <input type="number" name="box_number[]" required min="0" max="99"
                                    class="w-full px-4 py-3.5 text-xl font-bold text-center bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all placeholder:text-slate-300"
                                    placeholder="00-99">
                            </div>

                            <div class="flex-1">
                                <label class="block text-base font-semibold text-slate-700 mb-2">Quantity</label>
                                <input type="number" name="quantity[]" required min="1" max="20"
                                    value="1"
                                    class="w-full px-4 py-3.5 text-xl font-bold text-center bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all placeholder:text-slate-300">
                            </div>
                        </div>
                    </div>

                    <!-- Add Another Box Button -->
                    <button type="button" id="add-box-btn"
                        class="w-full py-3.5 mb-6 border-2 border-dashed border-purple-300 text-purple-600 font-bold text-base rounded-xl hover:bg-purple-50 transition-colors flex items-center justify-center gap-2 cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                            stroke="currentColor" class="w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        Add Another Box
                    </button>

                    <!-- Payment Section -->
                    <div class="mb-6 bg-slate-50 p-5 rounded-2xl border border-slate-200 shadow-inner">

                        <!-- Total Bill Display -->
                        <div class="flex justify-between items-center mb-5 border-b border-slate-200 pb-4">
                            <span class="text-lg font-bold text-slate-700">Total Bill Amount:</span>
                            <span class="text-3xl font-extrabold text-purple-700" id="total-bill-display">Rs. 100</span>
                        </div>

                        <!-- Cash Paid Now Input -->
                        <div>
                            <label class="block text-base font-semibold text-slate-700 mb-2">Cash Paid Now (Rs.)</label>
                            <div class="relative">
                                <span
                                    class="absolute left-4 top-1/2 -translate-y-1/2 text-lg font-bold text-slate-400">Rs.</span>
                                <input type="number" name="cash_paid" min="0" value="0" required
                                    onfocus="if(this.value=='0') this.value='';"
                                    onblur="if(this.value=='') this.value='0';" onwheel="this.blur();"
                                    class="w-full pl-12 pr-4 py-3.5 text-xl font-bold text-slate-800 bg-white border border-emerald-300 rounded-xl focus:outline-none focus:ring-4 focus:ring-emerald-100 focus:border-emerald-500 transition-all placeholder:text-emerald-300">
                            </div>
                            <p class="text-xs text-slate-500 mt-3 font-medium flex items-center gap-1.5">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="2" stroke="currentColor" class="w-4 h-4 shrink-0">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                                </svg>
                                සම්පූර්ණයෙන්ම ණයට සෙල්ලම් කරන්නේ නම් 0 ලෙස තබන්න.
                            </p>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit"
                        class="w-full bg-purple-600 hover:bg-purple-700 text-white font-bold text-xl py-4 rounded-xl shadow-md hover:shadow-lg transition-all focus:outline-none focus:ring-4 focus:ring-purple-300 cursor-pointer">
                        Save Entry
                    </button>

                </form>
            </div>

            <!-- Right: Today's Transactions Table (2/3 Width) -->
            <div
                class="col-span-2 bg-white p-8 rounded-3xl border border-purple-100 shadow-sm min-h-[500px] flex flex-col">
                <h2 class="text-2xl font-bold text-slate-800 mb-6 bg-green-100 px-5 py-3.5 rounded-2xl">Today's
                    Transactions</h2>

                <!-- Table Container with Scrollbar -->
                <div class="flex-1 overflow-y-auto pr-2" style="max-height: 480px;">
                    <table class="w-full text-left border-collapse">
                        <thead class="sticky top-0 bg-white z-10">
                            <tr class="border-b-2 border-slate-100 text-slate-500 text-base">
                                <th class="py-4 font-semibold w-24">Time</th>
                                <th class="py-4 font-semibold w-36">Player Name</th>
                                <th class="py-4 font-semibold">Boxes</th>
                                <th class="py-4 font-semibold text-right">Amount</th>
                                <th class="py-4 font-semibold text-center">Status</th>
                                <th class="py-4 font-semibold text-right">Due Amount</th>
                                <th class="py-4 font-semibold text-center">Copy</th>
                                <th class="py-4 font-semibold text-center">Edit</th>
                            </tr>
                        </thead>

                        <tbody class="text-base text-slate-700">
                            @forelse ($transactions as $transaction)
                                <tr class="border-b border-slate-50 hover:bg-slate-50 transition-colors">
                                    <td class="py-4 text-sm text-slate-400 font-medium">
                                        {{ $transaction->created_at->format('h:i A') }}
                                    </td>
                                    <td class="py-4 font-bold text-slate-800">
                                        {{ $transaction->player->name }}
                                    </td>
                                    <td class="py-4 font-semibold text-purple-700">
                                        {{ $transaction->combined_boxes }}
                                    </td>
                                    <td class="py-4 font-bold text-right text-slate-800">
                                        Rs. {{ number_format($transaction->total_amount, 2) }}
                                    </td>
                                    <td class="py-4 text-center">
                                        @if ($transaction->player->balance == 0)
                                            <span
                                                class="bg-emerald-100 text-emerald-700 px-3 py-1 rounded-lg text-xs font-bold border border-emerald-200">Cleared</span>
                                        @elseif ($transaction->player->balance < 0)
                                            <span
                                                class="bg-rose-100 text-rose-700 px-3 py-1 rounded-lg text-xs font-bold border border-rose-200">Pending</span>
                                        @else
                                            <span
                                                class="bg-amber-100 text-amber-700 px-3 py-1 rounded-lg text-xs font-bold border border-amber-200">Advance</span>
                                        @endif
                                    </td>
                                    <td class="py-4 font-bold text-right whitespace-nowrap">
                                        @if ($transaction->player->balance < 0)
                                            <span class="text-rose-600">Rs.
                                                {{ number_format(abs($transaction->player->balance), 2) }}</span>
                                        @else
                                            <span class="text-slate-300">-</span>
                                        @endif
                                    </td>
                                    <td class="py-4 text-center">
                                        <button type="button"
                                            onclick="copyPlayerSummary({{ $transaction->player->id }}, this)"
                                            class="bg-emerald-50 text-emerald-700 hover:bg-emerald-600 hover:text-white border border-emerald-200 px-3 py-1.5 rounded-lg text-xs font-bold inline-flex items-center gap-1.5 transition-all duration-200 active:scale-95 cursor-pointer">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                stroke-width="2.2" stroke="currentColor" class="w-4 h-4">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M15.666 3.888A2.25 2.25 0 0013.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 01-.75.75H9a.75.75 0 01-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 01-2.25 2.25H6.75A2.25 2.25 0 014.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 011.927-.184" />
                                            </svg>
                                            <span>Copy</span>
                                        </button>
                                    </td>
                                    <td class="py-4 text-center">
                                        <button type="button"
                                            onclick='openEditTxModal(@json($transaction->player->name), @json($transaction->items))'
                                            class="bg-purple-50 text-purple-700 hover:bg-purple-600 hover:text-white border border-purple-200 px-3 py-1.5 rounded-lg text-xs font-bold inline-flex items-center gap-1 transition-colors cursor-pointer">
                                            Edit
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-16 text-center text-slate-400">
                                        <span class="text-lg font-medium">No transactions yet for today.</span>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Sheet Start Time Settings Modal -->
    <div id="reset-time-modal" class="fixed inset-0 z-[120] hidden">
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" onclick="closeResetTimeModal()"></div>

        <div
            class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[460px] bg-white rounded-3xl shadow-2xl flex flex-col overflow-hidden">
            <div class="px-8 py-6 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                <div>
                    <h3 class="text-2xl font-bold text-slate-800">Sheet Start Time</h3>
                    <p class="text-sm text-slate-500 font-medium mt-1">Set daily cutoff time to start a new 00-99 sheet</p>
                </div>
                <button type="button" onclick="closeResetTimeModal()"
                    class="w-10 h-10 bg-slate-200 text-slate-500 rounded-full flex items-center justify-center hover:bg-rose-100 hover:text-rose-600 transition-colors cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                        stroke="currentColor" class="w-6 h-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form action="{{ url('/settings/reset-time') }}" method="POST" class="p-8 flex flex-col gap-5 bg-white">
                @csrf
                <div>
                    <label for="reset-time-input" class="block text-sm font-bold text-slate-700 mb-2">Daily Start / Reset
                        Time</label>
                    <input type="time" id="reset-time-input" name="reset_time" value="{{ $resetTime }}" required
                        class="w-full px-4 py-3.5 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 font-bold text-xl text-slate-800 cursor-pointer">
                    <p class="text-xs text-slate-500 mt-2 font-medium">
                        Entries recorded at or after this time will automatically start the new game date.
                    </p>
                </div>

                <div class="flex justify-end gap-3 mt-2">
                    <button type="button" onclick="closeResetTimeModal()"
                        class="px-5 py-3 rounded-xl font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-colors cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit"
                        class="px-6 py-3 rounded-xl font-bold text-white bg-purple-600 hover:bg-purple-700 shadow-md transition-colors cursor-pointer">
                        Save Time
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit / Delete Transaction Modal -->
    <div id="edit-tx-modal" class="fixed inset-0 z-[120] hidden">
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" onclick="closeEditTxModal()"></div>

        <div
            class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[560px] bg-white rounded-3xl shadow-2xl flex flex-col overflow-hidden">
            <div class="px-8 py-6 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                <div>
                    <h3 class="text-2xl font-bold text-slate-800">Edit / Delete Entry</h3>
                    <p class="text-sm text-purple-700 font-bold mt-1" id="edit-tx-player-name"></p>
                </div>
                <button type="button" onclick="closeEditTxModal()"
                    class="w-10 h-10 bg-slate-200 text-slate-500 rounded-full flex items-center justify-center hover:bg-rose-100 hover:text-rose-600 transition-colors cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                        stroke="currentColor" class="w-6 h-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div id="edit-tx-items-container" class="p-8 flex flex-col gap-4 max-h-[65vh] overflow-y-auto bg-white">
            </div>
        </div>
    </div>

    <!-- Unified Script for Dynamic Rows, Validation, Autocomplete, Full Screen, Settings & Clipboard -->
    <script>
        // Server data injected for offline WhatsApp clipboard formatting
        const BOARD_STATS = @json($boxStats);
        const GAME_DATE = @json($gameDate);
        const PLAYER_DAILY_SUMMARIES = @json($playerDailySummaries);

        // Settings modal controls
        function openResetTimeModal() {
            document.getElementById('reset-time-modal').classList.remove('hidden');
        }

        function closeResetTimeModal() {
            document.getElementById('reset-time-modal').classList.add('hidden');
        }

        // Open modal to edit or delete individual box items in a grouped transaction
        function openEditTxModal(playerName, items) {
            const modal = document.getElementById('edit-tx-modal');
            const container = document.getElementById('edit-tx-items-container');
            const csrfToken = '{{ csrf_token() }}';

            document.getElementById('edit-tx-player-name').innerText = 'Player: ' + playerName;
            container.innerHTML = '';

            items.forEach(item => {
                const row = document.createElement('div');
                row.className = 'p-4 bg-slate-50 rounded-2xl border border-slate-200 flex items-end gap-3';

                row.innerHTML = `
                    <form action="/transactions/${item.id}" method="POST" class="flex-1 flex items-end gap-3">
                        <input type="hidden" name="_token" value="${csrfToken}">
                        <input type="hidden" name="_method" value="PUT">
                        <div class="flex-1">
                            <label class="block text-xs font-bold text-slate-600 mb-1">Box No (00-99)</label>
                            <input type="number" name="box_number" min="0" max="99" required value="${item.box_number}"
                                class="w-full px-3 py-2 text-lg font-bold text-center bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500">
                        </div>
                        <div class="flex-1">
                            <label class="block text-xs font-bold text-slate-600 mb-1">Quantity (1-20)</label>
                            <input type="number" name="quantity" min="1" max="20" required value="${item.quantity}"
                                class="w-full px-3 py-2 text-lg font-bold text-center bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500">
                        </div>
                        <button type="submit"
                            class="bg-purple-600 hover:bg-purple-700 text-white font-bold px-4 py-2.5 rounded-xl text-sm transition-colors cursor-pointer">
                            Update
                        </button>
                    </form>
                    <form action="/transactions/${item.id}" method="POST" onsubmit="return confirm('Delete this box entry and adjust player balance?');">
                        <input type="hidden" name="_token" value="${csrfToken}">
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit"
                            class="bg-rose-100 hover:bg-rose-600 text-rose-700 hover:text-white font-bold px-4 py-2.5 rounded-xl text-sm transition-colors cursor-pointer">
                            Delete
                        </button>
                    </form>
                `;

                container.appendChild(row);
            });

            modal.classList.remove('hidden');
        }

        function closeEditTxModal() {
            document.getElementById('edit-tx-modal').classList.add('hidden');
        }
        // Copy text to clipboard with fallback for non-HTTPS local domains (.test)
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

        // Animate button state to "Copied!" with checkmark and revert after 2 seconds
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

            btn.classList.remove('bg-emerald-50', 'bg-emerald-100', 'text-emerald-700');
            btn.classList.add('bg-emerald-600', 'text-white', 'scale-105', 'shadow-md');

            btn._copyTimeout = setTimeout(() => {
                btn.innerHTML = btn.dataset.originalHtml;
                btn.className = btn.dataset.originalClass;
            }, 2000);
        }

        // Convert numeric strings (e.g. "2026") into keycap emoji digits
        function toEmojiDigits(str) {
            const emojiMap = {
                '0': '0️⃣', '1': '1️⃣', '2': '2️⃣', '3': '3️⃣', '4': '4️⃣',
                '5': '5️⃣', '6': '6️⃣', '7': '7️⃣', '8': '8️⃣', '9': '9️⃣'
            };
            return String(str).replace(/\d/g, digit => emojiMap[digit] || digit);
        }

        // Build formatted WhatsApp group message for remaining 00-99 boxes
        function copyBoardStatus(btn) {
            const maxSheets = 20;
            const [year, month, day] = GAME_DATE.split('-');

            // Group remaining boxes by tens (00-09, 10-19, ..., 90-99) and omit sold-out boxes
            let boardLines = [];
            for (let group = 0; group < 10; group++) {
                let groupLines = [];

                for (let offset = 0; offset < 10; offset++) {
                    const boxNum = (group * 10) + offset;
                    const sold = parseInt(BOARD_STATS[boxNum] || 0, 10);
                    const available = Math.max(0, maxSheets - sold);

                    if (available > 0) {
                        const boxLabel = String(boxNum).padStart(2, '0');
                        groupLines.push(`${boxLabel}/${available}`);
                    }
                }

                if (groupLines.length > 0) {
                    if (boardLines.length > 0) {
                        boardLines.push('🌹🌹');
                    }
                    boardLines.push(...groupLines);
                }
            }

            if (boardLines.length === 0) {
                boardLines.push('සියලුම අංක අවසන් වී ඇත.');
            }

            const message = [
                `👸ගංගාගේ කොටු කොලේ 🌹 හෝමාගම / මිනිපේ   `,
                `ඉතිරි අංක ටික කපා ගන්න 💯 (call 078 4447774) `,
                ` අංක ඕන අය වට්ස්ඇප් මැසේජ් එකක් දාන්න `,
                ` *මිතුරන් අතරේ පමණයි.👍* `,
                '',
                ` ගිනුම් විස්තර`,
                '',
                `============`,
                `*006201037970000101*`,
                `*PRASAD NISHANTHA VITHANAGE*`,
                `*CDB FINANCE*`,
                `*KOTTAWA BRANCH*`,
                '    ',
                `  🌞${toEmojiDigits(year)}`,
                `        🌹${toEmojiDigits(month)}🌹`,
                `           ${toEmojiDigits(day)}`,
                '',
                ...boardLines,
                `*කොටු කොලේ අංක කැපු සියලුම දෙනා සවස 7 ට පෙර මුදල් ගෙවා රිසිට් පත ඉදිරිපත් කර තමන්ගේ අංකය තහවුරු කරගන්න.*🫂💰`,
                `*මුදල් නොගෙවූ සියලු දෙනාගේ   අංක සවස 7 පසු වූ විට අවලංගු කරනු ලැබේ* 🫂`,
                '',
                `ගිනුම් විස්තර`,
                `============`,
                `106956274923`,
                `K G N S KUBUREGEDARA`,
                `SAMPATH BANK`,
                `HOMAGAMA BRANCH `,
                `==========`,
                `049200255882163`,
                `KUBUREGEDARA NERANJALA SAROJANI`,
                `PEOPLES BANK`,
                `HOMAGAMA BRANCH`,
                `==========`,
                `*006201037970000101*`,
                `*PRASAD NISHANTHA VITHANAGE*`,
                `*CDB FINANCE*`,
                `*KOTTAWA BRANCH*`,
                `🙏👍🤝🫂`,
                `💰 *විස්වාසයෙන් කොටු කපා ගන්න*💯`
            ].join('\n');

            copyToClipboard(message, btn);
        }

        // Build formatted WhatsApp inbox message for a single player's daily summary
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

        document.addEventListener('DOMContentLoaded', function() {
            const MAX_SHEETS_PER_BOX = 20;
            const MAX_BOX_NUMBER = 99;
            const UNIT_PRICE = 100;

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

            // Recalculate total bill whenever box quantities change
            function calculateTotalBill() {
                let totalQuantity = 0;
                const qtyInputs = document.querySelectorAll('input[name="quantity[]"]');

                qtyInputs.forEach(input => {
                    let val = parseInt(input.value) || 0;
                    totalQuantity += val;
                });

                const totalAmount = totalQuantity * UNIT_PRICE;
                document.getElementById('total-bill-display').innerText = 'Rs. ' + totalAmount.toLocaleString(
                    'en-US');
            }

            // Enforce numeric bounds for box numbers (00-99) and sheet quantities (1-20)
            function applyValidation(inputElement, type) {
                inputElement.addEventListener('keydown', function(e) {
                    if (['e', 'E', '+', '-', '.'].includes(e.key)) {
                        e.preventDefault();
                    }
                });

                inputElement.addEventListener('input', function() {
                    this.value = this.value.replace(/\D/g, '');

                    if (this.value !== '') {
                        let val = parseInt(this.value);

                        if (type === 'box') {
                            if (val > MAX_BOX_NUMBER) this.value = MAX_BOX_NUMBER;
                            if (val < 0) this.value = '';
                        } else if (type === 'qty') {
                            if (val > MAX_SHEETS_PER_BOX) this.value = MAX_SHEETS_PER_BOX;
                            if (val < 1) this.value = '';
                            calculateTotalBill();
                        }
                    } else if (type === 'qty') {
                        calculateTotalBill();
                    }
                });
            }

            document.querySelectorAll('input[name="box_number[]"]').forEach(el => applyValidation(el, 'box'));
            document.querySelectorAll('input[name="quantity[]"]').forEach(el => applyValidation(el, 'qty'));
            calculateTotalBill();

            // Dynamic box entry row creation and removal
            const container = document.getElementById('box-entries-container');
            const addBtn = document.getElementById('add-box-btn');

            addBtn.addEventListener('click', function() {
                const row = document.createElement('div');
                row.className = 'flex gap-3 mb-4 items-center entry-row';

                row.innerHTML = `
                    <div class="flex-1">
                        <input type="number" name="box_number[]" required min="0" max="${MAX_BOX_NUMBER}"
                            class="dynamic-box w-full px-4 py-3.5 text-xl font-bold text-center bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all placeholder:text-slate-300"
                            placeholder="00-${MAX_BOX_NUMBER}">
                    </div>
                    <div class="flex-1">
                        <input type="number" name="quantity[]" required min="1" max="${MAX_SHEETS_PER_BOX}" value="1"
                            class="dynamic-qty w-full px-4 py-3.5 text-xl font-bold text-center bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all placeholder:text-slate-300">
                    </div>
                    <button type="button" class="remove-btn w-12 h-[54px] bg-rose-50 text-rose-500 border border-rose-200 rounded-xl flex items-center justify-center hover:bg-rose-100 transition-colors shrink-0 cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                `;

                container.appendChild(row);
                applyValidation(row.querySelector('.dynamic-box'), 'box');
                applyValidation(row.querySelector('.dynamic-qty'), 'qty');
                calculateTotalBill();

                row.querySelector('.remove-btn').addEventListener('click', function() {
                    row.remove();
                    calculateTotalBill();
                });
            });

            // Player name autocomplete with keyboard navigation
            const playerNameInput = document.getElementById('player_name');
            const suggestionsBox = document.getElementById('player-suggestions');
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

            playerNameInput.addEventListener('input', function() {
                const query = this.value.trim();
                currentFocusIndex = -1;

                if (query.length < 1) {
                    suggestionsBox.classList.add('hidden');
                    suggestionsBox.innerHTML = '';
                    return;
                }

                fetch(`/players/search?q=${encodeURIComponent(query)}`)
                    .then(response => response.json())
                    .then(players => {
                        suggestionsBox.innerHTML = '';
                        currentFocusIndex = -1;

                        if (players.length > 0) {
                            suggestionsBox.classList.remove('hidden');

                            players.forEach(player => {
                                const li = document.createElement('li');
                                li.className =
                                    'px-4 py-3 hover:bg-purple-50 cursor-pointer border-b border-slate-50 last:border-0 flex justify-between items-center transition-colors';

                                let balanceHtml = '';
                                if (player.balance < 0) {
                                    balanceHtml =
                                        `<span class="bg-rose-100 text-rose-700 px-2 py-1 rounded-lg text-xs font-bold border border-rose-200">Due: Rs. ${Math.abs(player.balance).toLocaleString()}</span>`;
                                }

                                li.innerHTML =
                                    `<span class="text-base font-bold text-slate-700">${player.name}</span> ${balanceHtml}`;

                                li.addEventListener('click', () => {
                                    playerNameInput.value = player.name;
                                    suggestionsBox.classList.add('hidden');
                                    currentFocusIndex = -1;
                                });

                                suggestionsBox.appendChild(li);
                            });
                        } else {
                            suggestionsBox.classList.add('hidden');
                        }
                    })
                    .catch(error => console.error('Error fetching players:', error));
            });

            // Handle ArrowDown, ArrowUp, Enter, and Escape key navigation
            playerNameInput.addEventListener('keydown', function(e) {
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
                if (!playerNameInput.contains(e.target) && !suggestionsBox.contains(e.target)) {
                    suggestionsBox.classList.add('hidden');
                    currentFocusIndex = -1;
                }
            });

            // Full screen live board toggle with clean radius swap
            const fullscreenBtn = document.getElementById('fullscreen-btn');
            const liveBoardSection = document.getElementById('live-board-section');

            fullscreenBtn.addEventListener('click', function() {
                liveBoardSection.classList.toggle('fixed');
                liveBoardSection.classList.toggle('inset-0');
                liveBoardSection.classList.toggle('z-[100]');
                liveBoardSection.classList.toggle('w-full');
                liveBoardSection.classList.toggle('h-screen');
                liveBoardSection.classList.toggle('overflow-y-auto');

                liveBoardSection.classList.toggle('rounded-3xl');
                liveBoardSection.classList.toggle('rounded-none');
                liveBoardSection.classList.toggle('mt-6');
                liveBoardSection.classList.toggle('mb-6');
                liveBoardSection.classList.toggle('border');

                if (liveBoardSection.classList.contains('fixed')) {
                    fullscreenBtn.innerHTML = `
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-4 h-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 9V4.5M9 9H4.5M9 9L3.75 3.75M9 15v4.5M9 15H4.5M9 15l-5.25 5.25M15 9h4.5M15 9V4.5M15 9l5.25-5.25M15 15h4.5M15 15v4.5m0-4.5l5.25 5.25" />
                        </svg>
                        Exit Full Screen
                    `;
                    fullscreenBtn.classList.replace('bg-purple-100', 'bg-rose-100');
                    fullscreenBtn.classList.replace('text-purple-700', 'text-rose-700');
                } else {
                    fullscreenBtn.innerHTML = `
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-4 h-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15" />
                        </svg>
                        Full Screen
                    `;
                    fullscreenBtn.classList.replace('bg-rose-100', 'bg-purple-100');
                    fullscreenBtn.classList.replace('text-rose-700', 'text-purple-700');
                }
            });
        });
    </script>
@endsection
