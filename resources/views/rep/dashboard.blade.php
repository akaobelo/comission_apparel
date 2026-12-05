@extends('layouts.app')
@section('title', 'Sales Partner Portal | The Commission Apparel')
@section('content')
<div class="max-w-[1500px] mx-auto px-6 pb-16 pt-28 lg:pt-36" x-data="{
    activeTab: 'clients',
    viewMode: 'batches',
    selectedBatchKey: null,
    storeSearch: '',
    coachSearch: '',
    financialSearch: '',
    init() {
        const urlParams = new URLSearchParams(window.location.search);
        const tabParam = urlParams.get('tab');
        if (tabParam) {
            this.activeTab = tabParam;
            localStorage.setItem('repActiveTab', tabParam);
        } else if (urlParams.has('collection_search') || urlParams.has('collection_page') || urlParams.has('unassigned_search') || urlParams.has('unassigned_page') || urlParams.has('open_collection')) {
            this.activeTab = 'catalog';
            localStorage.setItem('repActiveTab', 'catalog');
        } else {
            const savedTab = localStorage.getItem('repActiveTab');
            if (savedTab) {
                this.activeTab = savedTab;
            }
        }
        this.$watch('activeTab', tab => {
            localStorage.setItem('repActiveTab', tab);
            const url = new URL(window.location);
            url.searchParams.set('tab', tab);
            window.history.replaceState({}, '', url);
            if (tab === 'catalog') {
                setTimeout(() => {
                    if (window.initCollectionsSortable) window.initCollectionsSortable();
                }, 50);
            }
        });
    },
    coachSortCol: 'org',
    coachSortAsc: true,
    storeSortCol: 'name',
    storeSortAsc: true,
    batchSortCol: 'name',
    batchSortAsc: true,
    copied: false,
    copyLink() {
        navigator.clipboard.writeText('{{ $referralUrl }}');
        this.copied = true;
        setTimeout(() => this.copied = false, 2500);
    },
    sortCoachTable(col, forceAsc = null) {
        if (forceAsc !== null) {
            this.coachSortCol = col;
            this.coachSortAsc = forceAsc;
        } else if (this.coachSortCol === col) {
            this.coachSortAsc = !this.coachSortAsc;
        } else {
            this.coachSortCol = col;
            this.coachSortAsc = (col === 'stores' || col === 'orders' || col === 'date') ? false : true;
        }
        const tbody = document.getElementById('rep-coach-table-body');
        if (!tbody) return;
        const rows = Array.from(tbody.querySelectorAll('tr.coach-row'));
        rows.sort((a, b) => {
            let valA = a.dataset[col] ?? '';
            let valB = b.dataset[col] ?? '';
            if (col === 'stores' || col === 'orders' || col === 'date' || col === 'sort') {
                valA = parseFloat(valA) || 0;
                valB = parseFloat(valB) || 0;
                return this.coachSortAsc ? (valA - valB) : (valB - valA);
            } else {
                const cmp = valA.localeCompare(valB, undefined, { numeric: true, sensitivity: 'base' });
                return this.coachSortAsc ? cmp : -cmp;
            }
        });
        rows.forEach(r => tbody.appendChild(r));
    },
    sortStoreTable(col, forceAsc = null) {
        if (forceAsc !== null) {
            this.storeSortCol = col;
            this.storeSortAsc = forceAsc;
        } else if (this.storeSortCol === col) {
            this.storeSortAsc = !this.storeSortAsc;
        } else {
            this.storeSortCol = col;
            this.storeSortAsc = (col === 'orders' || col === 'deadline') ? false : true;
        }
        const tbody = document.getElementById('rep-store-table-body');
        if (!tbody) return;
        const rows = Array.from(tbody.querySelectorAll('tr.store-row'));
        rows.sort((a, b) => {
            let valA = a.dataset[col] ?? '';
            let valB = b.dataset[col] ?? '';
            if (col === 'orders' || col === 'deadline' || col === 'sort') {
                valA = parseFloat(valA) || 0;
                valB = parseFloat(valB) || 0;
                return this.storeSortAsc ? (valA - valB) : (valB - valA);
            } else {
                const cmp = valA.localeCompare(valB, undefined, { numeric: true, sensitivity: 'base' });
                return this.storeSortAsc ? cmp : -cmp;
            }
        });
        rows.forEach(r => tbody.appendChild(r));
    },
    sortBatchTable(col) {
        if (this.batchSortCol === col) {
            this.batchSortAsc = !this.batchSortAsc;
        } else {
            this.batchSortCol = col;
            this.batchSortAsc = (col === 'orders' || col === 'gross' || col === 'margin' || col === 'payout' || col === 'sort') ? false : true;
        }
        const tbody = document.getElementById('rep-batch-table-body');
        if (!tbody) return;
        const rows = Array.from(tbody.querySelectorAll('tr.batch-row'));
        rows.sort((a, b) => {
            let valA = a.dataset[col] ?? '';
            let valB = b.dataset[col] ?? '';
            if (col === 'orders' || col === 'gross' || col === 'margin' || col === 'payout' || col === 'sort') {
                valA = parseFloat(valA) || 0;
                valB = parseFloat(valB) || 0;
                return this.batchSortAsc ? (valA - valB) : (valB - valA);
            } else {
                const cmp = valA.localeCompare(valB, undefined, { numeric: true, sensitivity: 'base' });
                return this.batchSortAsc ? cmp : -cmp;
            }
        });
        rows.forEach(r => tbody.appendChild(r));
    }
}">

    <!-- Flash Messages -->
    @if(session('success'))
        <div class="mb-6 p-4 rounded-xl bg-green-50 border border-green-200 text-green-700 font-bold flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-green-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-green-500 hover:text-green-800 text-sm font-black">&times;</button>
        </div>
    @endif
    @if(session('error'))
        <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 font-bold flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-red-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-red-500 hover:text-red-800 text-sm font-black">&times;</button>
        </div>
    @endif

    <!-- Profile Header Card (Matches Admin Sales Partner Show Exactly) -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 lg:p-7 mb-8">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-6">
            {{-- Left Block: Large Avatar, Info, Badges --}}
            <div class="flex flex-col md:flex-row md:items-center gap-6 flex-1 min-w-0">
                {{-- 1. Enlarge Profile Picture to Maximum Size within Space --}}
                <div class="relative w-28 h-28 sm:w-32 sm:h-32 lg:w-36 lg:h-36 flex-shrink-0 rounded-2xl overflow-hidden border-2 border-slate-200 shadow-md bg-slate-900">
                    @if($user->profile_image_url)
                        <img src="{{ $user->profile_image_url }}" alt="{{ $user->name }}" class="w-full h-full object-cover">
                    @else
                        <div class="w-full h-full flex items-center justify-center font-black text-3xl sm:text-4xl text-white">
                            {{ strtoupper(substr($user->first_name ?: 'S', 0, 1) . substr($user->last_name ?: 'P', 0, 1)) }}
                        </div>
                    @endif
                </div>

                {{-- 2. Partner Name & Contact Details --}}
                <div class="flex-1 min-w-[200px]">
                    <h1 class="text-2xl sm:text-3xl font-black uppercase tracking-tight text-slate-900 leading-tight">
                        {{ $user->name }}
                    </h1>
                    <div class="mt-2.5 space-y-1 text-xs text-slate-500 font-medium">
                        <div class="flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-slate-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            <span class="text-slate-600 font-medium">{{ $user->email }}</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            @if($user->phone)
                                <span class="flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 text-slate-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                    {{ $user->phone }}
                                </span>
                                <span class="text-slate-300">·</span>
                            @endif
                            <span class="text-slate-400">Partner Since {{ $user->created_at?->format('M d, Y') ?? '—' }}</span>
                        </div>
                    </div>
                </div>

                {{-- 3. Middle Column: Stacked Badges --}}
                <div class="flex flex-col gap-2 justify-center items-start lg:min-w-[210px] border-t md:border-t-0 md:border-l border-slate-100 pt-3 md:pt-0 md:pl-6">
                    <span class="inline-flex px-3 py-1 text-[11px] font-bold uppercase tracking-wider rounded-lg border
                        {{ $user->partner_category === 'established_business' ? 'bg-purple-50 text-purple-800 border-purple-200' : ($user->partner_category === 'authorized_business' ? 'bg-blue-50 text-blue-800 border-blue-200' : 'bg-slate-100 text-slate-700 border-slate-200') }}">
                        {{ $user->partner_category ? $user->partner_category_label : 'Authorized Sales Partner' }}
                    </span>
                    <span class="inline-flex px-3 py-1 text-[11px] font-bold uppercase tracking-wider rounded-lg bg-slate-100 text-slate-700 border border-slate-200">
                        Tier: {{ number_format($user->getEffectiveCommissionRate(), 1) }}% Net Split
                    </span>
                    <span class="inline-flex px-3 py-1 text-[11px] font-bold uppercase tracking-wider rounded-lg border {{ $user->status === 'active' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : ($user->status === 'archived' ? 'bg-slate-100 text-slate-700 border-slate-300' : 'bg-red-50 text-red-800 border-red-200') }}">
                        {{ strtoupper($user->status ?: 'ACTIVE') }}
                    </span>
                    <span class="sr-only">Authorized Sales Partner</span>
                </div>
            </div>

            {{-- 4. Right Block: Referral Link Widget & Sign Out --}}
            <div class="flex flex-col sm:flex-row items-stretch gap-3 lg:min-w-[420px] xl:max-w-[460px] w-full xl:w-auto">
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 flex-grow">
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                        Partner Coach Recruitment Link
                    </label>
                    <div class="flex items-center gap-2">
                        <input type="text" readonly value="{{ $referralUrl }}" class="w-full text-xs bg-white border border-slate-200 rounded px-3 py-2 text-slate-700 font-medium select-all focus:outline-none">
                        <button type="button" @click="copyLink()" class="px-3.5 py-2 bg-slate-900 text-white rounded text-xs font-bold uppercase tracking-wider hover:bg-slate-800 transition-all flex items-center gap-1 whitespace-nowrap shadow-sm">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            <span x-text="copied ? 'Copied' : 'Copy'">Copy</span>
                        </button>
                    </div>
                </div>

                <!-- Sign Out Form -->
                <form action="{{ route('logout') }}" method="POST" class="flex-shrink-0 flex items-stretch">
                    @csrf
                    <button type="submit" class="w-full sm:w-auto px-4 py-3 sm:py-0 bg-slate-50 hover:bg-red-50 border border-slate-200 hover:border-red-200 text-slate-600 hover:text-red-600 rounded-xl text-xs font-black uppercase tracking-wider transition-all flex sm:flex-col items-center justify-center gap-1.5 shadow-sm" title="Sign Out of Partner Portal">
                        <svg class="w-4 h-4 text-slate-400 hover:text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        <span>Sign Out</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Date Filter Bar -->
    <div class="mb-6 bg-white border border-slate-200 rounded-xl p-3 sm:p-4 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            <span class="text-xs font-black uppercase tracking-wider text-slate-700">Filter Orders by Date:</span>
            @if(($dateFilter ?? 'all') !== 'all')
                <span class="inline-flex px-2 py-0.5 text-[10px] font-black rounded-full bg-primary/10 text-primary uppercase">
                    Active Filter
                </span>
            @endif
        </div>
        <div class="flex items-center gap-1.5 flex-wrap">
            @php
                $filters = [
                    'all'             => 'All Time',
                    'today'           => 'Today',
                    'this_week'       => 'This Week',
                    'this_month'      => 'This Month',
                    'this_quarter'    => 'This Quarter',
                    'last_six_months' => 'Last 6 Months',
                    'this_year'       => 'This Year',
                ];
                $activeFilter = $dateFilter ?? 'all';
            @endphp
            @foreach($filters as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['date_filter' => $key]) }}"
                   class="px-3 py-1 rounded-lg text-xs font-bold transition-all {{ $activeFilter === $key ? 'bg-slate-900 text-white shadow-sm' : 'bg-slate-50 hover:bg-slate-100 text-slate-600 border border-slate-200' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <!-- Financial Key Metrics Grid -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-8">
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5 font-sans">Qualifying Sales</p>
            <div class="text-2xl font-bold tracking-tight text-slate-900 font-sans">${{ number_format($totalQualifyingSales, 2) }}</div>
            <p class="text-[11px] text-slate-400 mt-1 font-sans">Gross order revenue</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5 font-sans">Tariffs & Fees</p>
            <div class="text-2xl font-bold tracking-tight text-slate-700 font-sans">${{ number_format($totalTariffs + $totalFees, 2) }}</div>
            <p class="text-[11px] text-slate-400 mt-1 font-sans">Deducted fees (Base Mfg: ${{ number_format($totalManufacturingCost, 2) }})</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5 font-sans">Net Margin</p>
            <div class="text-2xl font-bold tracking-tight text-slate-900 font-sans">${{ number_format($totalNetMargin, 2) }}</div>
            <p class="text-[11px] text-slate-400 mt-1 font-sans">Commissionable pool</p>
        </div>
        <div class="bg-white border border-amber-200 bg-amber-50/40 rounded-xl p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-800 mb-1.5 font-sans">Pending Payout</p>
            <div class="text-2xl font-bold tracking-tight text-amber-600 font-sans">${{ number_format($pendingCommission, 2) }}</div>
            <p class="text-[11px] text-amber-600/80 mt-1 font-sans">In active production</p>
        </div>
        <div class="bg-white border border-blue-200 bg-blue-50/40 rounded-xl p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-blue-800 mb-1.5 font-sans">Cleared Payout</p>
            <div class="text-2xl font-bold tracking-tight text-blue-600 font-sans">${{ number_format($clearedCommission, 2) }}</div>
            <p class="text-[11px] text-blue-600/80 mt-1 font-sans">Ready for monthly deposit</p>
        </div>
        <div class="bg-white border border-emerald-200 bg-emerald-50/40 rounded-xl p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-800 mb-1.5 font-sans">Lifetime Paid</p>
            <div class="text-2xl font-bold tracking-tight text-emerald-600 font-sans">${{ number_format($paidCommission, 2) }}</div>
            <p class="text-[11px] text-emerald-600/80 mt-1 font-sans">Disbursed via QuickBooks</p>
        </div>
    </div>

    <!-- Navigation Deck (4-Column Layout matching Super Admin Control Deck) -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-4 sm:p-5 shadow-xs mb-8">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 items-stretch">
            {{-- Column 1: PROFILE & SETTINGS --}}
            <div class="bg-slate-50/70 border border-slate-200/80 rounded-xl p-3 flex flex-col justify-between">
                <div>
                    <div class="flex items-center gap-2 mb-2.5 pb-2 border-b border-slate-200/70">
                        <span class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center flex-shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </span>
                        <span class="text-[11px] font-black uppercase tracking-wider text-slate-800">Profile & Settings</span>
                    </div>
                    <div class="space-y-1.5">
                        {{-- Partner Agreement & Account --}}
                        <button type="button" @click="activeTab = 'profile'" class="w-full group flex items-center justify-between px-3 py-2 rounded-lg text-xs transition-all text-left" :class="activeTab === 'profile' ? 'bg-slate-900 text-white font-black shadow-sm ring-1 ring-slate-900' : 'bg-white hover:bg-slate-100 text-slate-700 hover:text-slate-900 font-bold border border-slate-200/80 shadow-2xs'">
                            <div class="flex items-center gap-2 min-w-0">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" :class="activeTab === 'profile' ? 'text-emerald-400' : 'text-slate-400 group-hover:text-slate-600'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span class="truncate">Partner Agreement & Account</span>
                            </div>
                            <span class="w-1.5 h-1.5 rounded-full" :class="activeTab === 'profile' ? 'bg-emerald-400' : 'bg-transparent'"></span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Column 2: CLIENT DATA BASE --}}
            <div class="bg-slate-50/70 border border-slate-200/80 rounded-xl p-3 flex flex-col justify-between">
                <div>
                    <div class="flex items-center gap-2 mb-2.5 pb-2 border-b border-slate-200/70">
                        <span class="w-6 h-6 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center flex-shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        </span>
                        <span class="text-[11px] font-black uppercase tracking-wider text-slate-800">Client Data Base</span>
                    </div>
                    <div class="space-y-1.5">
                        {{-- Assigned Coaches --}}
                        <button type="button" @click="activeTab = 'clients'" class="w-full group flex items-center justify-between px-3 py-2 rounded-lg text-xs transition-all text-left" :class="activeTab === 'clients' ? 'bg-slate-900 text-white font-black shadow-sm ring-1 ring-slate-900' : 'bg-white hover:bg-slate-100 text-slate-700 hover:text-slate-900 font-bold border border-slate-200/80 shadow-2xs'">
                            <div class="flex items-center gap-2 min-w-0">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" :class="activeTab === 'clients' ? 'text-blue-400' : 'text-slate-400 group-hover:text-slate-600'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                <span class="truncate">Assigned Coaches</span>
                            </div>
                            <span class="px-1.5 py-0.5 text-[10px] font-black rounded-full" :class="activeTab === 'clients' ? 'bg-blue-500 text-white' : 'bg-slate-200/80 text-slate-700'">
                                {{ $clients->count() }}
                            </span>
                        </button>
                        {{-- Assigned Quote Leads & Inquiries --}}
                        <button type="button" @click="activeTab = 'inquiries'" class="w-full group flex items-center justify-between px-3 py-2 rounded-lg text-xs transition-all text-left" :class="activeTab === 'inquiries' ? 'bg-slate-900 text-white font-black shadow-sm ring-1 ring-slate-900' : 'bg-white hover:bg-slate-100 text-slate-700 hover:text-slate-900 font-bold border border-slate-200/80 shadow-2xs'">
                            <div class="flex items-center gap-2 min-w-0">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" :class="activeTab === 'inquiries' ? 'text-blue-400' : 'text-slate-400 group-hover:text-slate-600'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                                <span class="truncate">Assigned Leads & Quotes</span>
                            </div>
                            <span class="px-1.5 py-0.5 text-[10px] font-black rounded-full" :class="activeTab === 'inquiries' ? 'bg-blue-500 text-white' : 'bg-slate-200/80 text-slate-700'">
                                {{ $assignedInquiries->count() }}
                            </span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Column 3: STOREFRONTS & DESIGN CATALOG --}}
            <div class="bg-slate-50/70 border border-slate-200/80 rounded-xl p-3 flex flex-col justify-between">
                <div>
                    <div class="flex items-center gap-2 mb-2.5 pb-2 border-b border-slate-200/70">
                        <span class="w-6 h-6 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center flex-shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                        </span>
                        <span class="text-[11px] font-black uppercase tracking-wider text-slate-800">Stores & Designs</span>
                    </div>
                    <div class="space-y-1.5">
                        {{-- Team Stores & Pipeline --}}
                        <button type="button" @click="activeTab = 'stores'" class="w-full group flex items-center justify-between px-3 py-2 rounded-lg text-xs transition-all text-left" :class="activeTab === 'stores' ? 'bg-slate-900 text-white font-black shadow-sm ring-1 ring-slate-900' : 'bg-white hover:bg-slate-100 text-slate-700 hover:text-slate-900 font-bold border border-slate-200/80 shadow-2xs'">
                            <div class="flex items-center gap-2 min-w-0">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" :class="activeTab === 'stores' ? 'text-purple-400' : 'text-slate-400 group-hover:text-slate-600'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                <span class="truncate">Team Stores & Pipeline</span>
                            </div>
                            <span class="px-1.5 py-0.5 text-[10px] font-black rounded-full" :class="activeTab === 'stores' ? 'bg-purple-500 text-white' : 'bg-slate-200/80 text-slate-700'">
                                {{ $stores->count() }}
                            </span>
                        </button>
                        {{-- Design Catalog & Collections --}}
                        <button type="button" @click="activeTab = 'catalog'" class="w-full group flex items-center justify-between px-3 py-2 rounded-lg text-xs transition-all text-left" :class="activeTab === 'catalog' ? 'bg-slate-900 text-white font-black shadow-sm ring-1 ring-slate-900' : 'bg-white hover:bg-slate-100 text-slate-700 hover:text-slate-900 font-bold border border-slate-200/80 shadow-2xs'">
                            <div class="flex items-center gap-2 min-w-0">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" :class="activeTab === 'catalog' ? 'text-purple-400' : 'text-slate-400 group-hover:text-slate-600'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/></svg>
                                <span class="truncate">Design Collections</span>
                            </div>
                            <span class="px-1.5 py-0.5 text-[10px] font-black rounded-full" :class="activeTab === 'catalog' ? 'bg-purple-500 text-white' : 'bg-slate-200/80 text-slate-700'">
                                {{ $designCollections->total() }}
                            </span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Column 4: FINANCIALS --}}
            <div class="bg-slate-50/70 border border-slate-200/80 rounded-xl p-3 flex flex-col justify-between">
                <div>
                    <div class="flex items-center gap-2 mb-2.5 pb-2 border-b border-slate-200/70">
                        <span class="w-6 h-6 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center flex-shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <span class="text-[11px] font-black uppercase tracking-wider text-slate-800">Financials</span>
                    </div>
                    <div class="space-y-1.5">
                        {{-- Batch Orders --}}
                        <button type="button" @click="activeTab = 'ledger'; viewMode = 'batches'; selectedBatchKey = null;" class="w-full group flex items-center justify-between px-3 py-2 rounded-lg text-xs transition-all text-left" :class="(activeTab === 'ledger' && viewMode === 'batches') ? 'bg-slate-900 text-white font-black shadow-sm ring-1 ring-slate-900' : 'bg-white hover:bg-slate-100 text-slate-700 hover:text-slate-900 font-bold border border-slate-200/80 shadow-2xs'">
                            <div class="flex items-center gap-2 min-w-0">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" :class="(activeTab === 'ledger' && viewMode === 'batches') ? 'text-amber-400' : 'text-slate-400 group-hover:text-slate-600'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                <span class="truncate">Batch Orders</span>
                            </div>
                            <span class="px-1.5 py-0.5 text-[10px] font-black rounded-full" :class="(activeTab === 'ledger' && viewMode === 'batches') ? 'bg-amber-500 text-white' : 'bg-slate-200/80 text-slate-700'">
                                {{ $orderBatches->count() }}
                            </span>
                        </button>

                        {{-- Itemized Orders Ledger --}}
                        <button type="button" @click="activeTab = 'ledger'; viewMode = 'all_orders'; selectedBatchKey = null;" class="w-full group flex items-center justify-between px-3 py-2 rounded-lg text-xs transition-all text-left" :class="(activeTab === 'ledger' && viewMode === 'all_orders') ? 'bg-slate-900 text-white font-black shadow-sm ring-1 ring-slate-900' : 'bg-white hover:bg-slate-100 text-slate-700 hover:text-slate-900 font-bold border border-slate-200/80 shadow-2xs'">
                            <div class="flex items-center gap-2 min-w-0">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" :class="(activeTab === 'ledger' && viewMode === 'all_orders') ? 'text-amber-400' : 'text-slate-400 group-hover:text-slate-600'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span class="truncate">Itemized Orders Ledger</span>
                            </div>
                            <span class="px-1.5 py-0.5 text-[10px] font-black rounded-full" :class="(activeTab === 'ledger' && viewMode === 'all_orders') ? 'bg-amber-500 text-white' : 'bg-slate-200/80 text-slate-700'">
                                {{ $orders->count() }}
                            </span>
                        </button>

                        {{-- Archived Orders --}}
                        <button type="button" @click="activeTab = 'ledger'; viewMode = 'archived'; selectedBatchKey = null;" class="w-full group flex items-center justify-between px-3 py-2 rounded-lg text-xs transition-all text-left" :class="(activeTab === 'ledger' && viewMode === 'archived') ? 'bg-slate-900 text-white font-black shadow-sm ring-1 ring-slate-900' : 'bg-white hover:bg-slate-100 text-slate-700 hover:text-slate-900 font-bold border border-slate-200/80 shadow-2xs'">
                            <div class="flex items-center gap-2 min-w-0">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" :class="(activeTab === 'ledger' && viewMode === 'archived') ? 'text-amber-400' : 'text-slate-400 group-hover:text-slate-600'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                                <span class="truncate">Archived Orders</span>
                            </div>
                            <span class="px-1.5 py-0.5 text-[10px] font-black rounded-full" :class="(activeTab === 'ledger' && viewMode === 'archived') ? 'bg-amber-500 text-white' : 'bg-slate-200/80 text-slate-700'">
                                {{ $archivedOrders->count() }}
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 0: PROFILE & PARTNER AGREEMENT -->
    <div x-show="activeTab === 'profile'" class="max-w-4xl space-y-6" style="display: none;">
        <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
            <div class="p-6 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-black uppercase tracking-tight text-slate-900">Partner Agreement & Account Details</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Your official partner tier, net margin commission split, and account credentials.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black tracking-wider uppercase bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    Active Partner
                </span>
            </div>
            <div class="p-6 space-y-6">
                {{-- Account Overview Grid --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-5">
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                        <span class="text-[11px] font-black uppercase tracking-wider text-slate-400 block mb-1">Full Legal Name</span>
                        <span class="text-sm font-bold text-slate-900">{{ $user->name }}</span>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                        <span class="text-[11px] font-black uppercase tracking-wider text-slate-400 block mb-1">Email / Portal Username</span>
                        <span class="text-sm font-bold text-slate-900">{{ $user->email }}</span>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                        <span class="text-[11px] font-black uppercase tracking-wider text-slate-400 block mb-1">Direct Phone</span>
                        <span class="text-sm font-bold text-slate-900">{{ $user->phone ?: 'Not provided' }}</span>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                        <span class="text-[11px] font-black uppercase tracking-wider text-slate-400 block mb-1">Partner Tier Split</span>
                        <span class="text-sm font-black text-primary">{{ number_format($user->getEffectiveCommissionRate(), 1) }}% Net Margin</span>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                        <span class="text-[11px] font-black uppercase tracking-wider text-slate-400 block mb-1">Partner Classification</span>
                        <span class="text-sm font-bold text-slate-900">{{ $user->partner_category_label ?? 'Authorized Partner' }}</span>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                        <span class="text-[11px] font-black uppercase tracking-wider text-slate-400 block mb-1">Partner Since</span>
                        <span class="text-sm font-bold text-slate-900">{{ $user->created_at->format('M d, Y') }}</span>
                    </div>
                </div>

                {{-- Recruitment Link Box --}}
                <div class="p-5 rounded-xl bg-primary/5 border border-primary/20">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <h4 class="text-xs font-black uppercase tracking-wider text-primary mb-1">Your Personal Coach Recruitment Link</h4>
                            <p class="text-xs text-slate-600">Share this link with coaches. Any organization onboarded via this link is automatically bound to your account.</p>
                        </div>
                        <button type="button" @click="copyLink()" class="px-4 py-2 bg-slate-900 text-white rounded-lg text-xs font-bold uppercase tracking-wider hover:bg-slate-800 transition-all flex items-center gap-1.5 whitespace-nowrap shadow-sm">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            <span x-text="copied ? 'Copied to Clipboard!' : 'Copy Recruitment Link'"></span>
                        </button>
                    </div>
                    <div class="mt-3">
                        <input type="text" readonly value="{{ $referralUrl }}" class="w-full text-xs font-mono bg-white border border-slate-300 rounded px-3 py-2 text-slate-800 select-all font-semibold">
                    </div>
                </div>

                {{-- Terms & Payout Information --}}
                <div class="p-5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600 space-y-2">
                    <h4 class="font-black uppercase tracking-wider text-slate-800 text-[11px]">Payout & Commission Policy</h4>
                    <p>Commissions are calculated as a net margin split on qualifying delivered gear from team apparel stores and direct bulk coach orders. Payouts are finalized upon order completion and disbursed via direct deposit / QuickBooks.</p>
                    <p class="text-[11px] text-slate-500">Need to update bank details, tax forms, or credentials? Please contact your Commission Apparel administrator.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB: ASSIGNED INQUIRIES & LEADS (AGENT LEAD HUB) -->
    @php
        $leadStatuses = \App\Models\QuoteRequest::LEAD_STATUSES;
        $leadTypes = \App\Models\QuoteRequest::LEAD_TYPES;
        $leadsPayload = $assignedInquiries->map(function ($lead) {
            $effStatus = $lead->effectiveLeadStatus();
            $leadMeta = $lead->campaignBadgeMeta();
            $entryDate = $lead->lead_entry_date ?: $lead->created_at;
            return [
                'id'                   => $lead->id,
                'organization_name'    => $lead->organization_name ?: trim("{$lead->first_name} {$lead->last_name}"),
                'contact_name'         => trim("{$lead->first_name} {$lead->last_name}"),
                'position_title'       => $lead->position_title ?? '',
                'organization_type'    => $lead->organization_type ?? '',
                'email'                => $lead->email ?? '',
                'phone'                => $lead->phone ?? '',
                'apparel_category'     => $lead->apparel_category ?? '',
                'estimated_quantity'   => (string) ($lead->raw_quantity ?: $lead->estimated_quantity ?: '—'),
                'package_type'         => str_replace('_', ' ', (string) ($lead->package_type ?: '—')),
                'target_delivery_date' => $lead->target_delivery_date?->format('M d, Y') ?? 'Not provided',
                'design_vision'        => $lead->design_vision ?? '',
                'lead_source'          => $lead->lead_source ?? '',
                'lead_status'          => $effStatus,
                'status_order'         => \App\Models\QuoteRequest::leadStatusOrder($effStatus),
                'badge_classes'        => \App\Models\QuoteRequest::leadStatusBadgeClasses($effStatus),
                'campaign_show_badge'  => $leadMeta['show_badge'],
                'campaign_label'       => $leadMeta['label'],
                'campaign_classes'     => $leadMeta['badge_classes'],
                'entry_date_display'   => $entryDate ? $entryDate->format('M d, Y') : '',
                'entry_date_ts'        => $entryDate ? $entryDate->timestamp : 0,
                'created_diff'         => $lead->created_at ? $lead->created_at->diffForHumans() : '',
                'show_url'             => route('rep.inquiries.show', $lead),
                'status_url'           => route('rep.inquiries.lead-status', $lead),
                'comment_url'          => route('rep.inquiries.comments.store', $lead),
                'delete_url'           => route('rep.inquiries.delete', $lead),
                'deleting'             => false,
                'comments_open'        => false,
                'new_comment'          => '',
                'posting_comment'      => false,
                'saving_status'        => false,
                'status_saved_msg'     => '',
                'comments'             => $lead->comments->map(fn ($c) => [
                    'id'         => $c->id,
                    'body'       => $c->body,
                    'author'     => $c->user ? (trim("{$c->user->first_name} {$c->user->last_name}") ?: $c->user->email) : 'Agent',
                    'created_at' => $c->created_at->format('M d, Y g:i A'),
                    'diff'       => $c->created_at->diffForHumans(),
                ])->values()->all(),
            ];
        })->values()->all();
    @endphp
    <div x-show="activeTab === 'inquiries'" class="space-y-6" style="display: none;"
         x-data="{
            leads: @js($leadsPayload),
            statuses: @js($leadStatuses),
            statusFilter: 'all',
            sortMode: 'status_asc',
            searchQuery: '',
            addLeadModalOpen: {{ $errors->any() && old('_lead_modal') ? 'true' : 'false' }},
            statusCount(st) {
                if (st === 'all') return this.leads.length;
                return this.leads.filter(l => l.lead_status === st).length;
            },
            get filteredLeads() {
                const q = this.searchQuery.trim().toLowerCase();
                let list = this.leads.filter(l => {
                    if (this.statusFilter !== 'all' && l.lead_status !== this.statusFilter) return false;
                    if (!q) return true;
                    const haystack = [
                        l.organization_name,
                        l.contact_name,
                        l.email,
                        l.phone,
                        l.apparel_category,
                        l.lead_source,
                        l.lead_status,
                        l.design_vision,
                        ...l.comments.map(c => c.body)
                    ].join(' ').toLowerCase();
                    return haystack.includes(q);
                });
                list = [...list];
                if (this.sortMode === 'status_asc') {
                    list.sort((a, b) => (a.status_order - b.status_order) || (b.entry_date_ts - a.entry_date_ts));
                } else if (this.sortMode === 'status_desc') {
                    list.sort((a, b) => (b.status_order - a.status_order) || (b.entry_date_ts - a.entry_date_ts));
                } else if (this.sortMode === 'newest') {
                    list.sort((a, b) => b.entry_date_ts - a.entry_date_ts);
                } else if (this.sortMode === 'oldest') {
                    list.sort((a, b) => a.entry_date_ts - b.entry_date_ts);
                }
                return list;
            },
            async updateLeadStatus(lead, newStatus) {
                lead.saving_status = true;
                lead.status_saved_msg = '';
                try {
                    const res = await fetch(lead.status_url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ lead_status: newStatus })
                    });
                    const data = await res.json();
                    if (res.ok && data.success) {
                        lead.lead_status = data.lead_status;
                        lead.status_order = data.status_order;
                        lead.badge_classes = data.badge_classes;
                        lead.status_saved_msg = '✓ Saved';
                        setTimeout(() => { lead.status_saved_msg = ''; }, 2500);
                    }
                } catch (e) {
                    console.error(e);
                } finally {
                    lead.saving_status = false;
                }
            },
            async postComment(lead) {
                const body = (lead.new_comment || '').trim();
                if (!body || lead.posting_comment) return;
                lead.posting_comment = true;
                try {
                    const res = await fetch(lead.comment_url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ body })
                    });
                    const data = await res.json();
                    if (res.ok && data.success && data.comment) {
                        lead.comments.unshift(data.comment);
                        lead.new_comment = '';
                        lead.comments_open = true;
                    }
                } catch (e) {
                    console.error(e);
                } finally {
                    lead.posting_comment = false;
                }
            },
            async deleteLead(lead) {
                if (lead.deleting) return;
                if (!confirm('Permanently delete the lead \u0022' + lead.organization_name + '\u0022 and all of its notes? This cannot be undone.')) return;
                lead.deleting = true;
                try {
                    const res = await fetch(lead.delete_url, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        }
                    });
                    const data = await res.json().catch(() => ({}));
                    if (res.ok && data.success) {
                        this.leads = this.leads.filter(l => l.id !== lead.id);
                    } else {
                        alert('Unable to delete this lead. Please try again.');
                        lead.deleting = false;
                    }
                } catch (e) {
                    console.error(e);
                    alert('Unable to delete this lead. Please try again.');
                    lead.deleting = false;
                }
            },
            exportLeads() {
                const base = '{{ route('rep.inquiries.export') }}';
                const isFiltered = this.statusFilter !== 'all' || this.searchQuery.trim() !== '';
                if (isFiltered) {
                    if (this.filteredLeads.length === 0) { alert('No leads match your current filter to export.'); return; }
                    window.location.href = base + '?ids=' + this.filteredLeads.map(l => l.id).join(',');
                } else {
                    window.location.href = base;
                }
            }
         }">
        <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
            {{-- Header --}}
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 flex items-center gap-2">
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                        Assigned Leads &amp; Quote Inquiries (<span x-text="leads.length">{{ $assignedInquiries->count() }}</span>)
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Manage website inquiries and manually added campaign or referral leads from first contact through order placement.</p>
                </div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <button type="button" id="export-leads-btn" @click="exportLeads()" :disabled="leads.length === 0"
                            :title="(statusFilter !== 'all' || searchQuery.trim() !== '') ? 'Exports only the leads matching your current filter/search' : 'Exports all your leads'"
                            class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-black uppercase tracking-wider rounded-lg shadow-sm transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span x-text="(statusFilter !== 'all' || searchQuery.trim() !== '') ? 'Export Filtered (' + filteredLeads.length + ')' : 'Export to Excel'">Export to Excel</span>
                    </button>
                    <button type="button" @click="addLeadModalOpen = true" class="inline-flex items-center gap-2 px-4 py-2 bg-secondary hover:bg-[#a11825] text-white text-xs font-black uppercase tracking-wider rounded-lg shadow-sm transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                        Add A New Lead
                    </button>
                </div>
            </div>

            {{-- Filter Pills + Sort & Search Toolbar --}}
            <div class="px-6 py-3.5 border-b border-slate-200 bg-white space-y-3">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="relative flex-1 max-w-md">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input type="text" x-model="searchQuery" placeholder="Search leads by name, team, sport, source, or notes..." class="w-full bg-slate-50 border border-slate-300 rounded-lg pl-9 pr-3 py-2 text-xs text-slate-900 focus:bg-white focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                    </div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <label class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Sort By:</label>
                        <select x-model="sortMode" class="bg-white border border-slate-300 rounded-lg px-3 py-2 text-xs font-bold text-slate-800 focus:border-primary focus:ring-1 focus:ring-primary outline-none cursor-pointer">
                            <option value="status_asc">Lead Status (New Inquiry → Referral Obtained)</option>
                            <option value="status_desc">Lead Status (Referral Obtained → New Inquiry)</option>
                            <option value="newest">Lead Entry Date (Newest First)</option>
                            <option value="oldest">Lead Entry Date (Oldest First)</option>
                        </select>
                    </div>
                </div>

                {{-- Status Filter Pills --}}
                <div class="flex items-center gap-1.5 flex-wrap pt-1">
                    <button type="button" @click="statusFilter = 'all'"
                            class="px-2.5 py-1 rounded-full text-[11px] font-bold border transition-colors cursor-pointer"
                            :class="statusFilter === 'all' ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'">
                        All (<span x-text="statusCount('all')"></span>)
                    </button>
                    <template x-for="st in statuses" :key="st">
                        <button type="button" @click="statusFilter = st"
                                class="px-2.5 py-1 rounded-full text-[11px] font-bold border transition-colors cursor-pointer"
                                :class="statusFilter === st ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'">
                            <span x-text="st"></span> (<span x-text="statusCount(st)"></span>)
                        </button>
                    </template>
                </div>
            </div>

            {{-- Leads List --}}
            <template x-if="filteredLeads.length === 0">
                <div class="p-12 text-center text-slate-400 text-sm">
                    <p x-show="leads.length === 0">No quote inquiries or leads currently assigned to you. Click <strong>Add A New Lead</strong> above to enter a campaign or referral lead.</p>
                    <p x-show="leads.length > 0">No leads match your current status filter or search query.</p>
                </div>
            </template>

            <div class="divide-y divide-slate-200" x-show="filteredLeads.length > 0">
                <template x-for="lead in filteredLeads" :key="lead.id">
                    <div class="p-6 hover:bg-slate-50/50 transition-colors">
                        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-5">
                            {{-- Left: Lead Details --}}
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <a :href="lead.show_url" class="font-black text-slate-900 text-base hover:text-primary transition-colors" x-text="lead.organization_name"></a>
                                    <span x-show="lead.apparel_category" class="px-2.5 py-0.5 bg-slate-100 text-slate-700 text-xs font-semibold rounded-md border border-slate-200" x-text="lead.apparel_category"></span>
                                    <span x-show="lead.lead_source" class="px-2 py-0.5 bg-indigo-50 text-indigo-700 text-[10px] font-black uppercase rounded-md border border-indigo-200" x-text="lead.lead_source"></span>
                                    <span x-show="lead.campaign_show_badge" class="px-2 py-0.5 text-[10px] font-black uppercase rounded-md border" :class="lead.campaign_classes" x-text="lead.campaign_label"></span>
                                    <span class="px-2 py-0.5 text-[10px] font-black uppercase rounded-md border" :class="lead.badge_classes" x-text="lead.lead_status"></span>
                                </div>

                                <div class="text-xs text-slate-600 mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1">
                                    <div>
                                        <span class="font-bold text-slate-800" x-text="lead.contact_name"></span>
                                        <template x-if="lead.position_title"><span> · <span x-text="lead.position_title"></span></span></template>
                                        <template x-if="lead.organization_type"><span class="text-slate-500"> (<span x-text="lead.organization_type"></span>)</span></template>
                                    </div>
                                    <a x-show="lead.email" :href="'mailto:' + lead.email" class="text-blue-600 hover:underline">✉ <span x-text="lead.email"></span></a>
                                    <a x-show="lead.phone" :href="'tel:' + lead.phone" class="text-slate-700 hover:text-black">📞 <span x-text="lead.phone"></span></a>
                                </div>

                                <div class="mt-3.5 grid grid-cols-2 sm:grid-cols-4 gap-3 max-w-3xl">
                                    <div class="bg-slate-50 rounded-lg p-2.5 border border-slate-200">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Lead Entry Date</div>
                                        <div class="text-xs font-black text-slate-900 mt-0.5" x-text="lead.entry_date_display || '—'"></div>
                                    </div>
                                    <div class="bg-slate-50 rounded-lg p-2.5 border border-slate-200">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Estimated Qty</div>
                                        <div class="text-xs font-black text-slate-900 mt-0.5" x-text="lead.estimated_quantity"></div>
                                    </div>
                                    <div class="bg-slate-50 rounded-lg p-2.5 border border-slate-200">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Package</div>
                                        <div class="text-xs font-black text-primary uppercase truncate mt-0.5" x-text="lead.package_type"></div>
                                    </div>
                                    <div class="bg-slate-50 rounded-lg p-2.5 border border-slate-200">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Target Date</div>
                                        <div class="text-xs font-black text-slate-900 mt-0.5" x-text="lead.target_delivery_date"></div>
                                    </div>
                                </div>

                                <template x-if="lead.design_vision">
                                    <div class="mt-3.5 p-3.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-700 leading-relaxed max-w-3xl">
                                        <span class="font-bold uppercase tracking-wider text-[10px] text-slate-500 block mb-1">Design Vision &amp; Notes:</span>
                                        <span x-text="lead.design_vision"></span>
                                    </div>
                                </template>
                            </div>

                            {{-- Right: Lead Status Dropdown + Expand Lead Button --}}
                            <div class="flex flex-col items-stretch lg:items-end gap-2.5 flex-shrink-0 lg:w-64">
                                <span class="text-[11px] text-slate-400 font-medium lg:text-right">
                                    <span x-text="lead.entry_date_display"></span>
                                    <template x-if="lead.created_diff"><span> (<span x-text="lead.created_diff"></span>)</span></template>
                                </span>

                                <div class="w-full bg-white border border-slate-200 rounded-lg p-2.5 shadow-2xs">
                                    <div class="flex items-center justify-between mb-1">
                                        <label class="text-[10px] font-black uppercase tracking-wider text-slate-500">Lead Status</label>
                                        <span x-show="lead.saving_status" class="text-[10px] font-bold text-amber-600">Saving...</span>
                                        <span x-show="lead.status_saved_msg" class="text-[10px] font-bold text-emerald-600" x-text="lead.status_saved_msg"></span>
                                    </div>
                                    <select :value="lead.lead_status"
                                            @change="updateLeadStatus(lead, $event.target.value)"
                                            :disabled="lead.saving_status"
                                            class="w-full text-xs font-bold text-slate-800 bg-slate-50 border border-slate-300 rounded-md px-2.5 py-1.5 focus:bg-white focus:border-primary focus:ring-1 focus:ring-primary outline-none cursor-pointer">
                                        <template x-for="st in statuses" :key="st">
                                            <option :value="st" :selected="lead.lead_status === st" x-text="st"></option>
                                        </template>
                                    </select>
                                </div>

                                <a :href="lead.show_url" class="w-full inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-black uppercase tracking-wider rounded-lg transition-colors shadow-sm">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    Expand Lead
                                </a>

                                <button type="button" @click="deleteLead(lead)" :disabled="lead.deleting" :id="'delete-lead-' + lead.id"
                                        class="w-full inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-white hover:bg-red-50 disabled:opacity-50 text-red-600 border border-red-200 hover:border-red-300 text-xs font-black uppercase tracking-wider rounded-lg transition-colors cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    <span x-text="lead.deleting ? 'Deleting...' : 'Delete Lead'"></span>
                                </button>
                            </div>
                        </div>

                        {{-- Inline Comments / Follow-up Notes Section --}}
                        <div class="mt-4 pt-3.5 border-t border-slate-100">
                            <div class="flex items-center justify-between gap-2">
                                <button type="button" @click="lead.comments_open = !lead.comments_open" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700 hover:text-primary transition-colors cursor-pointer">
                                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                                    <span>Comments &amp; Follow-up Notes (<span x-text="lead.comments.length"></span>)</span>
                                    <svg class="w-3.5 h-3.5 text-slate-400 transition-transform" :class="lead.comments_open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <template x-if="!lead.comments_open && lead.comments.length > 0">
                                    <span class="text-[11px] text-slate-400 truncate max-w-md">
                                        Latest: <span class="text-slate-600 font-medium" x-text="lead.comments[0].body"></span>
                                    </span>
                                </template>
                            </div>

                            <div x-show="lead.comments_open" x-cloak class="mt-3 space-y-3">
                                <form @submit.prevent="postComment(lead)" class="flex flex-col sm:flex-row gap-2">
                                    <input type="text" x-model="lead.new_comment" placeholder="Add a follow-up note (e.g. Left voicemail, sent mockup, follow up Friday)..." class="flex-1 bg-white border border-slate-300 rounded-lg px-3 py-2 text-xs text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                                    <button type="submit" :disabled="lead.posting_comment || !lead.new_comment.trim()" class="px-4 py-2 bg-primary hover:bg-primary/90 disabled:opacity-50 text-white text-xs font-bold uppercase tracking-wider rounded-lg transition-colors cursor-pointer whitespace-nowrap">
                                        <span x-text="lead.posting_comment ? 'Saving...' : 'Add Note'"></span>
                                    </button>
                                </form>

                                <template x-if="lead.comments.length === 0">
                                    <p class="text-xs text-slate-400 italic">No notes yet. Add a comment above to track where you left off.</p>
                                </template>

                                <div class="space-y-2 max-h-56 overflow-y-auto pr-1" x-show="lead.comments.length > 0">
                                    <template x-for="comment in lead.comments" :key="comment.id">
                                        <div class="bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5 text-xs">
                                            <div class="flex items-center justify-between gap-2 mb-1">
                                                <span class="font-bold text-slate-800" x-text="comment.author"></span>
                                                <span class="text-[10px] text-slate-400 font-medium" x-text="comment.created_at + ' (' + comment.diff + ')'"></span>
                                            </div>
                                            <p class="text-slate-700 whitespace-pre-line" x-text="comment.body"></p>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- ADD A NEW LEAD MODAL --}}
        <div x-show="addLeadModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" @keydown.escape.window="addLeadModalOpen = false">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-2xl max-h-[90vh] overflow-y-auto" @click.away="addLeadModalOpen = false">
                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between sticky top-0 z-10">
                    <div>
                        <h3 class="text-base font-black uppercase tracking-tight text-slate-900">Add A New Lead</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Manually log a lead from Social Media, SEO, or a Referral. Status automatically starts as <strong>New Inquiry</strong>.</p>
                    </div>
                    <button type="button" @click="addLeadModalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition-colors cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form action="{{ route('rep.inquiries.store') }}" method="POST" class="p-6 space-y-4">
                    @csrf
                    <input type="hidden" name="_lead_modal" value="1">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Name <span class="text-red-500">*</span></label>
                            <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Coach Marcus Hill" class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Team / Organization <span class="text-slate-400 font-normal">(Optional)</span></label>
                            <input type="text" name="organization_name" value="{{ old('organization_name') }}" placeholder="e.g. Metro Track Club" class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Sport / Category <span class="text-red-500">*</span></label>
                            <input type="text" name="apparel_category" list="rep-lead-sports-list" value="{{ old('apparel_category') }}" required placeholder="e.g. Track & Field" class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                            <datalist id="rep-lead-sports-list">
                                @foreach($availableSports as $sportOption)
                                    <option value="{{ $sportOption }}">
                                @endforeach
                                <option value="Track & Field">
                                <option value="Basketball">
                                <option value="Football">
                                <option value="Baseball">
                                <option value="Softball">
                                <option value="Soccer">
                                <option value="Volleyball">
                                <option value="Cheerleading">
                            </datalist>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Lead Entry Date</label>
                            <input type="date" name="lead_entry_date" value="{{ old('lead_entry_date', now()->format('Y-m-d')) }}" class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Lead Type <span class="text-red-500">*</span></label>
                            <select name="lead_source" required class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                                @foreach($leadTypes as $lt)
                                    <option value="{{ $lt }}" {{ old('lead_source') === $lt ? 'selected' : '' }}>{{ $lt }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Email <span class="text-slate-400 font-normal">(Optional)</span></label>
                            <input type="email" name="email" value="{{ old('email') }}" placeholder="coach@team.com" class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Phone <span class="text-slate-400 font-normal">(Optional)</span></label>
                            <input type="text" name="phone" value="{{ old('phone') }}" placeholder="(555) 123-4567" class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Estimated QTY</label>
                            <input type="text" name="estimated_quantity" value="{{ old('estimated_quantity') }}" placeholder="e.g. 25 or 20-30" class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Package Type</label>
                            <select name="package_type" class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                                <option value="full_program_bundle" {{ old('package_type') === 'full_program_bundle' ? 'selected' : '' }}>Full Program Bundle</option>
                                <option value="package_a" {{ old('package_type') === 'package_a' ? 'selected' : '' }}>Package A</option>
                                <option value="package_b" {{ old('package_type') === 'package_b' ? 'selected' : '' }}>Package B</option>
                                <option value="package_c" {{ old('package_type') === 'package_c' ? 'selected' : '' }}>Package C</option>
                                <option value="free_3d_mockup" {{ old('package_type') === 'free_3d_mockup' ? 'selected' : '' }}>Free 3D Mockup</option>
                                <option value="individual" {{ old('package_type') === 'individual' ? 'selected' : '' }}>Individual / Custom</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Target Date</label>
                            <input type="date" name="target_delivery_date" value="{{ old('target_delivery_date') }}" class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Design Vision &amp; Notes</label>
                        <textarea name="design_vision" rows="3" placeholder="Colors, uniform pieces, mascot details, referral context..." class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">{{ old('design_vision') }}</textarea>
                    </div>

                    <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-3">
                        <button type="button" @click="addLeadModalOpen = false" class="px-4 py-2 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-bold uppercase tracking-wider rounded-lg transition-colors cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="px-5 py-2 bg-secondary hover:bg-[#a11825] text-white text-xs font-black uppercase tracking-wider rounded-lg shadow-sm transition-colors cursor-pointer">
                            Save New Lead
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- TAB 1: CLIENTS LIST -->
    <div x-show="activeTab === 'clients'" class="space-y-6">
        <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h3 class="text-sm font-black uppercase tracking-wider text-slate-900">Assigned Clients & Organizations ({{ $clients->count() }})</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Click column titles to sort. Use search to filter by name, school, email, or sport.</p>
                </div>
                <div class="flex items-center gap-3 flex-wrap sm:flex-nowrap">
                    {{-- Quick Sort Dropdown --}}
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs font-bold text-slate-400 whitespace-nowrap">Sort:</span>
                        <select 
                            :value="coachSortCol + ':' + (coachSortAsc ? 'asc' : 'desc')"
                            @change="const parts = $event.target.value.split(':'); sortCoachTable(parts[0], parts[1] === 'asc')"
                            class="bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 text-xs text-slate-700 font-bold focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900 shadow-2xs cursor-pointer"
                        >
                            <option value="sort:asc">Sort # (1 - N)</option>
                            <option value="org:asc">Organization (A - Z)</option>
                            <option value="org:desc">Organization (Z - A)</option>
                            <option value="contact:asc">Primary Contact (A - Z)</option>
                            <option value="sport:asc">Category (A - Z)</option>
                            <option value="orders:desc">Most Orders</option>
                            <option value="date:desc">Newest Onboarded</option>
                            <option value="date:asc">Oldest Onboarded</option>
                        </select>
                    </div>

                    <div class="relative w-full sm:w-64">
                        <input 
                            type="text" 
                            x-model="coachSearch" 
                            placeholder="Search coaches..." 
                            class="w-full bg-white border border-slate-300 rounded-lg pl-9 pr-7 py-1.5 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900 transition-colors shadow-2xs font-sans"
                        >
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <button 
                            type="button" 
                            x-show="coachSearch" 
                            @click="coachSearch = ''" 
                            class="absolute right-2.5 top-1.5 text-slate-400 hover:text-slate-600 text-xs font-bold leading-none p-0.5"
                            style="display: none;"
                            title="Clear search"
                        >&times;</button>
                    </div>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-100/70 text-slate-700 text-[11px] font-black uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3.5 text-center w-16 cursor-pointer select-none group hover:bg-slate-200/70 hover:text-slate-900 transition-colors" @click="sortCoachTable('sort')" title="Sort by index">
                                <div class="inline-flex items-center justify-center gap-1">
                                    <span>Sort</span>
                                    <span class="text-[10px]" :class="coachSortCol === 'sort' ? 'text-primary font-black' : 'text-slate-300 group-hover:text-slate-500'">
                                        <span x-show="coachSortCol === 'sort'" x-text="coachSortAsc ? '▲' : '▼'"></span>
                                        <span x-show="coachSortCol !== 'sort'">⇅</span>
                                    </span>
                                </div>
                            </th>
                            <th class="px-6 py-3.5 cursor-pointer select-none group hover:bg-slate-200/70 hover:text-slate-900 transition-colors" @click="sortCoachTable('org')" title="Sort by Organization">
                                <div class="inline-flex items-center gap-1.5">
                                    <span>Organization / School</span>
                                    <span class="text-[10px]" :class="coachSortCol === 'org' ? 'text-primary font-black' : 'text-slate-300 group-hover:text-slate-500'">
                                        <span x-show="coachSortCol === 'org'" x-text="coachSortAsc ? '▲' : '▼'"></span>
                                        <span x-show="coachSortCol !== 'org'">⇅</span>
                                    </span>
                                </div>
                            </th>
                            <th class="px-6 py-3.5 cursor-pointer select-none group hover:bg-slate-200/70 hover:text-slate-900 transition-colors" @click="sortCoachTable('contact')" title="Sort by Primary Contact">
                                <div class="inline-flex items-center gap-1.5">
                                    <span>Primary Contact</span>
                                    <span class="text-[10px]" :class="coachSortCol === 'contact' ? 'text-primary font-black' : 'text-slate-300 group-hover:text-slate-500'">
                                        <span x-show="coachSortCol === 'contact'" x-text="coachSortAsc ? '▲' : '▼'"></span>
                                        <span x-show="coachSortCol !== 'contact'">⇅</span>
                                    </span>
                                </div>
                            </th>
                            <th class="px-6 py-3.5 cursor-pointer select-none group hover:bg-slate-200/70 hover:text-slate-900 transition-colors" @click="sortCoachTable('sport')" title="Sort by Category">
                                <div class="inline-flex items-center gap-1.5">
                                    <span>Category</span>
                                    <span class="text-[10px]" :class="coachSortCol === 'sport' ? 'text-primary font-black' : 'text-slate-300 group-hover:text-slate-500'">
                                        <span x-show="coachSortCol === 'sport'" x-text="coachSortAsc ? '▲' : '▼'"></span>
                                        <span x-show="coachSortCol !== 'sport'">⇅</span>
                                    </span>
                                </div>
                            </th>
                            <th class="px-6 py-3.5 text-center cursor-pointer select-none group hover:bg-slate-200/70 hover:text-slate-900 transition-colors" @click="sortCoachTable('orders')" title="Sort by Orders count">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <span>Orders</span>
                                    <span class="text-[10px]" :class="coachSortCol === 'orders' ? 'text-primary font-black' : 'text-slate-300 group-hover:text-slate-500'">
                                        <span x-show="coachSortCol === 'orders'" x-text="coachSortAsc ? '▲' : '▼'"></span>
                                        <span x-show="coachSortCol !== 'orders'">⇅</span>
                                    </span>
                                </div>
                            </th>
                            <th class="px-6 py-3.5 cursor-pointer select-none group hover:bg-slate-200/70 hover:text-slate-900 transition-colors" @click="sortCoachTable('date')" title="Sort by Onboarded date">
                                <div class="inline-flex items-center gap-1.5">
                                    <span>Onboarded</span>
                                    <span class="text-[10px]" :class="coachSortCol === 'date' ? 'text-primary font-black' : 'text-slate-300 group-hover:text-slate-500'">
                                        <span x-show="coachSortCol === 'date'" x-text="coachSortAsc ? '▲' : '▼'"></span>
                                        <span x-show="coachSortCol !== 'date'">⇅</span>
                                    </span>
                                </div>
                            </th>
                            <th class="px-6 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="rep-coach-table-body" class="divide-y divide-slate-100">
                        @forelse($clients as $c)
                            <tr 
                                class="coach-row hover:bg-slate-50 transition-colors"
                                data-id="{{ $c->id }}"
                                data-sort="{{ $loop->iteration }}"
                                data-org="{{ strtolower($c->organization) }}"
                                data-contact="{{ strtolower($c->name) }}"
                                data-sport="{{ strtolower($c->sport) }}"
                                data-orders="{{ $c->rep_orders_count ?? 0 }}"
                                data-date="{{ $c->created_at->timestamp }}"
                                x-show="!coachSearch || '{{ strtolower(addslashes($c->organization . ' ' . $c->name . ' ' . $c->email . ' ' . $c->phone . ' ' . $c->sport)) }}'.includes(coachSearch.toLowerCase().trim())"
                            >
                                {{-- Sort # --}}
                                <td class="px-4 py-4 text-center drag-handle cursor-grab active:cursor-grabbing select-none group" title="Drag to reorder">
                                    <div class="inline-flex items-center gap-1.5 font-sans text-xs text-slate-400 group-hover:text-slate-600">
                                        <span class="text-slate-400 group-hover:text-slate-700 font-bold text-sm leading-none select-none">≡</span>
                                        <span class="row-sort-badge w-8 h-7 rounded bg-white border border-slate-300 flex items-center justify-center text-slate-800 font-bold text-xs shadow-2xs group-hover:border-slate-400 group-hover:shadow-xs transition-all">
                                            {{ $loop->iteration }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-bold text-slate-900">{{ $c->organization }}</div>
                                    @php
                                        $primaryStore = $c->teamStores->first();
                                    @endphp
                                    @if($primaryStore && $primaryStore->slug)
                                        <div class="flex items-center gap-2 mt-0.5 flex-wrap">
                                            <a href="{{ route('store.show', $primaryStore->slug) }}" target="_blank" class="text-xs font-semibold text-primary hover:underline inline-flex items-center gap-1" title="View Store: {{ $primaryStore->name }}">
                                                <span>{{ $primaryStore->name }}</span>
                                                <svg class="w-3 h-3 text-primary flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                            </a>
                                            <span class="text-slate-300">·</span>
                                            <a href="{{ route('admin.store.edit', ['store' => $primaryStore, 'return_to' => route('rep.dashboard', ['tab' => 'clients'])]) }}" class="text-[11px] font-bold text-slate-600 hover:text-slate-900 hover:underline inline-flex items-center gap-1" title="Manage {{ $primaryStore->name }}">
                                                <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                <span>Edit Store</span>
                                            </a>
                                        </div>
                                    @else
                                        <span class="text-[11px] text-slate-400">No store yet</span>
                                    @endif
                                    @if($c->is_tax_exempt)
                                        <span class="inline-block mt-0.5 ml-1.5 text-[10px] font-black uppercase px-2 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200">501(c)(3) Exempt</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-medium text-slate-900">{{ $c->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $c->email }} · {{ $c->phone }}</div>
                                </td>
                                <td class="px-6 py-4 font-bold text-slate-700">{{ $c->sport }}</td>
                                <td class="px-6 py-4 text-center font-bold text-slate-900">{{ $c->rep_orders_count ?? 0 }}</td>
                                <td class="px-6 py-4 text-xs text-slate-500">{{ $c->created_at->format('M d, Y') }}</td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.coach.edit', ['user' => $c, 'return_to' => route('rep.dashboard', ['tab' => 'clients'])]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 hover:text-slate-900 rounded-lg text-xs font-bold uppercase tracking-wider transition-colors shadow-2xs">
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            <span>Edit Coach</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-slate-500">
                                    <p class="font-bold text-base text-slate-700 mb-1">No clients assigned yet</p>
                                    <p class="text-xs text-slate-400">Share your recruitment link with coaches to onboard your first client organization.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 2: TEAM STORES & PRODUCTION -->
    <div x-show="activeTab === 'stores'" class="space-y-6" style="display: none;">
        <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h3 class="text-sm font-black uppercase tracking-wider text-slate-900">Client Team Stores & Production Pipeline</h3>
                    <span class="text-xs font-bold text-slate-500">{{ $stores->count() }} Stores</span>
                </div>
                <div class="flex items-center gap-3 flex-wrap sm:flex-nowrap">
                    {{-- Quick Sort Dropdown --}}
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs font-bold text-slate-400 whitespace-nowrap">Sort:</span>
                        <select 
                            :value="storeSortCol + ':' + (storeSortAsc ? 'asc' : 'desc')"
                            @change="const parts = $event.target.value.split(':'); sortStoreTable(parts[0], parts[1] === 'asc')"
                            class="bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 text-xs text-slate-700 font-bold focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900 shadow-2xs cursor-pointer"
                        >
                            <option value="sort:asc">Sort # (1 - N)</option>
                            <option value="name:asc">Store Name (A - Z)</option>
                            <option value="name:desc">Store Name (Z - A)</option>
                            <option value="org:asc">Organization (A - Z)</option>
                            <option value="orders:desc">Most Orders</option>
                            <option value="deadline:desc">Deadline</option>
                            <option value="status:asc">Status</option>
                        </select>
                    </div>

                    <div class="relative w-full sm:w-64">
                        <input 
                            type="text" 
                            x-model="storeSearch" 
                            placeholder="Search stores..." 
                            class="w-full bg-white border border-slate-300 rounded-lg pl-9 pr-7 py-1.5 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900 transition-colors shadow-2xs font-sans"
                        >
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <button 
                            type="button" 
                            x-show="storeSearch" 
                            @click="storeSearch = ''" 
                            class="absolute right-2.5 top-1.5 text-slate-400 hover:text-slate-600 text-xs font-bold leading-none p-0.5"
                            style="display: none;"
                            title="Clear search"
                        >
                            &times;
                        </button>
                    </div>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-100/70 text-slate-700 text-[11px] font-black uppercase tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3.5 text-center w-16 cursor-pointer select-none group hover:bg-slate-200/70 hover:text-slate-900 transition-colors" @click="sortStoreTable('sort')" title="Sort by index">
                                <div class="inline-flex items-center justify-center gap-1">
                                    <span>Sort</span>
                                    <span class="text-[10px]" :class="storeSortCol === 'sort' ? 'text-primary font-black' : 'text-slate-300 group-hover:text-slate-500'">
                                        <span x-show="storeSortCol === 'sort'" x-text="storeSortAsc ? '▲' : '▼'"></span>
                                        <span x-show="storeSortCol !== 'sort'">⇅</span>
                                    </span>
                                </div>
                            </th>
                            <th class="px-6 py-3.5 cursor-pointer select-none group hover:bg-slate-200/70 hover:text-slate-900 transition-colors" @click="sortStoreTable('name')" title="Sort by Store Name">
                                <div class="inline-flex items-center gap-1.5">
                                    <span>Store Name</span>
                                    <span class="text-[10px]" :class="storeSortCol === 'name' ? 'text-primary font-black' : 'text-slate-300 group-hover:text-slate-500'">
                                        <span x-show="storeSortCol === 'name'" x-text="storeSortAsc ? '▲' : '▼'"></span>
                                        <span x-show="storeSortCol !== 'name'">⇅</span>
                                    </span>
                                </div>
                            </th>
                            <th class="px-6 py-3.5 cursor-pointer select-none group hover:bg-slate-200/70 hover:text-slate-900 transition-colors" @click="sortStoreTable('org')" title="Sort by Organization">
                                <div class="inline-flex items-center gap-1.5">
                                    <span>Organization / Admin</span>
                                    <span class="text-[10px]" :class="storeSortCol === 'org' ? 'text-primary font-black' : 'text-slate-300 group-hover:text-slate-500'">
                                        <span x-show="storeSortCol === 'org'" x-text="storeSortAsc ? '▲' : '▼'"></span>
                                        <span x-show="storeSortCol !== 'org'">⇅</span>
                                    </span>
                                </div>
                            </th>
                            <th class="px-6 py-3.5 text-center cursor-pointer select-none group hover:bg-slate-200/70 hover:text-slate-900 transition-colors" @click="sortStoreTable('orders')" title="Sort by Orders Placed">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <span>Orders Placed</span>
                                    <span class="text-[10px]" :class="storeSortCol === 'orders' ? 'text-primary font-black' : 'text-slate-300 group-hover:text-slate-500'">
                                        <span x-show="storeSortCol === 'orders'" x-text="storeSortAsc ? '▲' : '▼'"></span>
                                        <span x-show="storeSortCol !== 'orders'">⇅</span>
                                    </span>
                                </div>
                            </th>
                            <th class="px-6 py-3.5 cursor-pointer select-none group hover:bg-slate-200/70 hover:text-slate-900 transition-colors" @click="sortStoreTable('deadline')" title="Sort by Deadline">
                                <div class="inline-flex items-center gap-1.5">
                                    <span>Deadline</span>
                                    <span class="text-[10px]" :class="storeSortCol === 'deadline' ? 'text-primary font-black' : 'text-slate-300 group-hover:text-slate-500'">
                                        <span x-show="storeSortCol === 'deadline'" x-text="storeSortAsc ? '▲' : '▼'"></span>
                                        <span x-show="storeSortCol !== 'deadline'">⇅</span>
                                    </span>
                                </div>
                            </th>
                            <th class="px-6 py-3.5 cursor-pointer select-none group hover:bg-slate-200/70 hover:text-slate-900 transition-colors" @click="sortStoreTable('status')" title="Sort by Status">
                                <div class="inline-flex items-center gap-1.5">
                                    <span>Status</span>
                                    <span class="text-[10px]" :class="storeSortCol === 'status' ? 'text-primary font-black' : 'text-slate-300 group-hover:text-slate-500'">
                                        <span x-show="storeSortCol === 'status'" x-text="storeSortAsc ? '▲' : '▼'"></span>
                                        <span x-show="storeSortCol !== 'status'">⇅</span>
                                    </span>
                                </div>
                            </th>
                            <th class="px-6 py-3.5 text-right">Store Productivity / Actions</th>
                        </tr>
                    </thead>
                    <tbody id="rep-store-table-body" class="divide-y divide-slate-100">
                        @forelse($stores as $s)
                            <tr 
                                class="store-row hover:bg-slate-50 transition-colors"
                                data-id="{{ $s->id }}"
                                data-sort="{{ $loop->iteration }}"
                                data-name="{{ strtolower($s->name) }}"
                                data-org="{{ strtolower($s->user?->organization ?? '') }}"
                                data-orders="{{ $s->parent_orders_count }}"
                                data-deadline="{{ $s->order_deadline ? $s->order_deadline->timestamp : 0 }}"
                                data-status="{{ strtolower($s->display_status) }}"
                                x-show="!storeSearch || '{{ strtolower(addslashes($s->name . ' ' . ($s->user?->organization ?? '') . ' ' . ($s->user?->name ?? '') . ' ' . ($s->sport ?: ($s->user?->sport ?: 'Athletics')) . ' ' . $s->display_status . ' ' . $s->status)) }}'.includes(storeSearch.toLowerCase().trim())"
                            >
                                {{-- Sort # --}}
                                <td class="px-4 py-4 text-center drag-handle cursor-grab active:cursor-grabbing select-none group" title="Drag to reorder">
                                    <div class="inline-flex items-center gap-1.5 font-sans text-xs text-slate-400 group-hover:text-slate-600">
                                        <span class="text-slate-400 group-hover:text-slate-700 font-bold text-sm leading-none select-none">≡</span>
                                        <span class="row-sort-badge w-8 h-7 rounded bg-white border border-slate-300 flex items-center justify-center text-slate-800 font-bold text-xs shadow-2xs group-hover:border-slate-400 group-hover:shadow-xs transition-all">
                                            {{ $loop->iteration }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        @php
                                            $storeLogo = $s->logo_url;
                                        @endphp
                                        <div class="w-10 h-10 rounded-lg bg-white border border-slate-200 flex-shrink-0 flex items-center justify-center overflow-hidden shadow-2xs">
                                            @if($storeLogo)
                                                <img src="{{ $storeLogo }}" alt="{{ $s->name }}" class="w-full h-full object-contain p-1" loading="lazy">
                                            @else
                                                <div class="w-full h-full bg-slate-100 flex items-center justify-center text-slate-500 font-black text-xs uppercase tracking-wider select-none">
                                                    {{ strtoupper(substr($s->name, 0, 2)) }}
                                                </div>
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <a href="{{ $s->slug ? route('store.show', $s->slug) : '#' }}" target="_blank" class="font-bold text-slate-900 hover:text-primary transition-colors inline-flex items-center gap-1.5 group">
                                                <span>{{ $s->name }}</span>
                                                <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-primary transition-colors flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                            </a>
                                            <div class="text-xs text-slate-400">Category: {{ $s->sport ?: ($s->user?->sport ?: 'Athletics') }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-bold text-slate-800">{{ $s->user?->organization }}</div>
                                    <div class="text-xs text-slate-500">{{ $s->user?->name }}</div>
                                </td>
                                <td class="px-6 py-4 text-center font-black text-slate-900">{{ $s->parent_orders_count }}</td>
                                <td class="px-6 py-4 text-xs font-medium text-slate-600">
                                    {{ $s->order_deadline ? $s->order_deadline->format('M d, Y') : 'Open Ended' }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex px-2.5 py-1 text-[10px] font-black uppercase tracking-wider rounded-full border {{ $s->display_status_badge_classes }}">
                                        {{ $s->display_status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.store.edit', ['store' => $s, 'return_to' => route('rep.dashboard', ['tab' => 'stores'])]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 hover:text-slate-900 rounded text-xs font-bold uppercase tracking-wider transition-colors shadow-2xs">
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            <span>Edit Store</span>
                                        </a>
                                        <a href="{{ $s->slug ? route('store.show', $s->slug) : '#' }}" target="_blank" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-slate-900 hover:bg-slate-800 text-white rounded text-xs font-bold uppercase tracking-wider transition-colors shadow-sm">
                                            <span>View Store</span>
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-slate-500">
                                    No active stores created by your clients yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 3: COMMISSION LEDGER & STATEMENTS -->
    <div x-show="activeTab === 'ledger'" class="space-y-6" style="display: none;" x-data="{
        perPage: 15,
        orderPage: 1,
        batchPage: 1,
        archivedBatchPage: 1,
        archivedOrderPage: 1,
        batchItemPages: {},

        get totalArchivedBatches() {
            return {{ $archivedOrderBatches->count() }};
        },
        get totalArchivedBatchPages() {
            return Math.ceil(this.totalArchivedBatches / this.perPage) || 1;
        },
        isArchivedBatchVisible(idx) {
            const start = (this.archivedBatchPage - 1) * this.perPage;
            return idx >= start && idx < (start + this.perPage);
        },
        getArchivedBatchPageNumbers() {
            const total = this.totalArchivedBatchPages;
            const current = this.archivedBatchPage;
            const delta = 2;
            const range = [];
            for (let i = Math.max(2, current - delta); i <= Math.min(total - 1, current + delta); i++) {
                range.push(i);
            }
            if (current - delta > 2) range.unshift('...');
            if (current + delta < total - 1) range.push('...');
            range.unshift(1);
            if (total > 1) range.push(total);
            return range;
        },

        get totalArchivedOrders() {
            return {{ $archivedOrders->count() }};
        },
        get totalArchivedOrderPages() {
            return Math.ceil(this.totalArchivedOrders / this.perPage) || 1;
        },
        isArchivedOrderVisible(idx) {
            const start = (this.archivedOrderPage - 1) * this.perPage;
            return idx >= start && idx < (start + this.perPage);
        },
        getArchivedOrderPageNumbers() {
            const total = this.totalArchivedOrderPages;
            const current = this.archivedOrderPage;
            const delta = 2;
            const range = [];
            for (let i = Math.max(2, current - delta); i <= Math.min(total - 1, current + delta); i++) {
                range.push(i);
            }
            if (current - delta > 2) range.unshift('...');
            if (current + delta < total - 1) range.push('...');
            range.unshift(1);
            if (total > 1) range.push(total);
            return range;
        },

        get totalOrders() {
            return {{ $orders->count() }};
        },
        get totalOrderPages() {
            return Math.ceil(this.totalOrders / this.perPage) || 1;
        },
        isOrderVisible(idx) {
            const start = (this.orderPage - 1) * this.perPage;
            return idx >= start && idx < (start + this.perPage);
        },
        getOrderPageNumbers() {
            const total = this.totalOrderPages;
            const current = this.orderPage;
            const delta = 2;
            const range = [];
            for (let i = Math.max(2, current - delta); i <= Math.min(total - 1, current + delta); i++) {
                range.push(i);
            }
            if (current - delta > 2) range.unshift('...');
            if (current + delta < total - 1) range.push('...');
            range.unshift(1);
            if (total > 1) range.push(total);
            return range;
        },

        get totalBatches() {
            return {{ $orderBatches->count() }};
        },
        get totalBatchPages() {
            return Math.ceil(this.totalBatches / this.perPage) || 1;
        },
        isBatchVisible(idx) {
            const start = (this.batchPage - 1) * this.perPage;
            return idx >= start && idx < (start + this.perPage);
        },
        getBatchPageNumbers() {
            const total = this.totalBatchPages;
            const current = this.batchPage;
            const delta = 2;
            const range = [];
            for (let i = Math.max(2, current - delta); i <= Math.min(total - 1, current + delta); i++) {
                range.push(i);
            }
            if (current - delta > 2) range.unshift('...');
            if (current + delta < total - 1) range.push('...');
            range.unshift(1);
            if (total > 1) range.push(total);
            return range;
        },

        getBatchItemPage(key) {
            return this.batchItemPages[key] || 1;
        },
        setBatchItemPage(key, page) {
            this.batchItemPages[key] = page;
        },
        isBatchItemVisible(key, idx) {
            const page = this.getBatchItemPage(key);
            const start = (page - 1) * this.perPage;
            return idx >= start && idx < (start + this.perPage);
        },
        getBatchItemPageNumbers(key, count) {
            const total = Math.ceil(count / this.perPage) || 1;
            const current = this.getBatchItemPage(key);
            const delta = 2;
            const range = [];
            for (let i = Math.max(2, current - delta); i <= Math.min(total - 1, current + delta); i++) {
                range.push(i);
            }
            if (current - delta > 2) range.unshift('...');
            if (current + delta < total - 1) range.push('...');
            range.unshift(1);
            if (total > 1) range.push(total);
            return range;
        }
    }">
        {{-- STEP 1: GROUPED ORDER BATCHES / STORES --}}
        <div x-show="viewMode === 'batches' && !selectedBatchKey" class="space-y-6">
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h3 class="text-sm font-black uppercase tracking-wider text-slate-900">
                            Order Batches & Statements ({{ $orderBatches->count() }})
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Orders grouped by Master Store and Direct Order batches. Click any batch to view its itemized breakdown.
                        </p>
                    </div>
                    <div class="flex items-center gap-3 flex-wrap">
                        <div class="relative w-full sm:w-64">
                            <input 
                                type="text" 
                                x-model="financialSearch" 
                                placeholder="Search batches & orders..." 
                                class="w-full bg-white border border-slate-300 rounded-lg pl-9 pr-7 py-1.5 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900 transition-colors shadow-2xs font-sans"
                            >
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            <button 
                                type="button" 
                                x-show="financialSearch" 
                                @click="financialSearch = ''" 
                                class="absolute right-2.5 top-1.5 text-slate-400 hover:text-slate-600 text-xs font-bold leading-none p-0.5"
                                style="display: none;"
                                title="Clear search"
                            >&times;</button>
                        </div>
                        <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 shadow-sm text-xs font-bold">
                            <button type="button" @click="viewMode = 'batches'; selectedBatchKey = null;" class="px-3 py-1 rounded-md transition-colors" :class="viewMode === 'batches' ? 'bg-slate-900 text-white font-black uppercase tracking-wider' : 'text-slate-600 hover:text-slate-900 uppercase tracking-wider'">
                                Grouped ({{ $orderBatches->count() }})
                            </button>
                            <button type="button" @click="viewMode = 'all_orders'; selectedBatchKey = null;" class="px-3 py-1 rounded-md transition-colors" :class="viewMode === 'all_orders' ? 'bg-slate-900 text-white font-black uppercase tracking-wider' : 'text-slate-600 hover:text-slate-900 uppercase tracking-wider'">
                                All ({{ $orders->count() }})
                            </button>
                            <button type="button" @click="viewMode = 'archived'; selectedBatchKey = null;" class="px-3 py-1 rounded-md transition-colors" :class="viewMode === 'archived' ? 'bg-slate-900 text-white font-black uppercase tracking-wider' : 'text-slate-600 hover:text-slate-900 uppercase tracking-wider'">
                                Archived ({{ $archivedOrders->count() }})
                            </button>
                        </div>
                        <a href="{{ route('rep.ledger.export') }}" class="px-3.5 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-black uppercase tracking-wider rounded-lg transition-colors flex items-center gap-2 shadow-sm whitespace-nowrap">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                            Export CSV
                        </a>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-slate-100/70 text-slate-700 text-[11px] font-black uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3.5 text-center cursor-pointer select-none group hover:bg-slate-200/70 hover:text-slate-900 transition-colors" @click="sortBatchTable('sort')" title="Sort by index">
                                    <div class="inline-flex items-center justify-center gap-1">
                                        <span>Sort</span>
                                        <span class="text-[10px]" :class="batchSortCol === 'sort' ? 'text-primary font-black' : 'text-slate-300 group-hover:text-slate-500'">
                                            <span x-show="batchSortCol === 'sort'" x-text="batchSortAsc ? '▲' : '▼'"></span>
                                            <span x-show="batchSortCol !== 'sort'">⇅</span>
                                        </span>
                                    </div>
                                </th>
                                <th class="px-5 py-3.5 cursor-pointer select-none group hover:bg-slate-200/70 hover:text-slate-900 transition-colors" @click="sortBatchTable('name')" title="Sort by Store Name">
                                    <div class="inline-flex items-center gap-1.5">
                                        <span>Store / Event Name</span>
                                        <span class="text-[10px]" :class="batchSortCol === 'name' ? 'text-primary font-black' : 'text-slate-300 group-hover:text-slate-500'">
                                            <span x-show="batchSortCol === 'name'" x-text="batchSortAsc ? '▲' : '▼'"></span>
                                            <span x-show="batchSortCol !== 'name'">⇅</span>
                                        </span>
                                    </div>
                                </th>
                                <th class="px-5 py-3.5 cursor-pointer select-none group hover:bg-slate-200/70 hover:text-slate-900 transition-colors" @click="sortBatchTable('coach')" title="Sort by Coach / Program">
                                    <div class="inline-flex items-center gap-1.5">
                                        <span>Coach / Program</span>
                                        <span class="text-[10px]" :class="batchSortCol === 'coach' ? 'text-primary font-black' : 'text-slate-300 group-hover:text-slate-500'">
                                            <span x-show="batchSortCol === 'coach'" x-text="batchSortAsc ? '▲' : '▼'"></span>
                                            <span x-show="batchSortCol !== 'coach'">⇅</span>
                                        </span>
                                    </div>
                                </th>
                                <th class="px-4 py-3.5 text-center cursor-pointer select-none group hover:bg-slate-200/70 hover:text-slate-900 transition-colors" @click="sortBatchTable('orders')" title="Sort by Orders">
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        <span>Orders</span>
                                        <span class="text-[10px]" :class="batchSortCol === 'orders' ? 'text-primary font-black' : 'text-slate-300 group-hover:text-slate-500'">
                                            <span x-show="batchSortCol === 'orders'" x-text="batchSortAsc ? '▲' : '▼'"></span>
                                            <span x-show="batchSortCol !== 'orders'">⇅</span>
                                        </span>
                                    </div>
                                </th>
                                <th class="px-4 py-3.5 cursor-pointer select-none group hover:bg-slate-200/70 hover:text-slate-900 transition-colors" @click="sortBatchTable('type')" title="Sort by Order Type">
                                    <div class="inline-flex items-center gap-1.5">
                                        <span>Order Type</span>
                                        <span class="text-[10px]" :class="batchSortCol === 'type' ? 'text-primary font-black' : 'text-slate-300 group-hover:text-slate-500'">
                                            <span x-show="batchSortCol === 'type'" x-text="batchSortAsc ? '▲' : '▼'"></span>
                                            <span x-show="batchSortCol !== 'type'">⇅</span>
                                        </span>
                                    </div>
                                </th>
                                <th class="px-4 py-3.5 cursor-pointer select-none group hover:bg-slate-200/70 hover:text-slate-900 transition-colors" @click="sortBatchTable('payment')" title="Sort by Payment Method">
                                    <div class="inline-flex items-center gap-1.5">
                                        <span>Payment Method</span>
                                        <span class="text-[10px]" :class="batchSortCol === 'payment' ? 'text-primary font-black' : 'text-slate-300 group-hover:text-slate-500'">
                                            <span x-show="batchSortCol === 'payment'" x-text="batchSortAsc ? '▲' : '▼'"></span>
                                            <span x-show="batchSortCol !== 'payment'">⇅</span>
                                        </span>
                                    </div>
                                </th>
                                <th class="px-4 py-3.5 text-right cursor-pointer select-none group hover:bg-slate-200/70 hover:text-slate-900 transition-colors" @click="sortBatchTable('gross')" title="Sort by Retail Gross">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <span>Retail Gross</span>
                                        <span class="text-[10px]" :class="batchSortCol === 'gross' ? 'text-primary font-black' : 'text-slate-300 group-hover:text-slate-500'">
                                            <span x-show="batchSortCol === 'gross'" x-text="batchSortAsc ? '▲' : '▼'"></span>
                                            <span x-show="batchSortCol !== 'gross'">⇅</span>
                                        </span>
                                    </div>
                                </th>
                                <th class="px-4 py-3.5 text-right cursor-pointer select-none group hover:bg-slate-200/70 hover:text-slate-900 transition-colors" @click="sortBatchTable('margin')" title="Sort by Net Margin">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <span>Net Margin</span>
                                        <span class="text-[10px]" :class="batchSortCol === 'margin' ? 'text-primary font-black' : 'text-slate-300 group-hover:text-slate-500'">
                                            <span x-show="batchSortCol === 'margin'" x-text="batchSortAsc ? '▲' : '▼'"></span>
                                            <span x-show="batchSortCol !== 'margin'">⇅</span>
                                        </span>
                                    </div>
                                </th>
                                <th class="px-4 py-3.5 text-right cursor-pointer select-none group hover:bg-slate-200/70 hover:text-slate-900 transition-colors" @click="sortBatchTable('payout')" title="Sort by Your Payout">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <span>Your Payout</span>
                                        <span class="text-[10px]" :class="batchSortCol === 'payout' ? 'text-primary font-black' : 'text-slate-300 group-hover:text-slate-500'">
                                            <span x-show="batchSortCol === 'payout'" x-text="batchSortAsc ? '▲' : '▼'"></span>
                                            <span x-show="batchSortCol !== 'payout'">⇅</span>
                                        </span>
                                    </div>
                                </th>
                                <th class="px-4 py-3.5 text-center cursor-pointer select-none group hover:bg-slate-200/70 hover:text-slate-900 transition-colors" @click="sortBatchTable('status')" title="Sort by Status">
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        <span>Status</span>
                                        <span class="text-[10px]" :class="batchSortCol === 'status' ? 'text-primary font-black' : 'text-slate-300 group-hover:text-slate-500'">
                                            <span x-show="batchSortCol === 'status'" x-text="batchSortAsc ? '▲' : '▼'"></span>
                                            <span x-show="batchSortCol !== 'status'">⇅</span>
                                        </span>
                                    </div>
                                </th>
                                <th class="px-5 py-3.5 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody id="rep-batch-table-body" class="divide-y divide-slate-100">
                            @forelse($orderBatches as $batch)
                                <tr 
                                    class="batch-row hover:bg-slate-50 transition-colors cursor-pointer group"
                                    data-sort="{{ $loop->iteration }}"
                                    data-name="{{ strtolower($batch->store_name) }}"
                                    data-coach="{{ strtolower($batch->coach_name) }}"
                                    data-orders="{{ $batch->orders->count() }}"
                                    data-type="{{ strtolower($batch->is_direct ? 'direct order' : 'online team store') }}"
                                    data-payment="{{ strtolower($batch->payment_method) }}"
                                    data-gross="{{ $batch->gross }}"
                                    data-margin="{{ $batch->net_margin }}"
                                    data-payout="{{ $batch->commission }}"
                                    data-status="{{ strtolower($batch->status) }}"
                                    x-show="(!financialSearch ? isBatchVisible({{ $loop->index }}) : true) && (!financialSearch || '{{ strtolower(addslashes($batch->store_name . ' ' . $batch->coach_name . ' ' . $batch->payment_method . ' ' . ($batch->is_direct ? 'direct order bulk' : 'online team store') . ' ' . $batch->status)) }}'.includes(financialSearch.toLowerCase().trim()))" 
                                    @click="selectedBatchKey = '{{ $batch->key }}'"
                                >
                                    <td class="px-4 py-4 text-center">
                                        <div class="inline-flex items-center gap-1.5 text-xs text-slate-400 font-sans">
                                            <span class="text-slate-300 font-bold text-sm leading-none select-none">≡</span>
                                            <span class="w-7 h-7 rounded-md bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-700 font-bold text-xs font-sans">
                                                {{ $loop->iteration }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 font-sans">
                                        <div class="font-bold text-slate-900 group-hover:text-primary transition-colors">
                                            {{ $batch->store_name }}
                                        </div>
                                        @if($batch->slug)
                                            <div class="text-[11px] text-slate-400 font-sans">Slug: {{ $batch->slug }}</div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 font-sans">
                                        <div class="font-bold text-slate-800">{{ $batch->organization }}</div>
                                        <div class="text-xs text-slate-500">{{ $batch->coach_name }}</div>
                                    </td>
                                    <td class="px-4 py-4 text-center font-sans">
                                        <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold rounded-full bg-slate-100 text-slate-800 border border-slate-200 font-sans">
                                            {{ $batch->order_count }} {{ \Illuminate\Support\Str::plural('order', $batch->order_count) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-4 font-sans">
                                        @if($batch->is_direct)
                                            <span class="inline-flex items-center px-2.5 py-1 text-[10px] font-black uppercase tracking-wider rounded border bg-purple-50 text-purple-700 border-purple-200">
                                                {{ $batch->order_type }}
                                            </span>
                                        @elseif(!empty($batch->is_submitted))
                                            <span class="inline-flex items-center px-2.5 py-1 text-[10px] font-black uppercase tracking-wider rounded border bg-blue-50 text-blue-700 border-blue-200">
                                                FINALIZED MASTER ORDERS
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-1 text-[10px] font-black uppercase tracking-wider rounded border bg-amber-50 text-amber-800 border-amber-300">
                                                OPEN STORE (ONGOING)
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 font-sans">
                                        @if($batch->payment_method === 'Stripe')
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-300">
                                                <span>💳</span> Stripe
                                            </span>
                                        @elseif($batch->payment_method === 'Check')
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-bold bg-blue-50 text-blue-800 border border-blue-300">
                                                <span>📑</span> Check
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-bold bg-amber-50 text-amber-800 border border-amber-300">
                                                <span>💵</span> Cash
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-right font-semibold text-slate-900">
                                        ${{ number_format($batch->gross, 2) }}
                                    </td>
                                    <td class="px-4 py-4 text-right font-semibold text-slate-900">
                                        ${{ number_format($batch->net_margin, 2) }}
                                    </td>
                                    <td class="px-4 py-4 text-right font-bold text-emerald-600 text-base">
                                        ${{ number_format($batch->commission, 2) }}
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <span class="inline-flex px-2 py-0.5 text-[9px] font-black uppercase tracking-wider rounded-full border
                                            {{ $batch->status === 'paid' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : ($batch->status === 'cleared' ? 'bg-blue-50 text-blue-800 border-blue-200' : 'bg-amber-50 text-amber-800 border-amber-200') }}">
                                            {{ $batch->status }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-right" @click.stop>
                                        <button type="button" @click="selectedBatchKey = '{{ $batch->key }}'" class="px-3 py-1 bg-slate-900 hover:bg-slate-800 text-white rounded text-xs font-black uppercase tracking-wider transition-all shadow-sm inline-flex items-center gap-1.5 cursor-pointer">
                                            <span>Breakdown</span>
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="px-6 py-12 text-center text-slate-500">
                                        No commissionable orders recorded yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Pagination for Grouped Batches --}}
                <div class="px-6 py-4 border-t border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="text-xs text-slate-500 font-sans">
                        Showing <span class="font-bold text-slate-900" x-text="totalBatches > 0 ? (batchPage - 1) * perPage + 1 : 0"></span>
                        to <span class="font-bold text-slate-900" x-text="Math.min(batchPage * perPage, totalBatches)"></span>
                        of <span class="font-bold text-slate-900">{{ $orderBatches->count() }}</span> batches
                    </div>
                    <div class="flex items-center gap-1 font-sans" x-show="totalBatchPages > 1">
                        <button type="button" 
                                @click="if(batchPage > 1) { batchPage--; $el.closest('.bg-white').scrollIntoView({ behavior: 'smooth', block: 'start' }); }"
                                :disabled="batchPage === 1"
                                class="px-2.5 py-1.5 rounded-lg border text-xs font-bold transition-colors"
                                :class="batchPage === 1 ? 'border-slate-200 text-slate-300 cursor-not-allowed bg-white' : 'border-slate-300 text-slate-700 hover:bg-slate-100 bg-white cursor-pointer shadow-2xs'">
                            &larr; Prev
                        </button>
                        <template x-for="(p, i) in getBatchPageNumbers()" :key="i">
                            <span>
                                <template x-if="p === '...'">
                                    <span class="px-2 py-1 text-xs text-slate-400 select-none">...</span>
                                </template>
                                <template x-if="p !== '...'">
                                    <button type="button" 
                                            @click="batchPage = p; $el.closest('.bg-white').scrollIntoView({ behavior: 'smooth', block: 'start' });"
                                            class="min-w-[32px] h-8 px-2 rounded-lg text-xs font-bold transition-all shadow-2xs cursor-pointer"
                                            :class="batchPage === p ? 'bg-slate-900 text-white font-black' : 'bg-white border border-slate-300 text-slate-700 hover:bg-slate-100'"
                                            x-text="p">
                                    </button>
                                </template>
                            </span>
                        </template>
                        <button type="button" 
                                @click="if(batchPage < totalBatchPages) { batchPage++; $el.closest('.bg-white').scrollIntoView({ behavior: 'smooth', block: 'start' }); }"
                                :disabled="batchPage === totalBatchPages"
                                class="px-2.5 py-1.5 rounded-lg border text-xs font-bold transition-colors"
                                :class="batchPage === totalBatchPages ? 'border-slate-200 text-slate-300 cursor-not-allowed bg-white' : 'border-slate-300 text-slate-700 hover:bg-slate-100 bg-white cursor-pointer shadow-2xs'">
                            Next &rarr;
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- STEP 2: ITEMIZED BREAKDOWN FOR SELECTED BATCH --}}
        @foreach($orderBatches->concat($archivedOrderBatches)->unique('key') as $batch)
            <div x-show="(viewMode === 'batches' || viewMode === 'archived') && selectedBatchKey === '{{ $batch->key }}'" class="space-y-6" style="display: none;">
                {{-- Back Navigation --}}
                <div class="flex items-center justify-between">
                    <button type="button" @click="selectedBatchKey = null" class="inline-flex items-center gap-2 px-4 py-2.5 bg-red-600 hover:bg-red-700 active:bg-red-800 text-white rounded-lg text-xs font-black uppercase tracking-wider transition-all shadow-md hover:shadow-lg cursor-pointer">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                        <span x-text="viewMode === 'archived' ? '← Back to Archived Batches' : '← Back to Order Batches'">← Back to Order Batches</span>
                    </button>
                    @if($batch->slug)
                        <a href="{{ route('store.show', $batch->slug) }}" target="_blank" class="px-3 py-1.5 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 text-xs font-bold rounded-lg transition-colors inline-flex items-center gap-1.5">
                            View Storefront ↗
                        </a>
                    @endif
                </div>

                {{-- Order Breakdown Table Card --}}
                <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                    <div class="p-5 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                        <h4 class="text-sm font-black uppercase tracking-tight text-slate-900">
                            ORDER BREAKDOWN ({{ $batch->order_count }})
                        </h4>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-slate-600">
                            <thead class="bg-slate-100/70 text-slate-700 text-[11px] font-black uppercase tracking-wider border-b border-slate-200">
                                <tr>
                                    <th class="px-5 py-3.5 whitespace-nowrap">Order / Batch</th>
                                    <th class="px-5 py-3.5 min-w-[160px]">Client / Store</th>
                                    <th class="px-5 py-3.5 text-right whitespace-nowrap">Gross Sales</th>
                                    <th class="px-5 py-3.5 text-right whitespace-nowrap">Manu. Cost</th>
                                    <th class="px-5 py-3.5 text-right whitespace-nowrap">Taxes</th>
                                    <th class="px-5 py-3.5 text-right whitespace-nowrap">Fees</th>
                                    <th class="px-5 py-3.5 text-right whitespace-nowrap">Net Margin</th>
                                    <th class="px-5 py-3.5 text-center whitespace-nowrap">Split %</th>
                                    <th class="px-5 py-3.5 text-right whitespace-nowrap">Your Payout</th>
                                    <th class="px-5 py-3.5 text-center whitespace-nowrap">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr class="hover:bg-slate-50 transition-colors text-xs font-sans">
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <div class="font-bold text-slate-900">
                                            #{{ $batch->orders->first()?->id ?? ($batch->batch_id ? substr($batch->batch_id, 0, 8) : $batch->key) }}
                                        </div>
                                        <div class="text-[10px] text-slate-400 font-sans">
                                            {{ $batch->latest_date ? \Carbon\Carbon::parse($batch->latest_date)->format('M d, Y') : '—' }}
                                        </div>
                                        @if($batch->batch_id)
                                            <div class="text-[9px] text-slate-400 font-sans truncate max-w-[120px]">
                                                Batch: {{ substr($batch->batch_id, 0, 8) }}...
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 font-sans min-w-[160px]">
                                        <div class="font-bold text-slate-900">{{ $batch->store_name }}</div>
                                        <div class="text-[10px] text-slate-500">{{ $batch->coach_name }}</div>
                                    </td>
                                    <td class="px-5 py-4 text-right font-bold text-slate-900 whitespace-nowrap">${{ number_format($batch->gross, 2) }}</td>
                                    <td class="px-5 py-4 text-right font-bold text-slate-700 whitespace-nowrap">${{ number_format($batch->manu_cost, 2) }}</td>
                                    <td class="px-5 py-4 text-right font-bold text-slate-700 whitespace-nowrap">${{ number_format($batch->taxes, 2) }}</td>
                                    <td class="px-5 py-4 text-right font-bold text-slate-700 whitespace-nowrap">${{ number_format($batch->fees, 2) }}</td>
                                    <td class="px-5 py-4 text-right font-bold text-slate-900 whitespace-nowrap">${{ number_format($batch->net_margin, 2) }}</td>
                                    <td class="px-5 py-4 text-center font-bold text-slate-700 whitespace-nowrap">{{ number_format($batch->split_rate, 1) }}%</td>
                                    <td class="px-5 py-4 text-right font-black text-emerald-600 text-sm whitespace-nowrap">${{ number_format($batch->commission, 2) }}</td>
                                    <td class="px-5 py-4 text-center font-sans whitespace-nowrap align-middle">
                                        <span class="inline-flex px-2.5 py-0.5 text-[9px] font-black uppercase tracking-wider rounded-full border
                                            {{ $batch->status === 'paid' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : ($batch->status === 'cleared' ? 'bg-blue-50 text-blue-800 border-blue-200' : 'bg-amber-50 text-amber-800 border-amber-200') }}">
                                            {{ $batch->status }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach

        {{-- OPTIONAL ALL ORDERS FLAT TABLE --}}
        <div x-show="viewMode === 'all_orders'" class="space-y-6" style="display: none;">
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h3 class="text-sm font-black uppercase tracking-wider text-slate-900">All Individual Orders ({{ $orders->count() }})</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Order-by-order calculation reflecting manufacturing, tariffs, fees, and your assigned rate.</p>
                    </div>
                    <div class="flex items-center gap-3 flex-wrap">
                        <div class="relative w-full sm:w-64">
                            <input 
                                type="text" 
                                x-model="financialSearch" 
                                placeholder="Search orders..." 
                                class="w-full bg-white border border-slate-300 rounded-lg pl-9 pr-7 py-1.5 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900 transition-colors shadow-2xs font-sans"
                            >
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            <button 
                                type="button" 
                                x-show="financialSearch" 
                                @click="financialSearch = ''" 
                                class="absolute right-2.5 top-1.5 text-slate-400 hover:text-slate-600 text-xs font-bold leading-none p-0.5"
                                style="display: none;"
                                title="Clear search"
                            >&times;</button>
                        </div>
                        <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 shadow-sm text-xs font-bold">
                            <button type="button" @click="viewMode = 'batches'; selectedBatchKey = null;" class="px-3 py-1 rounded-md transition-colors text-slate-600 hover:text-slate-900 uppercase tracking-wider">
                                Grouped ({{ $orderBatches->count() }})
                            </button>
                            <button type="button" @click="viewMode = 'all_orders'; selectedBatchKey = null;" class="px-3 py-1 rounded-md transition-colors bg-slate-900 text-white font-black uppercase tracking-wider">
                                All ({{ $orders->count() }})
                            </button>
                            <button type="button" @click="viewMode = 'archived'; selectedBatchKey = null;" class="px-3 py-1 rounded-md transition-colors text-slate-600 hover:text-slate-900 uppercase tracking-wider">
                                Archived ({{ $archivedOrders->count() }})
                            </button>
                        </div>
                        <a href="{{ route('rep.ledger.export') }}" class="px-3.5 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-black uppercase tracking-wider rounded-lg transition-colors flex items-center gap-2 shadow-sm whitespace-nowrap">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                            Export CSV
                        </a>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-slate-100/70 text-slate-700 text-[11px] font-black uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3.5">Order</th>
                                <th class="px-4 py-3.5">Client / Store</th>
                                <th class="px-4 py-3.5 text-right">Retail Gross</th>
                                <th class="px-4 py-3.5 text-right">Mfg Wholesale</th>
                                <th class="px-4 py-3.5 text-right">Tariffs & Fees</th>
                                <th class="px-4 py-3.5 text-right">Net Margin</th>
                                <th class="px-4 py-3.5 text-center">Split %</th>
                                <th class="px-4 py-3.5 text-right">Your Payout</th>
                                <th class="px-4 py-3.5 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($orders as $ord)
                                @php
                                    $gross = (float)($ord->subtotal > 0 ? $ord->subtotal : $ord->total_retail_price);
                                    $deductions = (float)($ord->tariff_amount + $ord->fee_deduction + $ord->fundraising_amount);
                                    $appliedRate = (float)($ord->applied_rep_commission_rate ?? $user->getEffectiveCommissionRate());
                                @endphp
                                <tr x-show="(!financialSearch ? isOrderVisible({{ $loop->index }}) : true) && (!financialSearch || '{{ strtolower(addslashes(($ord->order_number ?? '') . ' #' . $ord->id . ' ' . ($ord->user?->organization ?? '') . ' ' . ($ord->user?->name ?? '') . ' ' . ($ord->teamStore?->name ?? 'direct order') . ' ' . $ord->payment_method . ' ' . $ord->commission_status)) }}'.includes(financialSearch.toLowerCase().trim()))" class="hover:bg-slate-50 transition-colors">
                                    <td class="px-4 py-4 font-sans font-bold text-xs text-slate-900">
                                        #{{ $ord->id }}
                                        <div class="text-[10px] text-slate-400">{{ $ord->created_at->format('M d, Y') }}</div>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="font-bold text-slate-800 text-xs">{{ $ord->user?->organization ?? $ord->user?->name ?? '—' }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $ord->teamStore?->name ?? 'Direct Order Batch' }}</div>
                                    </td>
                                    <td class="px-4 py-4 text-right font-semibold text-slate-900">${{ number_format($gross, 2) }}</td>
                                    <td class="px-4 py-4 text-right text-slate-600">-${{ number_format((float)$ord->manufacturing_cost, 2) }}</td>
                                    <td class="px-4 py-4 text-right text-slate-500">-${{ number_format($deductions, 2) }}</td>
                                    <td class="px-4 py-4 text-right font-semibold text-slate-900">${{ number_format((float)$ord->net_margin, 2) }}</td>
                                    <td class="px-4 py-4 text-center font-bold text-primary text-xs">{{ number_format($appliedRate, 1) }}%</td>
                                    <td class="px-4 py-4 text-right font-bold text-emerald-600 text-base">${{ number_format((float)$ord->rep_commission_earned, 2) }}</td>
                                    <td class="px-4 py-4 text-center">
                                        <span class="inline-flex px-2 py-0.5 text-[10px] font-black uppercase tracking-wider rounded-full border
                                            {{ $ord->commission_status === 'paid' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : ($ord->commission_status === 'cleared' ? 'bg-blue-50 text-blue-800 border-blue-200' : 'bg-amber-50 text-amber-800 border-amber-200') }}">
                                            {{ $ord->commission_status ?? 'pending' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-6 py-12 text-center text-slate-500">
                                        No commissionable orders recorded yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Pagination for All Individual Orders --}}
                <div class="px-6 py-4 border-t border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="text-xs text-slate-500 font-sans">
                        Showing <span class="font-bold text-slate-900" x-text="totalOrders > 0 ? (orderPage - 1) * perPage + 1 : 0"></span>
                        to <span class="font-bold text-slate-900" x-text="Math.min(orderPage * perPage, totalOrders)"></span>
                        of <span class="font-bold text-slate-900">{{ $orders->count() }}</span> orders
                    </div>
                    <div class="flex items-center gap-1 font-sans" x-show="totalOrderPages > 1">
                        <button type="button" 
                                @click="if(orderPage > 1) { orderPage--; $el.closest('.bg-white').scrollIntoView({ behavior: 'smooth', block: 'start' }); }"
                                :disabled="orderPage === 1"
                                class="px-2.5 py-1.5 rounded-lg border text-xs font-bold transition-colors"
                                :class="orderPage === 1 ? 'border-slate-200 text-slate-300 cursor-not-allowed bg-white' : 'border-slate-300 text-slate-700 hover:bg-slate-100 bg-white cursor-pointer shadow-2xs'">
                            &larr; Prev
                        </button>
                        <template x-for="(p, i) in getOrderPageNumbers()" :key="i">
                            <span>
                                <template x-if="p === '...'">
                                    <span class="px-2 py-1 text-xs text-slate-400 select-none">...</span>
                                </template>
                                <template x-if="p !== '...'">
                                    <button type="button" 
                                            @click="orderPage = p; $el.closest('.bg-white').scrollIntoView({ behavior: 'smooth', block: 'start' });"
                                            class="min-w-[32px] h-8 px-2 rounded-lg text-xs font-bold transition-all shadow-2xs cursor-pointer"
                                            :class="orderPage === p ? 'bg-slate-900 text-white font-black' : 'bg-white border border-slate-300 text-slate-700 hover:bg-slate-100'"
                                            x-text="p">
                                    </button>
                                </template>
                            </span>
                        </template>
                        <button type="button" 
                                @click="if(orderPage < totalOrderPages) { orderPage++; $el.closest('.bg-white').scrollIntoView({ behavior: 'smooth', block: 'start' }); }"
                                :disabled="orderPage === totalOrderPages"
                                class="px-2.5 py-1.5 rounded-lg border text-xs font-bold transition-colors"
                                :class="orderPage === totalOrderPages ? 'border-slate-200 text-slate-300 cursor-not-allowed bg-white' : 'border-slate-300 text-slate-700 hover:bg-slate-100 bg-white cursor-pointer shadow-2xs'">
                            Next &rarr;
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- ARCHIVED ORDERS & BATCHES VIEW --}}
        <div x-show="viewMode === 'archived' && !selectedBatchKey" class="space-y-6" style="display: none;" x-data="{ archivedSubMode: 'batches' }">
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                                Archived Orders & Past Batches
                            </h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-slate-200 text-slate-700">
                                {{ $archivedOrderBatches->count() }} {{ \Illuminate\Support\Str::plural('Batch', $archivedOrderBatches->count()) }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-slate-200 text-slate-700">
                                {{ $archivedOrders->count() }} {{ \Illuminate\Support\Str::plural('Order', $archivedOrders->count()) }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">
                            Historical orders and batches from unassigned coaches, past seasons, or archived stores preserved for accounting and audit history.
                        </p>
                    </div>
                    <div class="flex items-center gap-3 flex-wrap">
                        <div class="relative w-full sm:w-64">
                            <input 
                                type="text" 
                                x-model="financialSearch" 
                                placeholder="Search archived orders..." 
                                class="w-full bg-white border border-slate-300 rounded-lg pl-9 pr-7 py-1.5 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900 transition-colors shadow-2xs font-sans"
                            >
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            <button 
                                type="button" 
                                x-show="financialSearch" 
                                @click="financialSearch = ''" 
                                class="absolute right-2.5 top-1.5 text-slate-400 hover:text-slate-600 text-xs font-bold leading-none p-0.5"
                                style="display: none;"
                                title="Clear search"
                            >&times;</button>
                        </div>
                        <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 shadow-sm text-xs font-bold">
                            <button type="button" @click="viewMode = 'batches'; selectedBatchKey = null;" class="px-3 py-1 rounded-md transition-colors text-slate-600 hover:text-slate-900 uppercase tracking-wider">
                                Grouped ({{ $orderBatches->count() }})
                            </button>
                            <button type="button" @click="viewMode = 'all_orders'; selectedBatchKey = null;" class="px-3 py-1 rounded-md transition-colors text-slate-600 hover:text-slate-900 uppercase tracking-wider">
                                All ({{ $orders->count() }})
                            </button>
                            <button type="button" @click="viewMode = 'archived'; selectedBatchKey = null;" class="px-3 py-1 rounded-md transition-colors bg-slate-900 text-white font-black uppercase tracking-wider">
                                Archived ({{ $archivedOrders->count() }})
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Sub-toggle within Archived: Batches vs Itemized --}}
                <div class="px-6 py-2.5 bg-slate-100/60 border-b border-slate-200 flex items-center justify-between flex-wrap gap-2 text-xs">
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-slate-500 uppercase tracking-wider text-[11px]">Display Mode:</span>
                        <div class="inline-flex rounded border border-slate-300 bg-white p-0.5 shadow-2xs font-bold">
                            <button type="button" @click="archivedSubMode = 'batches'" class="px-2.5 py-0.5 rounded transition-colors text-[11px]" :class="archivedSubMode === 'batches' ? 'bg-slate-800 text-white' : 'text-slate-600 hover:text-slate-900'">
                                Grouped Batches ({{ $archivedOrderBatches->count() }})
                            </button>
                            <button type="button" @click="archivedSubMode = 'itemized'" class="px-2.5 py-0.5 rounded transition-colors text-[11px]" :class="archivedSubMode === 'itemized' ? 'bg-slate-800 text-white' : 'text-slate-600 hover:text-slate-900'">
                                Itemized Ledger ({{ $archivedOrders->count() }})
                            </button>
                        </div>
                    </div>
                    <div class="text-[11px] text-slate-500">
                        Total Archived Commission: <span class="font-bold text-emerald-600">${{ number_format($archivedOrders->sum(fn($o) => (float)$o->rep_commission_earned), 2) }}</span>
                    </div>
                </div>

                {{-- ARCHIVED BATCHES TABLE --}}
                <div class="overflow-x-auto" x-show="archivedSubMode === 'batches'">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-slate-100/70 text-slate-700 text-[11px] font-black uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3.5 text-center w-16">#</th>
                                <th class="px-6 py-3.5">Store / Event</th>
                                <th class="px-6 py-3.5">Coach / Organization</th>
                                <th class="px-6 py-3.5 text-center">Orders</th>
                                <th class="px-6 py-3.5">Order Type</th>
                                <th class="px-6 py-3.5">Payment</th>
                                <th class="px-6 py-3.5 text-right">Commission</th>
                                <th class="px-6 py-3.5 text-center">Status</th>
                                <th class="px-6 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($archivedOrderBatches as $batch)
                                <tr 
                                    @click="selectedBatchKey = '{{ $batch->key }}'" 
                                    class="hover:bg-slate-50 transition-colors cursor-pointer group bg-slate-50/30"
                                    x-show="(!financialSearch ? isArchivedBatchVisible({{ $loop->index }}) : true) && (!financialSearch || '{{ strtolower(addslashes($batch->store_name . ' ' . $batch->coach_name . ' ' . $batch->organization . ' ' . $batch->payment_method . ' ' . ($batch->is_direct ? 'direct' : 'master') . ' ' . $batch->slug . ' ' . $batch->batch_id)) }}'.includes(financialSearch.toLowerCase().trim()))"
                                >
                                    <td class="px-4 py-4 text-center">
                                        <span class="w-8 h-7 rounded bg-white border border-slate-300 flex items-center justify-center text-slate-600 font-bold text-xs mx-auto shadow-2xs">
                                            {{ $loop->iteration }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="font-bold text-slate-900 group-hover:text-primary transition-colors text-sm">
                                            {{ $batch->store_name }}
                                        </div>
                                        @if($batch->slug)
                                            <div class="text-[11px] text-slate-400 font-sans">Slug: {{ $batch->slug }}</div>
                                        @elseif($batch->batch_id)
                                            <div class="text-[10px] text-slate-400 font-sans">Batch: {{ substr($batch->batch_id, 0, 12) }}...</div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="font-bold text-slate-900 text-sm">{{ $batch->coach_name }}</div>
                                        <div class="text-xs text-slate-500">{{ $batch->organization }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="inline-flex items-center px-3 py-1 text-xs font-bold font-sans rounded-full bg-slate-100 text-slate-700 border border-slate-200">
                                            {{ $batch->order_count }} {{ \Illuminate\Support\Str::plural('order', $batch->order_count) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        @if($batch->is_direct)
                                            <span class="inline-flex items-center px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wider rounded border bg-purple-50 text-purple-700 border-purple-200">
                                                DIRECT
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wider rounded border bg-blue-50 text-blue-700 border-blue-200">
                                                MASTER
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                            {{ $batch->payment_method }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="font-bold text-emerald-600 text-sm">
                                            ${{ number_format($batch->commission, 2) }}
                                        </div>
                                        <div class="text-[10px] text-slate-400">
                                            Gross: ${{ number_format($batch->gross, 2) }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="inline-flex px-2 py-0.5 text-[9px] font-black uppercase tracking-wider rounded-full border bg-slate-100 text-slate-600 border-slate-300">
                                            Archived
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right" @click.stop>
                                        <div class="flex items-center justify-end gap-1.5">
                                            <button type="button" @click="selectedBatchKey = '{{ $batch->key }}'" class="px-2.5 py-1 bg-slate-900 hover:bg-slate-800 text-white rounded text-[11px] font-bold uppercase tracking-wider transition-colors shadow-2xs whitespace-nowrap">
                                                View Batch →
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-6 py-12 text-center text-slate-400 font-sans">
                                        <div class="w-10 h-10 mx-auto rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mb-2">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                                        </div>
                                        No archived order batches recorded.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                    {{-- Pagination for Archived Batches --}}
                    <div class="px-6 py-4 border-t border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="text-xs text-slate-500 font-sans">
                            Showing <span class="font-bold text-slate-900" x-text="totalArchivedBatches > 0 ? (archivedBatchPage - 1) * perPage + 1 : 0"></span>
                            to <span class="font-bold text-slate-900" x-text="Math.min(archivedBatchPage * perPage, totalArchivedBatches)"></span>
                            of <span class="font-bold text-slate-900">{{ $archivedOrderBatches->count() }}</span> batches
                        </div>
                        <div class="flex items-center gap-1 font-sans" x-show="totalArchivedBatchPages > 1">
                            <button type="button" 
                                    @click="if(archivedBatchPage > 1) { archivedBatchPage--; $el.closest('.bg-white').scrollIntoView({ behavior: 'smooth', block: 'start' }); }"
                                    :disabled="archivedBatchPage === 1"
                                    class="px-2.5 py-1.5 rounded-lg border text-xs font-bold transition-colors"
                                    :class="archivedBatchPage === 1 ? 'border-slate-200 text-slate-300 cursor-not-allowed bg-white' : 'border-slate-300 text-slate-700 hover:bg-slate-100 bg-white cursor-pointer shadow-2xs'">
                                &larr; Prev
                            </button>
                            <template x-for="(p, i) in getArchivedBatchPageNumbers()" :key="i">
                                <span>
                                    <template x-if="p === '...'">
                                        <span class="px-2 py-1 text-xs text-slate-400 select-none">...</span>
                                    </template>
                                    <template x-if="p !== '...'">
                                        <button type="button" 
                                                @click="archivedBatchPage = p; $el.closest('.bg-white').scrollIntoView({ behavior: 'smooth', block: 'start' });"
                                                class="min-w-[32px] h-8 px-2 rounded-lg text-xs font-bold transition-all shadow-2xs cursor-pointer"
                                                :class="archivedBatchPage === p ? 'bg-slate-900 text-white font-black' : 'bg-white border border-slate-300 text-slate-700 hover:bg-slate-100'"
                                                x-text="p">
                                        </button>
                                    </template>
                                </span>
                            </template>
                            <button type="button" 
                                    @click="if(archivedBatchPage < totalArchivedBatchPages) { archivedBatchPage++; $el.closest('.bg-white').scrollIntoView({ behavior: 'smooth', block: 'start' }); }"
                                    :disabled="archivedBatchPage === totalArchivedBatchPages"
                                    class="px-2.5 py-1.5 rounded-lg border text-xs font-bold transition-colors"
                                    :class="archivedBatchPage === totalArchivedBatchPages ? 'border-slate-200 text-slate-300 cursor-not-allowed bg-white' : 'border-slate-300 text-slate-700 hover:bg-slate-100 bg-white cursor-pointer shadow-2xs'">
                                Next &rarr;
                            </button>
                        </div>
                    </div>
                </div>

                {{-- ARCHIVED ITEMIZED LEDGER TABLE --}}
                <div class="overflow-x-auto" x-show="archivedSubMode === 'itemized'" style="display: none;">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-slate-100/70 text-slate-700 text-[11px] font-black uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3.5">Order</th>
                                <th class="px-4 py-3.5">Client / Store</th>
                                <th class="px-4 py-3.5 text-right">Retail Gross</th>
                                <th class="px-4 py-3.5 text-right">Mfg Wholesale</th>
                                <th class="px-4 py-3.5 text-right">Tariffs & Fees</th>
                                <th class="px-4 py-3.5 text-right">Net Margin</th>
                                <th class="px-4 py-3.5 text-center">Split %</th>
                                <th class="px-4 py-3.5 text-right">Your Payout</th>
                                <th class="px-4 py-3.5 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($archivedOrders as $ord)
                                @php
                                    $gross = (float)($ord->subtotal > 0 ? $ord->subtotal : $ord->total_retail_price);
                                    $deductions = (float)($ord->tariff_amount + $ord->fee_deduction + $ord->fundraising_amount);
                                    $appliedRate = (float)($ord->applied_rep_commission_rate ?? $user->getEffectiveCommissionRate());
                                @endphp
                                <tr x-show="(!financialSearch ? isArchivedOrderVisible({{ $loop->index }}) : true) && (!financialSearch || '{{ strtolower(addslashes(($ord->order_number ?? '') . ' #' . $ord->id . ' ' . ($ord->user?->organization ?? '') . ' ' . ($ord->user?->name ?? '') . ' ' . ($ord->teamStore?->name ?? 'direct order') . ' ' . $ord->payment_method . ' ' . $ord->commission_status)) }}'.includes(financialSearch.toLowerCase().trim()))" class="hover:bg-slate-50 transition-colors bg-slate-50/20">
                                    <td class="px-4 py-4 font-sans font-bold text-xs text-slate-900">
                                        #{{ $ord->id }}
                                        <div class="text-[10px] text-slate-400">{{ $ord->created_at?->format('M d, Y') ?? '—' }}</div>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="font-bold text-slate-800 text-xs">{{ $ord->user?->organization ?? $ord->user?->name ?? '—' }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $ord->teamStore?->name ?? 'Direct Order Batch' }}</div>
                                    </td>
                                    <td class="px-4 py-4 text-right font-semibold text-slate-900">${{ number_format($gross, 2) }}</td>
                                    <td class="px-4 py-4 text-right text-slate-600">-${{ number_format((float)$ord->manufacturing_cost, 2) }}</td>
                                    <td class="px-4 py-4 text-right text-slate-500">-${{ number_format($deductions, 2) }}</td>
                                    <td class="px-4 py-4 text-right font-semibold text-slate-900">${{ number_format((float)$ord->net_margin, 2) }}</td>
                                    <td class="px-4 py-4 text-center font-bold text-primary text-xs">{{ number_format($appliedRate, 1) }}%</td>
                                    <td class="px-4 py-4 text-right font-bold text-emerald-600 text-base">${{ number_format((float)$ord->rep_commission_earned, 2) }}</td>
                                    <td class="px-4 py-4 text-center">
                                        <span class="inline-flex px-2 py-0.5 text-[9px] font-black uppercase tracking-wider rounded-full border bg-slate-100 text-slate-600 border-slate-300">
                                            Archived
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-6 py-12 text-center text-slate-400 font-sans">
                                        <div class="w-10 h-10 mx-auto rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mb-2">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                                        </div>
                                        No archived orders recorded.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                    {{-- Pagination for Archived Individual Orders --}}
                    <div class="px-6 py-4 border-t border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="text-xs text-slate-500 font-sans">
                            Showing <span class="font-bold text-slate-900" x-text="totalArchivedOrders > 0 ? (archivedOrderPage - 1) * perPage + 1 : 0"></span>
                            to <span class="font-bold text-slate-900" x-text="Math.min(archivedOrderPage * perPage, totalArchivedOrders)"></span>
                            of <span class="font-bold text-slate-900">{{ $archivedOrders->count() }}</span> orders
                        </div>
                        <div class="flex items-center gap-1 font-sans" x-show="totalArchivedOrderPages > 1">
                            <button type="button" 
                                    @click="if(archivedOrderPage > 1) { archivedOrderPage--; $el.closest('.bg-white').scrollIntoView({ behavior: 'smooth', block: 'start' }); }"
                                    :disabled="archivedOrderPage === 1"
                                    class="px-2.5 py-1.5 rounded-lg border text-xs font-bold transition-colors"
                                    :class="archivedOrderPage === 1 ? 'border-slate-200 text-slate-300 cursor-not-allowed bg-white' : 'border-slate-300 text-slate-700 hover:bg-slate-100 bg-white cursor-pointer shadow-2xs'">
                                &larr; Prev
                            </button>
                            <template x-for="(p, i) in getArchivedOrderPageNumbers()" :key="i">
                                <span>
                                    <template x-if="p === '...'">
                                        <span class="px-2 py-1 text-xs text-slate-400 select-none">...</span>
                                    </template>
                                    <template x-if="p !== '...'">
                                        <button type="button" 
                                                @click="archivedOrderPage = p; $el.closest('.bg-white').scrollIntoView({ behavior: 'smooth', block: 'start' });"
                                                class="min-w-[32px] h-8 px-2 rounded-lg text-xs font-bold transition-all shadow-2xs cursor-pointer"
                                                :class="archivedOrderPage === p ? 'bg-slate-900 text-white font-black' : 'bg-white border border-slate-300 text-slate-700 hover:bg-slate-100'"
                                                x-text="p">
                                        </button>
                                    </template>
                                </span>
                            </template>
                            <button type="button" 
                                    @click="if(archivedOrderPage < totalArchivedOrderPages) { archivedOrderPage++; $el.closest('.bg-white').scrollIntoView({ behavior: 'smooth', block: 'start' }); }"
                                    :disabled="archivedOrderPage === totalArchivedOrderPages"
                                    class="px-2.5 py-1.5 rounded-lg border text-xs font-bold transition-colors"
                                    :class="archivedOrderPage === totalArchivedOrderPages ? 'border-slate-200 text-slate-300 cursor-not-allowed bg-white' : 'border-slate-300 text-slate-700 hover:bg-slate-100 bg-white cursor-pointer shadow-2xs'">
                                Next &rarr;
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 4: DESIGN CATALOG & COLLECTIONS -->
    <div x-show="activeTab === 'catalog'" class="space-y-6" style="display: none;">
        @include('partials.design_catalog_tab')
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        initRepDashboardDragSort();
    });

    function initRepDashboardDragSort() {
        const repId = '{{ auth()->id() }}';

        // 1. Assigned Coaches Table Drag & Drop
        const coachTbody = document.getElementById('rep-coach-table-body');
        if (coachTbody) {
            const savedCoachOrder = localStorage.getItem('tca_rep_' + repId + '_coach_sort');
            if (savedCoachOrder) {
                try {
                    const ids = JSON.parse(savedCoachOrder);
                    const rows = Array.from(coachTbody.querySelectorAll('tr.coach-row'));
                    const rowMap = new Map(rows.map(r => [String(r.dataset.id), r]));
                    ids.forEach(id => {
                        const r = rowMap.get(String(id));
                        if (r) coachTbody.appendChild(r);
                    });
                    Array.from(coachTbody.querySelectorAll('tr.coach-row')).forEach((r, idx) => {
                        r.dataset.sort = idx + 1;
                        const badge = r.querySelector('.row-sort-badge');
                        if (badge) badge.textContent = idx + 1;
                    });
                } catch (e) {
                    console.error('Error applying coach sort:', e);
                }
            }

            if (window.Sortable) {
                new Sortable(coachTbody, {
                    animation: 150,
                    handle: '.drag-handle',
                    draggable: 'tr.coach-row',
                    ghostClass: 'bg-slate-100',
                    chosenClass: 'bg-slate-50',
                    onEnd: function() {
                        const rows = Array.from(coachTbody.querySelectorAll('tr.coach-row'));
                        const ids = [];
                        rows.forEach((r, idx) => {
                            const newSort = idx + 1;
                            r.dataset.sort = newSort;
                            const badge = r.querySelector('.row-sort-badge');
                            if (badge) badge.textContent = newSort;
                            if (r.dataset.id) ids.push(r.dataset.id);
                        });
                        localStorage.setItem('tca_rep_' + repId + '_coach_sort', JSON.stringify(ids));
                    }
                });
            }
        }

        // 2. Team Stores Table Drag & Drop
        const storeTbody = document.getElementById('rep-store-table-body');
        if (storeTbody) {
            const savedStoreOrder = localStorage.getItem('tca_rep_' + repId + '_store_sort');
            if (savedStoreOrder) {
                try {
                    const ids = JSON.parse(savedStoreOrder);
                    const rows = Array.from(storeTbody.querySelectorAll('tr.store-row'));
                    const rowMap = new Map(rows.map(r => [String(r.dataset.id), r]));
                    ids.forEach(id => {
                        const r = rowMap.get(String(id));
                        if (r) storeTbody.appendChild(r);
                    });
                    Array.from(storeTbody.querySelectorAll('tr.store-row')).forEach((r, idx) => {
                        r.dataset.sort = idx + 1;
                        const badge = r.querySelector('.row-sort-badge');
                        if (badge) badge.textContent = idx + 1;
                    });
                } catch (e) {
                    console.error('Error applying store sort:', e);
                }
            }

            if (window.Sortable) {
                new Sortable(storeTbody, {
                    animation: 150,
                    handle: '.drag-handle',
                    draggable: 'tr.store-row',
                    ghostClass: 'bg-slate-100',
                    chosenClass: 'bg-slate-50',
                    onEnd: function() {
                        const rows = Array.from(storeTbody.querySelectorAll('tr.store-row'));
                        const ids = [];
                        rows.forEach((r, idx) => {
                            const newSort = idx + 1;
                            r.dataset.sort = newSort;
                            const badge = r.querySelector('.row-sort-badge');
                            if (badge) badge.textContent = newSort;
                            if (r.dataset.id) ids.push(r.dataset.id);
                        });
                        localStorage.setItem('tca_rep_' + repId + '_store_sort', JSON.stringify(ids));
                    }
                });
            }
        }
    }
</script>
@endsection
