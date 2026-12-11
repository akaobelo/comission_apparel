@extends('layouts.app')
@section('title', 'Coach Portal | The Commission Apparel')
@section('content')
<div class="max-w-[1400px] mx-auto px-6 pb-8" style="padding-top: clamp(2rem, 10vw, 7rem);">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8">
        <div class="flex items-center gap-5">
            {{-- Profile Logo / Uploader --}}
            <div x-data="{ openLogoModal: false }" class="relative">
                <button @click="openLogoModal = true" class="w-16 h-16 rounded-full bg-slate-100 border-2 border-slate-200 flex items-center justify-center overflow-hidden hover:border-primary transition-colors group relative shadow-sm">
                    @if($user->logo_path)
                        <img src="{{ Str::startsWith($user->logo_path, 'http') ? $user->logo_path : asset('storage/' . $user->logo_path) }}" alt="Logo" class="w-full h-full object-cover">
                    @else
                        <span class="text-xl font-black text-slate-400 group-hover:text-primary transition-colors">{{ substr($user->organization ?? $user->name, 0, 1) }}</span>
                    @endif
                    <div class="absolute inset-0 bg-black/50 hidden group-hover:flex items-center justify-center">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </div>
                </button>

                <!-- Modal -->
                <div x-show="openLogoModal" class="fixed inset-0 z-[100] flex items-center justify-center bg-black/50 backdrop-blur-sm p-4 overflow-y-auto" x-cloak>
                    <div @click.away="openLogoModal = false" class="bg-white rounded-2xl shadow-xl w-full max-w-md max-h-[90vh] overflow-y-auto p-6 animate-slide-up mx-auto my-auto">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-black uppercase text-slate-900">Update Organization Logo</h3>
                            <button @click="openLogoModal = false" class="text-slate-400 hover:text-red-500"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
                        </div>
                        <form action="{{ route('coach.profile.logo') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Upload New Logo</label>
                                <input type="file" name="logo" accept="image/jpeg,image/png,image/webp" required class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 cursor-pointer">
                                <div class="mt-4 p-3 bg-blue-50 border border-blue-200 rounded-lg flex gap-3 text-left">
                                    <svg class="w-5 h-5 text-blue-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <div class="text-xs text-blue-800">
                                        <strong class="block uppercase tracking-wider mb-1">Display Note</strong>
                                        Your logo will be displayed in a circular frame. For best results, use a <strong>square PNG with a transparent background</strong>. Max size: 5MB.
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary w-full py-3 uppercase tracking-widest text-xs font-bold shadow-md">Upload & Save</button>
                        </form>
                    </div>
                </div>
            </div>

            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 bg-primary/10 border border-primary/20 text-primary text-xs font-bold uppercase tracking-widest rounded-full mb-2">
                    Coach Portal
                </div>
                <h1 class="text-3xl font-black uppercase text-slate-900">Welcome, {{ $user->name }}</h1>
                <p class="text-slate-600 text-sm mt-1">{{ $store ? $store->name : $user->organization }} · {{ ($store && $store->sport) ? $store->sport : $user->sport }}</p>
            </div>
        </div>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-outline bg-secondary py-2 px-4 text-xs uppercase tracking-wider text-white">Sign Out</button>
        </form>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="mb-6 p-4 rounded-xl bg-green-50 border border-green-200 text-green-700 font-bold flex items-center gap-3">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 font-bold flex items-center gap-3">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            {{ session('error') }}
        </div>
    @endif


    @php
        $totalAthletes = $store ? $store->parentOrders->count() : 0;
        $isLocked = $store && $store->status === 'submitted_to_admin';
    @endphp

    <div x-data="{ 
        activeCoachTab: '{{ session('activeCoachTab', '') }}' || new URLSearchParams(window.location.search).get('tab') || localStorage.getItem('coachDashboardTab') || 'overview',
        openCreateStoreModal: false
    }" x-init="$watch('activeCoachTab', val => localStorage.setItem('coachDashboardTab', val))" class="space-y-6">

        {{-- ════ MULTI-STORE SWITCHER BAR ════ --}}
        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-4 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full {{ $store && $store->status === 'approved' ? 'bg-green-500 animate-pulse' : ($store && $store->status === 'pending' ? 'bg-amber-500' : 'bg-slate-400') }}"></span>
                    <span class="text-xs font-black uppercase tracking-wider text-slate-500">Active Store:</span>
                </div>

                @if(isset($stores) && $stores->isNotEmpty())
                <div class="relative" x-data="{ openStoreDropdown: false }">
                    <button @click="openStoreDropdown = !openStoreDropdown" @click.away="openStoreDropdown = false" type="button" class="inline-flex items-center gap-2 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 border border-slate-300 rounded-lg text-slate-900 font-black text-sm uppercase tracking-wide transition-colors">
                        <span>{{ $store ? $store->name : 'Select a Store' }}</span>
                        @if($store)
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded {{ $store->status === 'approved' ? 'bg-green-100 text-green-700' : ($store->status === 'pending' ? 'bg-amber-100 text-amber-700' : 'bg-slate-200 text-slate-600') }}">
                                {{ ucfirst(str_replace('_', ' ', $store->status)) }}
                            </span>
                        @endif
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>

                    <div x-show="openStoreDropdown" x-cloak class="absolute left-0 mt-2 w-80 bg-white border border-slate-200 rounded-xl shadow-xl z-50 py-2 divide-y divide-slate-100 animate-slide-up">
                        <div class="px-3 py-1.5 text-[10px] font-black uppercase tracking-widest text-slate-400">Your Stores ({{ $stores->count() }})</div>
                        <div class="max-h-64 overflow-y-auto">
                            @foreach($stores as $s)
                            <a href="{{ route('coach.dashboard', ['store_id' => $s->id]) }}" class="flex items-center justify-between px-3 py-2.5 hover:bg-slate-50 transition-colors {{ $store && $store->id === $s->id ? 'bg-primary/5 font-bold text-primary' : 'text-slate-700' }}">
                                <div class="truncate mr-2">
                                    <div class="text-xs font-bold truncate">{{ $s->name }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $s->items->count() }} items · {{ $s->parentOrders->count() }} orders</div>
                                </div>
                                <span class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded {{ $s->status === 'approved' ? 'bg-green-100 text-green-700' : ($s->status === 'pending' ? 'bg-amber-100 text-amber-700' : 'bg-slate-200 text-slate-600') }}">
                                    {{ $s->status }}
                                </span>
                            </a>
                            @endforeach
                        </div>
                    </div>
                </div>
                @else
                <span class="text-xs font-bold text-slate-600">No stores created yet</span>
                @endif

                {{-- Hover / Click Vanishing Guide for Multiple Stores --}}
                <div class="relative inline-block" x-data="{ openGuide: false }">
                    <button 
                        @mouseenter="openGuide = true" 
                        @mouseleave="openGuide = false" 
                        @click="openGuide = !openGuide" 
                        @click.away="openGuide = false"
                        type="button" 
                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-bold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 border border-slate-300/80 transition-all cursor-pointer focus:outline-none"
                        aria-label="Managing Multiple Stores Guide"
                    >
                        <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Store Guide</span>
                        <svg class="w-3 h-3 text-slate-400 transition-transform duration-200" :class="{ 'rotate-180': openGuide }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    {{-- Popover Card (Vanishes when mouse leaves or when clicked outside) --}}
                    <div 
                        x-show="openGuide" 
                        @mouseenter="openGuide = true" 
                        @mouseleave="openGuide = false" 
                        x-cloak
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                        x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                        class="absolute left-0 mt-2 bg-white border border-slate-200 rounded-2xl shadow-2xl z-50 p-5 text-left pointer-events-auto"
                        style="width: min(680px, 92vw); max-width: 680px;"
                    >
                        <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-100">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold text-sm flex-shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                    </svg>
                                </div>
                                <div>
                                    <h4 class="text-xs font-black uppercase tracking-wider text-slate-900">Managing Multiple Stores</h4>
                                    <p class="text-[11px] text-slate-500">How storefront management works for your organization</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 bg-slate-100 px-2.5 py-1 rounded-full">Guide</span>
                                <button @click.stop="openGuide = false" type="button" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100 transition-colors" aria-label="Close Guide">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                        </div>

                        <div class="space-y-3.5 text-xs leading-relaxed text-slate-600">
                            <p class="text-slate-700">
                                As an Admin, you can manage multiple stores under one profile. This keeps each team or organization organized without overcrowding a single storefront.
                            </p>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
                                {{-- Example Box --}}
                                <div class="p-3 bg-slate-50 border border-slate-200/80 rounded-xl space-y-1 flex flex-col justify-start">
                                    <div class="text-[11px] font-bold text-slate-800 uppercase tracking-wide flex items-center gap-1.5 mb-1">
                                        <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                        </svg>
                                        Example
                                    </div>
                                    <p class="text-[11px] text-slate-600 leading-normal">
                                        A high school can maintain one primary account while creating separate stores for each program, such as <strong>Evans HS Football</strong>, <strong>Evans HS Basketball</strong>, and <strong>Evans HS Track &amp; Field</strong>.
                                    </p>
                                </div>

                                {{-- Steps Box --}}
                                <div class="p-3 bg-slate-50 border border-slate-200/80 rounded-xl space-y-2 flex flex-col justify-center">
                                    <div class="flex items-start gap-2">
                                        <span class="w-4 h-4 rounded-full bg-primary/10 text-primary flex items-center justify-center font-bold text-[10px] flex-shrink-0 mt-0.5">1</span>
                                        <span class="text-[11px] leading-snug text-slate-600">Click <strong class="text-slate-800">"Add Another Store"</strong> to request a new store. Reviewed and approved by The Commission Apparel.</span>
                                    </div>
                                    <div class="flex items-start gap-2">
                                        <span class="w-4 h-4 rounded-full bg-primary/10 text-primary flex items-center justify-center font-bold text-[10px] flex-shrink-0 mt-0.5">2</span>
                                        <span class="text-[11px] leading-snug text-slate-600">Once approved, easily switch between stores using the dropdown arrow next to <strong class="text-slate-800">"Approved"</strong> above.</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <button type="button" @click="openCreateStoreModal = true" class="btn btn-primary inline-flex items-center gap-2 px-4 py-2 text-xs font-black uppercase tracking-wider bg-[#cd202c] hover:bg-[#a11825] text-white rounded-lg shadow-sm transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Add Another Store
                </button>
            </div>
        </div>

        {{-- ════ MODAL: ADD ANOTHER STORE ════ --}}
        <div x-show="openCreateStoreModal" class="fixed inset-0 z-[100] flex items-center justify-center bg-black/60 backdrop-blur-sm p-4 overflow-y-auto" x-cloak>
            <div @click.away="openCreateStoreModal = false" class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto animate-slide-up my-auto">
                <div class="p-6 bg-slate-900 text-white flex justify-between items-center">
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-widest text-secondary">New Storefront</span>
                        <h3 class="text-lg font-black uppercase">Create Another Team Store</h3>
                    </div>
                    <button @click="openCreateStoreModal = false" class="text-slate-400 hover:text-white transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                
                <form action="{{ route('coach.store.create') }}" method="POST" class="p-6 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Official Store / Sport Name <span class="text-red-500">*</span></label>
                        <input type="text" name="name" required placeholder="e.g. {{ $user->organization }} - Cheer" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-900 focus:border-primary focus:bg-white focus:outline-none shadow-sm">
                        <p class="text-[11px] text-slate-500 mt-1">Example: <em>{{ $user->organization }} - Cheer</em>, <em>{{ $user->organization }} - Track & Field</em>, etc.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Sport / Category <span class="text-red-500">*</span></label>
                        <select name="sport" required class="w-full bg-slate-50 border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-900 focus:border-primary focus:bg-white focus:outline-none shadow-sm">
                            <option value="">-- Select Sport or Category --</option>
                            @foreach(config('sports.categories') as $cat)
                                <option value="{{ $cat }}" {{ (old('sport') ?? $user->sport) === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-slate-500 mt-1">Select the sport/category for this specific store (e.g. Cheer, Track & Field, Basketball).</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Coach Contact Number</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="e.g. (813) 220-4409" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-900 focus:border-primary focus:bg-white focus:outline-none shadow-sm">
                        <p class="text-[11px] text-slate-500 mt-1">Direct phone number our production team can reach you at regarding mockups and store approval.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Description & Parent Instructions (Optional)</label>
                        <textarea name="description" rows="3" placeholder="e.g. Payment details, production turnaround time, delivery or pickup instructions..." class="w-full bg-slate-50 border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-900 focus:border-primary focus:bg-white focus:outline-none shadow-sm"></textarea>
                    </div>

                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-lg flex items-start gap-2.5 text-left">
                        <svg class="w-4 h-4 text-primary flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <p class="text-xs text-slate-600">
                            This store will be linked to your <strong>{{ $user->organization }}</strong> profile and inherit your school logo. You will be able to set up individual items, rosters, and order deadlines for this sport.
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <button type="button" @click="openCreateStoreModal = false" class="px-4 py-2 text-xs font-bold uppercase tracking-wider text-slate-600 hover:text-slate-900">Cancel</button>
                        <button type="submit" class="btn btn-primary px-5 py-2.5 text-xs font-bold uppercase tracking-wider bg-[#cd202c] hover:bg-[#a11825] text-white rounded-lg shadow-sm">Create Store</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-2 inline-flex gap-2">
            <button
                type="button"
                @click="activeCoachTab = 'create_order'"
                class="px-4 py-2 text-xs font-bold uppercase tracking-wider rounded-lg transition-colors"
                :class="activeCoachTab === 'create_order' ? 'bg-secondary text-white' : 'text-slate-600 hover:bg-[#a11825]'"
            >
                Create An Order
            </button>
            <button
                type="button"
                @click="activeCoachTab = 'overview'"
                class="px-4 py-2 text-xs font-bold uppercase tracking-wider rounded-lg transition-colors"
                :class="activeCoachTab === 'overview' ? 'bg-secondary text-white' : 'text-slate-600 hover:bg-[#a11825]'"
            >
                Store Overview
            </button>
            @if($store && in_array($store->status, ['approved', 'submitted_to_admin']))
            <button
                type="button"
                @click="activeCoachTab = 'sales'"
                class="px-4 py-2 text-xs font-bold uppercase tracking-wider rounded-lg transition-colors"
                :class="activeCoachTab === 'sales' ? 'bg-secondary text-white' : 'text-slate-600 hover:bg-[#a11825]'"
            >
                Sales
            </button>
            @endif
            <button
                type="button"
                @click="activeCoachTab = 'order_status'"
                class="px-4 py-2 text-xs font-bold uppercase tracking-wider rounded-lg transition-colors"
                :class="activeCoachTab === 'order_status' ? 'bg-secondary text-white' : 'text-slate-600 hover:bg-[#a11825]'"
            >
                Order Status
            </button>
        </div>

        {{-- ════ CREATE AN ORDER TAB ════ --}}
        <div x-show="activeCoachTab === 'create_order'" x-cloak class="grid grid-cols-1 xl:grid-cols-[1fr_380px] gap-8">
            <div class="space-y-6">
                <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                    <div class="p-6 border-b border-slate-200 bg-slate-50 flex items-center gap-4">
                        <div class="w-12 h-12 bg-white rounded-lg border border-slate-200 flex items-center justify-center flex-shrink-0 shadow-sm">
                            <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                        </div>
                        <div>
                            <h2 class="text-xl font-black uppercase tracking-tight text-slate-900">Direct Order Builder</h2>
                            <p class="text-sm text-slate-600 mt-1">Place direct orders for your organization without requiring a public team store.</p>
                        </div>
                    </div>

                    <div class="p-6" x-data="{ orderMode: localStorage.getItem('coachOrderMode') || 'person' }" x-init="$watch('orderMode', val => localStorage.setItem('coachOrderMode', val))">
                        <div class="flex gap-4 mb-6">
                            <button type="button" @click="orderMode = 'person'" class="flex-1 py-2 px-3 rounded-lg border-2 transition-all font-bold text-xs uppercase tracking-wider text-center" :class="orderMode === 'person' ? 'border-primary bg-primary/5 text-primary' : 'border-slate-200 text-slate-500 hover:border-slate-300'">
                                Order by Person(s)
                            </button>
                            <button type="button" @click="orderMode = 'item'" class="flex-1 py-2 px-3 rounded-lg border-2 transition-all font-bold text-xs uppercase tracking-wider text-center" :class="orderMode === 'item' ? 'border-primary bg-primary/5 text-primary' : 'border-slate-200 text-slate-500 hover:border-slate-300'">
                                Order by Item(s)
                            </button>
                        </div>

                        <form action="{{ route('coach.direct-order.submit') }}" method="POST">
                            @csrf
                            <input type="hidden" name="order_type" x-model="orderMode">

                            {{-- By Person Fields --}}
                            <div x-show="orderMode === 'person'" class="space-y-4 mb-8 p-5 bg-slate-50 rounded-xl border border-slate-200">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Athlete Details</h3>
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">First Name</label>
                                        <input type="text" name="athlete_first_name" class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Last Name</label>
                                        <input type="text" name="athlete_last_name" class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">

                                    <div>
                                        <label class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Jersey # (Opt)</label>
                                        <input type="text" name="jersey_number" class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Jersey Name (Opt)</label>
                                        <input type="text" name="jersey_name" class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Name on Backpack</label>
                                        <input type="text" name="backpack_name" class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                                    </div>
                                </div>
                            </div>

                            {{-- By Item Fields (Bulk) --}}
                            <div x-show="orderMode === 'item'" class="space-y-4 mb-8 p-5 bg-slate-50 rounded-xl border border-slate-200">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Bulk Order Details</h3>
                                <div class="bg-blue-50 border border-blue-200 text-blue-800 text-sm p-4 rounded-lg">
                                    <p class="font-bold mb-1">Bulk Order Mode</p>
                                    <p>Select the items below and enter the desired quantities and sizes. This will be added to your draft as a bulk entry.</p>
                                </div>

                            </div>

                            <div x-data="{ search: '', isExpanded: localStorage.getItem('coachAssignedItemsExpanded') ? localStorage.getItem('coachAssignedItemsExpanded') === 'true' : true }" x-init="$watch('isExpanded', val => localStorage.setItem('coachAssignedItemsExpanded', val))" class="mb-6">
                                <button type="button" @click="isExpanded = !isExpanded" class="w-full flex items-center justify-between px-4 py-3 bg-slate-100 hover:bg-slate-200 transition-colors rounded-t-xl border border-slate-200">
                                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Select Assigned Items <span class="bg-slate-300 text-slate-800 px-2 py-0.5 rounded-full ml-2">{{ $assignedDesigns->count() }}</span></h3>
                                    <svg class="w-5 h-5 text-slate-500 transition-transform" :class="isExpanded ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>

                                <div x-show="isExpanded" x-collapse class="border-x border-b border-slate-200 rounded-b-xl p-4 bg-white">
                                    @if($assignedDesigns->count() > 0)
                                    <div class="mb-4">
                                        <div class="relative">
                                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                            </div>
                                            <input type="text" x-model="search" placeholder="Search assigned items..." class="w-full bg-slate-50 border border-slate-300 rounded-lg pl-10 pr-3 py-2 text-sm focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                                        </div>
                                    </div>
                                    @endif

                                    <div class="space-y-6 max-h-[500px] overflow-y-auto pr-2">
                                        @php
                                            $packageDesigns = $assignedDesigns->filter->isPackage();
                                            $individualDesigns = $assignedDesigns->reject->isPackage();
                                        @endphp

                                        @foreach([
                                            ['title' => 'Packages', 'items' => $packageDesigns],
                                            ['title' => 'Individual Items', 'items' => $individualDesigns]
                                        ] as $group)
                                            @if($group['items']->isNotEmpty())
                                                <div>
                                                    <h4 class="text-[10px] font-black uppercase tracking-wider text-white mb-3 bg-black p-2 rounded">{{ $group['title'] }}</h4>
                                                    <div class="space-y-3">
                                                        @foreach($group['items']->sortByDesc('id') as $design)
                                                            @php
                                                                $sizedTypes = \App\Models\DesignCatalog::sizedTypes();
                                                                $types = $design->expanded_types;
                                                                $sizedComponents = array_values(array_intersect($types, $sizedTypes));
                                                                $nonSizedComponents = array_values(array_filter(array_diff($types, $sizedTypes), fn($t) => !str_contains($t, 'package')));
                                                                $hasSizes = count($sizedComponents) > 0;
                                                                $isPackage = $design->isPackage();
                                                                $isMultiPiece = $isPackage || count($sizedComponents) > 1;
                                                            @endphp
                                                            <div x-data="{ selected: false, qty: 1 }" x-show="search === '' || '{{ strtolower(addslashes($design->name)) }}'.includes(search.toLowerCase()) || selected" class="border border-slate-200 rounded-xl p-4 transition-colors" :class="selected ? 'bg-primary/5 border-primary' : 'bg-white hover:border-slate-300'">
                                                                <div class="flex items-start gap-4">
                                                                    <div class="pt-1">
                                                                        <input type="checkbox" name="items[{{ $design->id }}][selected]" value="1" x-model="selected" class="w-5 h-5 rounded border-slate-300 text-primary focus:ring-primary">
                                                                    </div>
                                                                    <div class="w-16 h-16 bg-slate-100 rounded-lg overflow-hidden border border-slate-200 flex-shrink-0 flex items-center justify-center">
                                                                        @if(!empty($design->image_paths))
                                                                            <img src="{{ Str::startsWith($design->image_paths[0], 'http') || Str::startsWith($design->image_paths[0], '/storage') ? asset($design->image_paths[0]) : asset('storage/' . $design->image_paths[0]) }}" alt="{{ $design->name }}" class="w-full h-full object-cover">
                                                                        @else
                                                                            <svg class="w-6 h-6 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                                                        @endif
                                                                    </div>
                                                                    <div class="flex-1">
                                                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                                                            <div>
                                                                                <h4 class="font-bold text-slate-900 leading-tight font-heading">{{ $design->name }}</h4>
                                                                                <div class="flex items-center gap-2 mt-1">
                                                                                    <span class="text-xs text-slate-500 uppercase tracking-wider">{{ implode(', ', array_map(fn($t) => \App\Models\DesignCatalog::formatTypeLabel($t), $types)) }}</span>
                                                                                    @if($design->wholesale_price > 0)
                                                                                        <span class="text-slate-300">•</span>
                                                                                        <span class="text-xs font-bold text-slate-900">${{ number_format($design->wholesale_price, 2) }}</span>
                                                                                    @endif
                                                                                </div>
                                                                            </div>
                                                                            <div x-show="selected && (orderMode === 'person' || !{{ $isMultiPiece ? 'true' : 'false' }})" class="flex items-center gap-3 shrink-0">
                                                                                <label class="text-[11px] font-bold uppercase text-slate-500 tracking-wider">Gender</label>
                                                                                <select name="items[{{ $design->id }}][gender]" class="border border-slate-300 bg-white rounded-lg px-3 py-1.5 text-sm font-medium focus:border-primary focus:ring-1 focus:ring-primary outline-none transition-shadow" :required="selected && (orderMode === 'person' || !{{ $isMultiPiece ? 'true' : 'false' }})" :disabled="!selected || (orderMode === 'item' && {{ $isMultiPiece ? 'true' : 'false' }})">
                                                                                    <option value="" disabled selected>Select Gender...</option>
                                                                                    <option value="Male">Male</option>
                                                                                    <option value="Female">Female</option>
                                                                                </select>
                                                                            </div>
                                                                        </div>

                                                                        <div x-show="selected" x-collapse class="mt-4 pt-4 border-t border-slate-200/60">
                                                                            @if($isMultiPiece && ($hasSizes || !empty($nonSizedComponents)))
                                                                                <div class="space-y-4">
                                                                                    {{-- BY PERSON (Single Athlete) --}}
                                                                                    <div x-show="orderMode === 'person'" class="space-y-3">
                                                                                        <div class="flex items-center justify-between">
                                                                                            <span class="text-[11px] font-black uppercase tracking-wider text-slate-700">{{ $isPackage ? 'Package Component Sizes' : 'Set Component Sizes' }}</span>
                                                                                            <span class="text-[10px] font-bold uppercase tracking-wider text-primary bg-primary/10 px-2 py-0.5 rounded border border-primary/20">Select size for each piece</span>
                                                                                        </div>

                                                                                        @if(!empty($sizedComponents))
                                                                                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                                                                                                @foreach($sizedComponents as $compType)
                                                                                                    <div class="bg-slate-50 border border-slate-200/80 rounded-lg p-2.5">
                                                                                                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                                                                                            {{ \App\Models\DesignCatalog::formatTypeLabel($compType) }}
                                                                                                        </label>
                                                                                                        <select name="items[{{ $design->id }}][package_sizes][{{ $compType }}]"
                                                                                                                class="w-full bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-800 focus:border-primary focus:ring-1 focus:ring-primary outline-none transition-shadow"
                                                                                                                :disabled="!selected || orderMode !== 'person'">
                                                                                                            <optgroup label="Youth Sizes">
                                                                                                                @foreach(['YXXS', 'YXS', 'YS', 'YM', 'YL', 'YXL'] as $size)
                                                                                                                    <option value="{{ $size }}">{{ $size }}</option>
                                                                                                                @endforeach
                                                                                                            </optgroup>
                                                                                                            <optgroup label="Adult Sizes">
                                                                                                                @foreach(['AXS', 'AS', 'AM', 'AL', 'AXL', 'A2XL', 'A3XL', 'A4XL', 'A5XL'] as $size)
                                                                                                                    <option value="{{ $size }}" {{ $size === 'AM' ? 'selected' : '' }}>{{ $size }}</option>
                                                                                                                @endforeach
                                                                                                            </optgroup>
                                                                                                        </select>
                                                                                                    </div>
                                                                                                @endforeach
                                                                                            </div>
                                                                                        @endif

                                                                                        <input type="hidden" name="items[{{ $design->id }}][qty]" value="1" :disabled="!selected || orderMode !== 'person'">
                                                                                    </div>

                                                                                    {{-- BY ITEM (Bulk Units) --}}
                                                                                    <div x-show="orderMode === 'item'" class="space-y-4">
                                                                                        <div class="p-3 bg-white border border-slate-200 rounded-xl flex flex-wrap items-center justify-between gap-3 shadow-sm">
                                                                                            <div class="flex items-center gap-3">
                                                                                                <label class="text-[11px] font-black uppercase tracking-wider text-slate-700">{{ $isPackage ? 'Package Quantity:' : 'Set Quantity:' }}</label>
                                                                                                <div class="inline-flex items-center border border-slate-300 rounded-lg bg-slate-50 overflow-hidden shadow-inner">
                                                                                                    <button type="button" @click="if (qty > 1) qty--" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 active:bg-slate-300 text-slate-700 font-black text-sm transition-colors border-r border-slate-200 select-none">−</button>
                                                                                                    <input type="number" name="items[{{ $design->id }}][qty]" x-model.number="qty" min="1" max="50" class="w-14 text-center py-1.5 text-xs font-black text-slate-800 bg-white focus:outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none" :disabled="!selected || orderMode !== 'item'">
                                                                                                    <button type="button" @click="if (qty < 50) qty++" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 active:bg-slate-300 text-slate-700 font-black text-sm transition-colors border-l border-slate-200 select-none">+</button>
                                                                                                </div>
                                                                                            </div>
                                                                                            <span class="text-xs text-slate-500 font-medium">Select the size & cut for each of your <strong class="text-slate-800" x-text="qty"></strong> unit(s) below:</span>
                                                                                        </div>

                                                                                        <div class="space-y-3">
                                                                                            @for($u = 1; $u <= 50; $u++)
                                                                                                <div x-show="qty >= {{ $u }}" class="p-4 bg-slate-50/80 border border-slate-200 rounded-xl space-y-3 transition-all">
                                                                                                    <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                                                                                                        <span class="text-xs font-black uppercase tracking-wider text-slate-900">
                                                                                                            <span x-show="qty > 1">Unit {{ $u }} Size & Cut</span>
                                                                                                            <span x-show="qty <= 1">Unit Sizes & Cut</span>
                                                                                                        </span>
                                                                                                        <span class="text-[10px] font-bold uppercase tracking-wider text-primary bg-primary/10 px-2.5 py-0.5 rounded-full border border-primary/20">Required</span>
                                                                                                    </div>

                                                                                                    <div class="mb-2">
                                                                                                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Gender / Cut Pattern <span class="text-red-500">*</span></label>
                                                                                                        <select name="items[{{ $design->id }}][units][{{ $u - 1 }}][gender]"
                                                                                                                class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-xs font-semibold text-slate-800 focus:border-primary focus:ring-1 focus:ring-primary outline-none transition-shadow"
                                                                                                                :disabled="!selected || orderMode !== 'item' || qty < {{ $u }}"
                                                                                                                :required="selected && orderMode === 'item' && qty >= {{ $u }}">
                                                                                                            <option value="" disabled selected>Select Cut / Pattern...</option>
                                                                                                            <option value="Male">Men's / Boy's Cut</option>
                                                                                                            <option value="Female">Women's / Girl's Cut</option>
                                                                                                        </select>
                                                                                                    </div>

                                                                                                    @if(!empty($sizedComponents))
                                                                                                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 pt-1">
                                                                                                            @foreach($sizedComponents as $compType)
                                                                                                                <div class="bg-white border border-slate-200 rounded-lg p-2.5 shadow-sm">
                                                                                                                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                                                                                                        {{ \App\Models\DesignCatalog::formatTypeLabel($compType) }} Size <span class="text-red-500">*</span>
                                                                                                                    </label>
                                                                                                                    <select name="items[{{ $design->id }}][units][{{ $u - 1 }}][package_sizes][{{ $compType }}]"
                                                                                                                            class="w-full bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-800 focus:border-primary focus:ring-1 focus:ring-primary outline-none transition-shadow"
                                                                                                                            :disabled="!selected || orderMode !== 'item' || qty < {{ $u }}">
                                                                                                                        <optgroup label="Youth Sizes">
                                                                                                                            @foreach(['YXXS', 'YXS', 'YS', 'YM', 'YL', 'YXL'] as $size)
                                                                                                                                <option value="{{ $size }}">{{ $size }}</option>
                                                                                                                            @endforeach
                                                                                                                        </optgroup>
                                                                                                                        <optgroup label="Adult Sizes">
                                                                                                                            @foreach(['AXS', 'AS', 'AM', 'AL', 'AXL', 'A2XL', 'A3XL', 'A4XL', 'A5XL'] as $size)
                                                                                                                                <option value="{{ $size }}" {{ $size === 'AM' ? 'selected' : '' }}>{{ $size }}</option>
                                                                                                                            @endforeach
                                                                                                                        </optgroup>
                                                                                                                    </select>
                                                                                                                </div>
                                                                                                            @endforeach
                                                                                                        </div>
                                                                                                    @endif
                                                                                                </div>
                                                                                            @endfor
                                                                                        </div>
                                                                                    </div>

                                                                                    {{-- NON-SIZED ACCESSORIES (e.g. Backpack) --}}
                                                                                    @if(!empty($nonSizedComponents))
                                                                                        <div class="flex flex-wrap gap-2 pt-1 border-t border-slate-200/60">
                                                                                            @foreach($nonSizedComponents as $nonSizedType)
                                                                                                <div class="inline-flex items-center gap-2 bg-slate-50 border border-slate-200 rounded-lg px-3 py-1.5 text-xs text-slate-600">
                                                                                                    <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                                                                                    <span class="font-medium">{{ \App\Models\DesignCatalog::formatTypeLabel($nonSizedType) }}</span>
                                                                                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 bg-slate-200/60 px-1.5 py-0.5 rounded">Included (One Size)</span>
                                                                                                </div>
                                                                                            @endforeach
                                                                                        </div>
                                                                                    @endif
                                                                                </div>
                                                                            @elseif($hasSizes)
                                                                                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-y-4 gap-x-8">
                                                                                    @foreach(\App\Models\DesignCatalog::sizeChart() as $size)
                                                                                        <div class="flex items-center gap-3">
                                                                                            <label class="text-[11px] font-bold uppercase text-slate-500 w-10 text-right">{{ $size }}</label>
                                                                                            <div class="flex items-center gap-1.5">
                                                                                                <span class="text-[9px] font-bold uppercase text-slate-400 tracking-wide">Qty</span>
                                                                                                <select name="items[{{ $design->id }}][sizes][{{ $size }}]" class="w-14 border border-slate-300 bg-white rounded-lg px-1.5 py-1 text-xs font-medium text-slate-700 focus:border-primary focus:ring-1 focus:ring-primary outline-none transition-shadow" :disabled="!selected">
                                                                                                    <option value="0">0</option>
                                                                                                    @for($i=1; $i<=100; $i++)
                                                                                                        <option value="{{ $i }}">{{ $i }}</option>
                                                                                                    @endfor
                                                                                                </select>
                                                                                            </div>
                                                                                        </div>
                                                                                    @endforeach
                                                                                </div>
                                                                            @else
                                                                                <div class="max-w-[200px]">
                                                                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Quantity</label>
                                                                                    <input type="number" name="items[{{ $design->id }}][qty]" value="1" min="1" class="w-full border-slate-300 rounded-lg px-3 py-2 text-sm focus:border-primary outline-none" :required="selected" :disabled="!selected">
                                                                                </div>
                                                                            @endif
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif
                                        @endforeach

                                        @if($assignedDesigns->isEmpty())
                                            <div class="p-4 bg-slate-50 rounded-lg text-center text-slate-500 text-sm">
                                                You have no assigned designs yet. Please contact The Commission Apparel.
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="mt-8">
                                <button type="submit" class="btn btn-primary w-full py-3 text-xs font-bold uppercase tracking-widest shadow-md">
                                    Add To Draft
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- RIGHT: Draft Orders & Submissions --}}
            <div class="space-y-6">
                <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-6">
                    <h2 class="text-lg font-black uppercase tracking-tight text-slate-900 mb-4 flex items-center justify-between">
                        Draft Orders
                        <span class="bg-amber-100 text-amber-800 text-xs py-1 px-2 rounded-md">{{ $directOrders->where('status', 'Draft')->count() }}</span>
                    </h2>

                    @if($directOrders->where('status', 'Draft')->isEmpty())
                        <div class="text-center py-8">
                            <div class="w-12 h-12 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-3">
                                <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            </div>
                            <p class="text-sm text-slate-500">Your draft is empty.</p>
                        </div>
                    @else
                        <div class="space-y-3 mb-6 max-h-[320px] overflow-y-auto pr-2">
                            @foreach($directOrders->where('status', 'Draft') as $draft)
                                @php
                                    $draftSub = $draft->getCalculatedSubtotal();
                                @endphp
                                <div class="bg-slate-50 rounded-lg p-3.5 border border-slate-200">
                                    <div class="flex justify-between items-start mb-2">
                                        <div>
                                            <div class="font-bold text-sm text-slate-900">{{ $draft->athlete_name }}</div>
                                            <div class="text-xs font-bold text-primary">${{ number_format($draftSub, 2) }}</div>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('coach.order.edit', $draft) }}" class="text-[10px] font-bold text-primary hover:text-secondary uppercase">Edit</a>
                                            <span class="text-slate-300">|</span>
                                            <form action="{{ route('coach.order.delete', $draft) }}" method="POST" onsubmit="return confirm('Remove this order from your draft?');" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-[10px] font-bold text-red-500 hover:text-red-700 uppercase">Remove</button>
                                            </form>
                                        </div>
                                    </div>
                                    <ul class="text-xs text-slate-600 space-y-1">
                                        @foreach($draft->items_json as $item)
                                            <li class="flex justify-between items-center text-[11px]">
                                                <span>{{ $item['qty'] }}x {{ $item['name'] }} @if(isset($item['gender'])) <span class="text-[10px] text-slate-400 uppercase">({{ $item['gender'] }})</span> @endif</span>
                                                @if(!empty($item['sizes']))
                                                    @php
                                                        $sizeLabels = [];
                                                        $isMultiSize = count($item['sizes']) > 1;
                                                        foreach ($item['sizes'] as $k => $v) {
                                                            if (empty($v)) continue;
                                                            if ($k === 'default' || is_numeric($k) || !$isMultiSize) {
                                                                $sizeLabels[] = $v;
                                                            } else {
                                                                $sizeLabels[] = \App\Models\DesignCatalog::formatTypeLabel($k) . ': ' . $v;
                                                            }
                                                        }
                                                    @endphp
                                                    @if(!empty($sizeLabels))
                                                        <span class="text-[10px] text-slate-500 font-medium">({{ implode(', ', $sizeLabels) }})</span>
                                                    @endif
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>

                        {{-- Financial Summary Breakdown --}}
                        @php
                            $draftSubtotal = $directOrders->where('status', 'Draft')->sum(fn($d) => $d->getCalculatedSubtotal());
                            $isTaxExempt = (bool) $user->is_tax_exempt;
                            $taxRate = $isTaxExempt ? 0.00 : (float) config('services.stripe.tax_rate', 0.075);
                            $draftTax = $isTaxExempt ? 0.00 : round($draftSubtotal * $taxRate, 2);
                            $effectiveDirectPaymentMode = $user->getEffectivePaymentMode($store);
                            $isCheckPayment = ($effectiveDirectPaymentMode === 'check')
                                || ($store && !$store->is_archived && $store->isCheckPayment())
                                || (!$store && $user->teamStores()->where('is_archived', false)->where('payment_mode', 'check')->exists());

                            $availableDirectDeposit = $user->getAvailableDepositFor('direct', $store);
                            $draftDepositCredit = ($draftSubtotal > 0) ? round(min($availableDirectDeposit, $draftSubtotal + $draftTax), 2) : 0.00;
                            $preFeeTotal = max(0, round($draftSubtotal + $draftTax - $draftDepositCredit, 2));

                            if ($isCheckPayment) {
                                $draftFee = 0.00;
                                $draftGrandTotal = $preFeeTotal;
                            } elseif ($preFeeTotal > 0) {
                                $feePercent = (float) config('services.stripe.fee_percent', 0.029);
                                $feeFixed = (float) config('services.stripe.fee_fixed', 0.30);
                                $draftGrandTotal = round(($preFeeTotal + $feeFixed) / (1 - $feePercent), 2);
                                $draftFee = round($draftGrandTotal - $preFeeTotal, 2);
                            } else {
                                $draftFee = 0.00;
                                $draftGrandTotal = 0.00;
                            }
                        @endphp

                        <div class="border-t border-slate-200 pt-4 space-y-2 text-xs">
                            <div class="flex justify-between text-slate-600">
                                <span>Subtotal</span>
                                <span class="font-bold text-slate-900">${{ number_format($draftSubtotal, 2) }}</span>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>Sales Tax {{ $isTaxExempt ? '(501(c)(3) Exempt)' : '(7.5%)' }}</span>
                                <span class="font-bold text-slate-900">${{ number_format($draftTax, 2) }}</span>
                            </div>
                            @if($draftDepositCredit > 0)
                                <div class="flex justify-between text-emerald-700 bg-emerald-50 px-2 py-1 rounded border border-emerald-200 font-bold">
                                    <span>Upfront Deposit Credit Applied</span>
                                    <span>-${{ number_format($draftDepositCredit, 2) }}</span>
                                </div>
                            @endif
                            @if($isCheckPayment)
                                <div class="p-3 bg-blue-50 border border-blue-200 rounded-lg text-xs text-blue-900 mt-2">
                                    <div class="font-bold uppercase tracking-wider text-[11px] text-blue-900 flex items-center gap-1.5 mb-1">
                                        <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        Payment Method: Pay by Check
                                    </div>
                                    <p class="text-[11px] text-blue-700 leading-relaxed">
                                        Payment requirements have been waived for your school/organization. Your school will issue payment by check upon order receipt.
                                    </p>
                                </div>
                            @else
                                <div class="flex justify-between text-slate-600">
                                    <span>Credit Card Fee</span>
                                    <span class="font-bold text-slate-900">${{ number_format($draftFee, 2) }}</span>
                                </div>
                                @if($effectiveDirectPaymentMode === 'online')
                                    <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-lg text-xs text-emerald-900 mt-2">
                                        <div class="font-bold uppercase tracking-wider text-[11px] text-emerald-900 flex items-center gap-1.5 mb-1">
                                            💳 Payment Method: Credit Card (Stripe Checkout)
                                        </div>
                                        <p class="text-[11px] text-emerald-800 leading-relaxed">
                                            Submit your order securely online via Stripe credit card checkout.
                                        </p>
                                    </div>
                                @else
                                    <div class="p-3 bg-amber-50 border border-amber-200 rounded-lg text-xs text-amber-900 mt-2">
                                        <div class="font-bold uppercase tracking-wider text-[11px] text-amber-900 flex items-center gap-1.5 mb-1">
                                            💵 Payment Method: Cash Collection
                                        </div>
                                        <p class="text-[11px] text-amber-800 leading-relaxed">
                                            Collect funds directly from your athletes/parents, then submit your order payment online via Stripe Checkout.
                                        </p>
                                    </div>
                                @endif
                            @endif
                            <div class="flex justify-between text-sm font-black text-slate-900 pt-2 border-t border-slate-200">
                                <span>Total {{ $isCheckPayment ? 'Order Amount' : 'Due' }}</span>
                                <span class="text-primary font-black text-base">${{ number_format($draftGrandTotal, 2) }}</span>
                            </div>
                        </div>

                        <div class="border-t border-slate-200 pt-4 mt-4" x-data="{ agreed: false }">
                            <form action="{{ route('coach.direct-order.finalize') }}" method="POST" @if(!$isCheckPayment) target="_blank" @endif>
                                @csrf
                                <div class="mb-4">
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Shipping Address <span class="text-red-500">*</span></label>
                                    <textarea name="shipping_address" required rows="3" class="w-full bg-slate-50 border border-slate-300 rounded-lg p-3 text-sm focus:bg-white focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-slate-900 placeholder:text-slate-400" placeholder="Street Address&#10;City, State ZIP">{{ old('shipping_address') }}</textarea>
                                    @error('shipping_address')<p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                                </div>

                                <label class="flex items-start gap-2 cursor-pointer mb-4">
                                    <input type="checkbox" x-model="agreed" class="mt-0.5 rounded border-slate-300 text-primary focus:ring-primary">
                                    <span class="text-[11px] text-slate-600 leading-tight">
                                        I understand and agree that <strong class="text-slate-900">all sales are final and nonrefundable</strong>. Orders will be submitted to production immediately upon submission.
                                    </span>
                                </label>

                                @if($isCheckPayment)
                                    <button type="submit" :disabled="!agreed" :class="agreed ? 'bg-secondary hover:bg-[#a11825] cursor-pointer' : 'bg-slate-300 cursor-not-allowed opacity-60'" class="btn text-white w-full py-3.5 text-xs font-bold uppercase tracking-widest shadow-sm flex items-center justify-center gap-2 transition-all">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        Submit Draft to Production (Pay by Check)
                                    </button>
                                    <p class="text-[10px] text-blue-600 text-center mt-2 font-medium">
                                        Payment requirements waived. Invoice / PO will be issued.
                                    </p>
                                @else
                                    <button type="submit" :disabled="!agreed" :class="agreed ? 'bg-secondary hover:bg-[#a11825] cursor-pointer' : 'bg-slate-300 cursor-not-allowed opacity-60'" class="btn text-white w-full py-3.5 text-xs font-bold uppercase tracking-widest shadow-sm flex items-center justify-center gap-2 transition-all">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                                        Pay Online & Submit (${{ number_format($draftGrandTotal, 2) }})
                                    </button>
                                    <p class="text-[10px] text-slate-400 text-center mt-2 flex items-center justify-center gap-1">
                                        <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                        Secure checkout powered by Stripe
                                    </p>
                                @endif
                            </form>
                        </div>
                    @endif
                </div>


            </div>
        </div>

        {{-- ════ STORE OVERVIEW TAB ════ --}}
        <div x-show="activeCoachTab === 'overview'" x-cloak>
            @if(!$store)
    <div class="max-w-2xl mx-auto">
        @if($assignedDesigns->isEmpty())
        <div class="bg-blue-50 border border-blue-200 rounded-xl p-6 mb-6 flex gap-4">
            <svg class="w-6 h-6 text-blue-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div>
                <p class="font-bold text-blue-900">Waiting on Designs</p>
                <p class="text-sm text-blue-700 mt-1">Please contact our design experts to begin creating your custom items. Once your designs are completed, submitted, and approved, they will appear here for you to add to your team store and price as you see fit.</p>
                <p class="text-sm text-blue-700 mt-1">In the meantime, you may proceed with the setting up your team store and can upload the designs once they have been approved.</p>

            </div>
        </div>
        @endif

        <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-8 text-center">
            <div class="w-16 h-16 bg-primary/10 rounded-full flex items-center justify-center mx-auto mb-5 border border-primary/20">
                <svg class="w-8 h-8 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            </div>
            <h2 class="text-2xl font-black uppercase text-slate-900 mb-2">Request Your Team Store</h2>
            <p class="text-slate-600 text-sm mb-8 max-w-md mx-auto">Submit a store request to The Commission Apparel. Once our team approves it and your designs are finalized, you'll be able to set up your ordering page for parents.</p>

            <form action="{{ route('coach.store.create') }}" method="POST" class="space-y-5 text-left max-w-md mx-auto">
                @csrf
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Official Store Name</label>
                    <input type="text" name="name" required placeholder="e.g. {{ $user->organization }} — Fall 2025 Uniforms" class="w-full bg-white border border-slate-300 rounded-lg px-4 py-3 text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none shadow-sm">
                    @error('name')<p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Coach Contact Number</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="e.g. (813) 220-4409" class="w-full bg-white border border-slate-300 rounded-lg px-4 py-3 text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none shadow-sm">
                    <p class="text-[11px] text-slate-500 mt-1">Direct phone number our production team can reach you at regarding your store approval.</p>
                </div>
                @php $assignedCoachPayMode = $user->payment_mode ?? 'in_house'; @endphp
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Payment Collection Method</label>
                    @if($assignedCoachPayMode === 'check')
                        <div class="p-3.5 bg-blue-50/70 border border-blue-200 rounded-xl flex items-start gap-3">
                            <span class="text-xl">📑</span>
                            <div>
                                <span class="block text-xs font-bold text-blue-900 uppercase tracking-wide">Pay by Check (Assigned by Super Admin)</span>
                                <span class="block text-[11px] text-blue-800 mt-0.5 leading-relaxed">Payment requirements are waived for your organization. Your school/program will issue payment by check or PO.</span>
                            </div>
                        </div>
                    @elseif($assignedCoachPayMode === 'online')
                        <div class="p-3.5 bg-emerald-50/70 border border-emerald-200 rounded-xl flex items-start gap-3">
                            <span class="text-xl">💳</span>
                            <div>
                                <span class="block text-xs font-bold text-emerald-900 uppercase tracking-wide">Online Credit Card Payment (Assigned by Super Admin)</span>
                                <span class="block text-[11px] text-emerald-800 mt-0.5 leading-relaxed">Parents and coaches pay securely via Stripe credit card checkout upon placing their order.</span>
                            </div>
                        </div>
                    @else
                        <div class="p-3.5 bg-amber-50/70 border border-amber-200 rounded-xl flex items-start gap-3">
                            <span class="text-xl">💵</span>
                            <div>
                                <span class="block text-xs font-bold text-amber-900 uppercase tracking-wide">Cash Collection (Default)</span>
                                <span class="block text-[11px] text-amber-800 mt-0.5 leading-relaxed">You collect funds directly from parents. Commission Apparel will invoice you for the manufacturing total upon master order finalization.</span>
                                <span class="block text-[10px] text-amber-700 mt-1 font-semibold">Note: Online Credit Card Checkout (Stripe) or Pay by Check can be enabled by Commission Apparel Super Admin upon request.</span>
                            </div>
                        </div>
                    @endif
                    <input type="hidden" name="payment_mode" value="{{ $assignedCoachPayMode }}">
                </div>
                {{-- <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Package / Order Type</label>
                    <select name="package_type" class="w-full bg-white border border-slate-300 rounded-lg px-4 py-3 text-slate-900 focus:border-primary focus:outline-none shadow-sm">
                        <option value="" disabled selected>Select a package type (Optional)...</option>
                        <option value="package_a">Package A — Base Kit (1 Uniform Set)</option>
                        <option value="package_b">Package B — Standard (Uniform + Warm-up)</option>
                        <option value="package_c">Package C — Full Program (Complete Kit)</option>
                        <option value="individual">Individual Items — Custom Selection</option>
                    </select>
                    @error('package_type')<p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                </div> --}}
                <div class="bg-amber-50 border border-amber-200 rounded-lg p-4 text-xs text-amber-800 font-medium">
                    ⚠ Your store will require admin approval before parents can place orders. Designs must be finalized and approved before the store can go live.
                </div>
                <button type="submit" class="btn btn-primary w-full py-4 text-sm font-bold uppercase tracking-widest">Submit Store Request</button>
            </form>
        </div>
    </div>

    {{-- ════ STORE PENDING ════ --}}
    @elseif($store->status === 'pending')
    <div class="max-w-lg mx-auto bg-white border border-amber-200 rounded-xl shadow-sm p-10 text-center">
        <div class="w-16 h-16 bg-amber-100 rounded-full flex items-center justify-center mx-auto mb-5 border border-amber-200">
            <svg class="w-8 h-8 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <h2 class="text-2xl font-black uppercase text-slate-900 mb-3">Store Awaiting Approval</h2>
        <p class="text-slate-600 text-sm mb-4">Your store <span class="font-bold text-slate-900">{{ $store->name }}</span> has been submitted and is pending review by The Commission Apparel. You'll be notified when it's approved.</p>
        <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 text-sm text-slate-600">
            In the meantime, if you have not already done so, please contact our Design Team to begin the custom design process.
            <br><br>
            If you have already submitted a design request, please allow time for our team to complete and assign the designs to your account.
            <br><br>
            Once the designs have been added to your profile, you will be able to include them in your store catalog.
        </div>
    </div>

    {{-- ════ STORE DECLINED ════ --}}
    @elseif($store->status === 'declined')
    <div class="max-w-lg mx-auto bg-white border border-red-200 rounded-xl shadow-sm p-10 text-center">
        <h2 class="text-2xl font-black uppercase text-slate-900 mb-3 text-red-600">Store Request Declined</h2>
        <p class="text-slate-600 text-sm">Your store request was declined. Please contact The Commission Apparel for more information.</p>
    </div>

    {{-- ════ ACTIVE STORE (approved or submitted_to_admin) ════ --}}
    @else
    <div class="grid grid-cols-1 xl:grid-cols-[1fr_380px] gap-8">
        {{-- LEFT: Main management --}}
        <div class="space-y-6">

            {{-- ════ PRICING REVIEW BANNER ════ --}}
            @if($store->items->isNotEmpty() && !$store->pricing_approved)
                @php
                    $allPricesSet = $store->items->every(fn($item) => $item->wholesale_price > 0 && $item->retail_price > 0);
                @endphp
                @if($allPricesSet)
                <div class="bg-blue-50 border-2 border-blue-200 rounded-xl p-6 shadow-sm">
                    <div class="flex items-start gap-4">
                        <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0 mt-1">
                            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-lg font-black uppercase text-blue-900 mb-1">Pricing Ready for Review</h3>
                            <p class="text-sm text-blue-800 mb-2">The Commission Apparel has set the pricing for your items. Please review your wholesale cost, retail price (which parents will see), and your profit margins below. You must approve this pricing before your storefront can go live.</p>
                            <p class="text-sm text-blue-800 mb-4 font-bold">To edit your retail price, scroll down to the "Current Store Items" section and revise prices to your desired amount.</p>

                            <div class="space-y-2 mb-5 bg-white bg-opacity-60 rounded-lg p-4">
                                @foreach($store->items as $item)
                                <div class="flex justify-between items-center text-sm border-b border-blue-100 pb-2 last:border-0 last:pb-0">
                                    <span class="font-bold text-blue-900">{{ $item->name }}</span>
                                    <div class="flex gap-4 text-right">
                                        <div class="w-20"><span class="text-[10px] uppercase text-blue-500 block leading-tight">Your Cost</span><span class="font-medium text-blue-800">${{ number_format($item->wholesale_price, 2) }}</span></div>
                                        <div class="w-20"><span class="text-[10px] uppercase text-blue-500 block leading-tight">Store Price</span><span class="font-medium text-blue-800">${{ number_format($item->retail_price, 2) }}</span></div>
                                        <div class="w-20"><span class="text-[10px] uppercase text-green-600 font-bold block leading-tight">Your Profit</span><span class="font-bold text-green-700">${{ number_format($item->retail_price - $item->wholesale_price, 2) }}</span></div>
                                    </div>
                                </div>
                                @endforeach
                            </div>

                            <form action="{{ route('coach.store.pricing.approve', $store) }}" method="POST">
                                @csrf
                                <button type="submit" class="bg-secondary hover:bg-[#a11825] text-white px-6 py-2.5 rounded-lg text-sm font-bold uppercase tracking-wide transition-colors shadow-sm">I Approve This Pricing</button>
                            </form>
                        </div>
                    </div>
                </div>
                @endif
            @endif

            {{-- Store status bar --}}
            @php
                $isDeadlinePassed = $store && $store->order_deadline && $store->order_deadline->isPast();
            @endphp
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-black uppercase text-slate-900">{{ $store->name }}</h2>
                    <div class="flex items-center gap-3 mt-1.5 flex-wrap">
                        @if($isLocked)
                            <span class="inline-flex items-center px-2.5 py-1 rounded text-xs font-bold uppercase tracking-wider bg-green-100 text-green-700 border border-green-200">✓ Submitted to Production</span>
                        @elseif($isDeadlinePassed)
                            <span class="inline-flex items-center px-2.5 py-1 rounded text-xs font-bold uppercase tracking-wider bg-red-100 text-red-700 border border-red-200">Closed — Deadline Passed</span>
                        @else
                            <span class="inline-flex items-center px-2.5 py-1 rounded text-xs font-bold uppercase tracking-wider bg-green-100 text-green-700 border border-green-200">● Live & Accepting Orders</span>
                        @endif
                        <span class="text-xs text-slate-500">Package: <strong class="text-slate-700 uppercase">{{ str_replace('_', ' ', $store->package_type ?? 'custom') }}</strong></span>
                        @if($store->order_deadline)
                            <span class="text-xs {{ $isDeadlinePassed ? 'text-red-600 font-bold' : 'text-slate-500' }}">Deadline: <strong class="{{ $isDeadlinePassed ? 'text-red-700' : 'text-slate-700' }}">{{ $store->order_deadline->format('M d, Y') }}</strong></span>
                        @endif
                    </div>
                </div>
                    <div class="flex gap-2">
                        <a href="{{ route('store.show', $store->slug) }}" target="_blank" class="px-4 py-2 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-bold uppercase rounded-lg transition-colors inline-flex items-center gap-1.5">
                            <span>View Store</span>
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        </a>
                        <a href="{{ route('coach.store.export-manufacturer', $store) }}" class="px-4 py-2 bg-emerald-600 text-white hover:bg-emerald-700 text-xs font-bold uppercase rounded-lg transition-colors shadow-sm" title="Download Visual Excel with Product Photos & Size Matrix">📊 Visual Excel</a>
                        <a href="{{ route('coach.store.export', $store) }}" class="px-4 py-2 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-bold uppercase rounded-lg transition-colors">Export CSV</a>
                        @if(!$isLocked && $totalAthletes > 0)
                        <div x-data="{ openSubmitModal: false, agreedUnpaid: {{ $store->isCheckPayment() ? 'true' : 'false' }} }">
                            <button @click="openSubmitModal = true" type="button" class="px-4 py-2 bg-slate-900 text-white text-xs font-bold uppercase rounded-lg hover:bg-slate-700 transition-colors">Approve/Submit</button>

                            <!-- Submit Confirmation Modal -->
                            <div x-show="openSubmitModal" class="fixed inset-0 z-[100] flex items-center justify-center bg-black/50 backdrop-blur-sm p-4 overflow-y-auto" x-cloak>
                                <div @click.away="openSubmitModal = false" class="bg-white rounded-2xl shadow-xl w-full max-w-md max-h-[90vh] overflow-y-auto p-5 sm:p-6 animate-slide-up mx-auto my-auto relative">
                                    <button @click="openSubmitModal = false" class="absolute top-4 right-4 text-slate-400 hover:text-red-500">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>

                                    <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-full flex items-center justify-center mx-auto mb-3">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    </div>

                                    <h3 class="text-xl font-black uppercase tracking-tight text-slate-900 text-center mb-3">Finalize Master Order</h3>

                                    <form action="{{ route('coach.store.submit', $store) }}" method="POST">
                                        @csrf
                                        <div class="bg-slate-50 border border-slate-200 p-3.5 rounded-xl text-sm text-slate-700 mb-4 space-y-2">
                                            <p>Please review your order for accuracy before finalizing.</p>
                                            <p><strong>Instructions:</strong> Use the <strong>Export CSV</strong> option to download and verify all items, sizes, and quantities. Submit once you have confirmed everything is 100% accurate.</p>
                                            <p class="text-red-600 font-bold text-xs uppercase tracking-widest mt-1">The store will be closed to new orders.</p>
                                        </div>

                                        <div class="bg-slate-50 border border-slate-200 p-3.5 rounded-xl mb-4">
                                            <label class="block text-sm text-slate-700 mb-2 font-medium">Please enter your shipping address exactly as it should appear on the label: <span class="text-red-500">*</span></label>
                                            <textarea name="shipping_address" required rows="3" class="w-full bg-slate-100 border border-slate-200 rounded-lg p-3 text-sm focus:bg-white focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary shadow-inner text-slate-900" placeholder="Street Address&#10;City, State ZIP">{{ old('shipping_address') }}</textarea>
                                            @error('shipping_address')<p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                                        </div>

                                        {{-- Unpaid Orders Acknowledgment or Check Payment Waived Banner --}}
                                        @if($store->isCheckPayment())
                                            <div class="bg-blue-50 border border-blue-200 rounded-xl p-3.5 mb-4 text-xs text-blue-900">
                                                <div class="flex items-center gap-2 font-bold mb-1">
                                                    <svg class="w-4 h-4 text-blue-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                    <span>Payment Method: Pay by Check</span>
                                                </div>
                                                <p class="text-blue-800 leading-relaxed">
                                                    Payment requirements have been waived by Super Admin. Your school/program can submit this master order now and mail the check upon receipt.
                                                </p>
                                                <input type="hidden" name="acknowledge_unpaid" value="1">
                                            </div>
                                        @elseif($store->isInHousePayment())
                                            @php
                                                $unbatchedStoreOrders = $store->parentOrders->whereNull('batch_id');
                                                $inHouseFinancials = \App\Models\ParentOrder::calculateBatchFinancials($unbatchedStoreOrders, $store);
                                                $inHouseWholesale = $inHouseFinancials['total_wholesale'] ?? 0;
                                                $inHouseTaxRate = $store->isTaxExempt() ? 0 : 0.075;
                                                $inHouseTax = round($inHouseWholesale * $inHouseTaxRate, 2);
                                                $inHouseSubtotalWithTax = $inHouseWholesale + $inHouseTax;
                                                $availableStoreDeposit = $store->getAvailableDepositFor('store');
                                                $inHouseDepositCredit = ($inHouseSubtotalWithTax > 0) ? round(min($availableStoreDeposit, $inHouseSubtotalWithTax), 2) : 0.00;
                                                $inHousePreFee = max(0, round($inHouseSubtotalWithTax - $inHouseDepositCredit, 2));
                                                $inHouseTotalGross = ($inHousePreFee > 0) ? round(($inHousePreFee + 0.30) / (1 - 0.029), 2) : 0;
                                                $inHouseCardFee = max(0, round($inHouseTotalGross - $inHousePreFee, 2));
                                            @endphp
                                            <div class="bg-amber-50/80 border border-amber-200 rounded-xl p-3.5 mb-4 space-y-2.5">
                                                <div class="flex items-center gap-2 text-xs font-bold text-amber-900">
                                                    <svg class="w-4 h-4 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                                                    <span>Cash Collection — Manufacturing Payment Required</span>
                                                </div>
                                                <div class="bg-white/90 border border-amber-200/80 rounded-lg p-2.5 text-xs space-y-1 text-slate-700">
                                                    <div class="flex justify-between"><span>Due to TCA (Wholesale):</span><span class="font-bold text-slate-900">${{ number_format($inHouseWholesale, 2) }}</span></div>
                                                    <div class="flex justify-between"><span>Sales Tax {{ $store->isTaxExempt() ? '(501(c)(3) Waived)' : '(7.5%)' }}:</span><span class="font-bold text-slate-900">${{ number_format($inHouseTax, 2) }}</span></div>
                                                    @if($inHouseDepositCredit > 0)
                                                        <div class="flex justify-between text-emerald-700 font-bold"><span>Upfront Deposit Credit Applied:</span><span>-${{ number_format($inHouseDepositCredit, 2) }}</span></div>
                                                    @endif
                                                    <div class="flex justify-between"><span>Card Processing Fee:</span><span class="font-bold text-slate-900">${{ number_format($inHouseCardFee, 2) }}</span></div>
                                                    <div class="flex justify-between pt-1 border-t border-amber-200 font-black text-secondary"><span>Total Due at Checkout:</span><span>${{ number_format($inHouseTotalGross, 2) }}</span></div>
                                                </div>
                                                <label class="flex items-start gap-3 cursor-pointer select-none pt-1">
                                                    <input type="checkbox"
                                                           name="acknowledge_unpaid"
                                                           x-model="agreedUnpaid"
                                                           required
                                                           value="1"
                                                           class="mt-0.5 w-4 h-4 rounded text-secondary border-slate-300 focus:ring-secondary cursor-pointer">
                                                    <span class="text-xs text-slate-700 leading-relaxed font-medium">
                                                        I have collected funds from parents/athletes and am ready to pay the manufacturing balance via Stripe Checkout to submit this Master Order to production.
                                                    </span>
                                                </label>
                                            </div>
                                        @else
                                            <div class="bg-amber-50/70 border border-amber-200 rounded-xl p-3.5 mb-4">
                                                @php
                                                    $pendingPaymentCount = $store->parentOrders->whereNull('batch_id')->where('payment_status', 'pending')->count();
                                                @endphp
                                                @if($pendingPaymentCount > 0)
                                                    <div class="mb-2.5 flex items-center gap-2 text-xs font-bold text-amber-900 bg-amber-100/80 px-2.5 py-1.5 rounded-lg border border-amber-300/60">
                                                        <svg class="w-4 h-4 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                                        <span>Attention: {{ $pendingPaymentCount }} order(s) currently marked as "Pending Payment".</span>
                                                    </div>
                                                @endif
                                                <label class="flex items-start gap-3 cursor-pointer select-none">
                                                    <input type="checkbox" 
                                                           name="acknowledge_unpaid" 
                                                           x-model="agreedUnpaid"
                                                           required
                                                           value="1" 
                                                           class="mt-0.5 w-4 h-4 rounded text-secondary border-slate-300 focus:ring-secondary cursor-pointer">
                                                    <span class="text-xs text-slate-700 leading-relaxed font-medium">
                                                        Please note: orders within this batch that are "Pending Payment" will not be processed. Be sure you have reviewed the order to ensure all is cleared for production.
                                                    </span>
                                                </label>
                                            </div>
                                        @endif

                                        <div class="flex gap-3 sticky bottom-0 bg-white pt-3 pb-1 border-t border-slate-100">
                                            <button @click="openSubmitModal = false; agreedUnpaid = {{ $store->isCheckPayment() ? 'true' : 'false' }}" type="button" class="flex-1 py-3 bg-white border border-slate-300 text-slate-700 font-bold uppercase text-xs tracking-wider rounded-lg hover:bg-slate-50 transition-colors">Review Again</button>
                                            <button type="submit" 
                                                    :disabled="!agreedUnpaid" 
                                                    :class="agreedUnpaid ? 'bg-secondary hover:bg-[#a11825] cursor-pointer' : 'bg-slate-300 text-slate-500 cursor-not-allowed'"
                                                    class="flex-1 py-3 text-white font-bold uppercase text-xs tracking-wider rounded-lg transition-colors">{{ $store->isInHousePayment() ? 'Pay & Submit Final' : 'Submit Final' }}</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        @endif
                        @if($isLocked || $isDeadlinePassed)
                        <div x-data="{ openReopenModal: false }" class="inline-block">
                            <button type="button" @click="openReopenModal = true" class="px-4 py-2 bg-slate-900 text-white text-xs font-bold uppercase rounded-lg hover:bg-slate-700 transition-colors cursor-pointer">Re-Open Store</button>

                            <div x-show="openReopenModal" class="fixed inset-0 z-[100] flex items-center justify-center bg-black/50 backdrop-blur-sm p-4" x-cloak>
                                <div @click.away="openReopenModal = false" class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6 relative text-left">
                                    <button type="button" @click="openReopenModal = false" class="absolute top-4 right-4 text-slate-400 hover:text-red-500">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                    <h3 class="text-lg font-black uppercase tracking-tight text-slate-900 mb-2">Re-Open Team Store</h3>
                                    <p class="text-xs text-slate-600 mb-4 leading-relaxed">
                                        Re-open <strong>{{ $store->name }}</strong> for a new round of parent orders. Any previously finalized batches stay safely saved under your <strong>Order Status</strong> tab.
                                    </p>
                                    <form action="{{ route('coach.store.reopen', $store) }}" method="POST" class="space-y-4">
                                        @csrf
                                        <div>
                                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1">New Order Deadline <span class="text-slate-400 font-normal normal-case">(Optional — leave blank for Open Ended)</span></label>
                                            <input type="date" name="order_deadline" min="{{ now()->format('Y-m-d') }}" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-900 focus:border-primary focus:outline-none">
                                        </div>
                                        <div class="flex justify-end gap-2 pt-2">
                                            <button type="button" @click="openReopenModal = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold uppercase rounded-lg transition-colors">Cancel</button>
                                            <button type="submit" class="px-5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold uppercase rounded-lg transition-colors shadow-sm">Re-Open Store</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>
            </div>

            {{-- Order Progress Tracker --}}
            <div x-data="{ expanded: localStorage.getItem('coachOrderProgressExpanded') === 'true' }" x-init="$watch('expanded', val => localStorage.setItem('coachOrderProgressExpanded', val))" class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                <button type="button" @click="expanded = !expanded" class="w-full p-5 border-b border-slate-200 bg-slate-50 flex items-center justify-between hover:bg-slate-100 transition-colors focus:outline-none">
                    <div class="flex items-center gap-3">
                        <h3 class="text-base font-black uppercase tracking-tight text-slate-900">Order Progress</h3>
                        <svg class="w-5 h-5 text-slate-400 transition-transform duration-200" :class="expanded ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                    <span class="text-2xl font-black text-primary">{{ $totalAthletes }}</span>
                </button>
                <div x-show="expanded" x-cloak>
                    <div class="p-5">
                        @if($totalAthletes === 0)
                            <div class="text-center py-6 text-slate-500 text-sm">
                                <svg class="w-10 h-10 text-slate-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                No orders received yet. Share your store link with your team.
                            </div>
                        @else
                            @if($store->isInHousePayment())
                                @php
                                    $isExempt = $store->isTaxExempt();
                                    $coachSubtotal = 0.0;
                                    $coachTax = 0.0;
                                    $coachTotalToCollect = 0.0;
                                    foreach ($store->parentOrders as $po) {
                                        $sub = (float) ($po->isPaid() && $po->subtotal > 0 ? $po->subtotal : $po->getCalculatedSubtotal($store));
                                        $tax = $isExempt ? 0.00 : (float) ($po->isPaid() && $po->tax_amount > 0 ? $po->tax_amount : round($sub * 0.075, 2));
                                        $tot = ($po->isPaid() && $po->total_paid > 0) ? (float) $po->total_paid : round($sub + $tax, 2);
                                        $coachSubtotal += $sub;
                                        $coachTax += $tax;
                                        $coachTotalToCollect += $tot;
                                    }
                                @endphp
                                <div class="mb-4 p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 flex-shrink-0"></span>
                                        <span class="font-bold text-emerald-950 uppercase tracking-wider text-[11px]">Cash Collection Reconciliation</span>
                                        <span class="text-emerald-700 font-semibold">({{ $totalAthletes }} Orders)</span>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-3 text-emerald-900 font-medium">
                                        <span>Subtotal: <strong class="text-slate-900">${{ number_format($coachSubtotal, 2) }}</strong></span>
                                        <span>Tax {{ $isExempt ? '(Exempt)' : '(7.5%)' }}: <strong class="text-slate-900">${{ number_format($coachTax, 2) }}</strong></span>
                                        <span class="px-2.5 py-1 bg-emerald-700 text-white rounded-lg font-black tracking-wide shadow-sm">
                                            Total to Collect: ${{ number_format($coachTotalToCollect, 2) }}
                                        </span>
                                    </div>
                                </div>
                            @endif

                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2">
                                @foreach($store->parentOrders as $order)
                                <div class="flex items-center justify-between p-3 bg-slate-50 border border-slate-200 rounded-lg">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-white border border-slate-200 flex items-center justify-center font-black text-primary text-sm">{{ substr($order->athlete_name, 0, 1) }}</div>
                                        <div>
                                            <div class="font-bold text-slate-900 text-sm">{{ $order->athlete_name }}</div>
                                            <div class="flex items-center gap-2 mt-0.5">
                                                <span class="text-[10px] text-slate-500 uppercase tracking-wide">{{ collect(is_array($order->items_json) ? $order->items_json : [])->sum(fn($i) => $i['qty'] ?? 1) }} item(s)</span>
                                                @if($order->edit_pin)
                                                    <span class="text-[9px] font-mono font-bold bg-amber-50 text-amber-900 border border-amber-200 px-1 rounded" title="Parent Sizing Edit PIN">PIN: {{ $order->edit_pin }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        @if($store->isCheckPayment())
                                            <span class="text-[9px] font-black uppercase px-2 py-0.5 rounded bg-blue-100 text-blue-700 border border-blue-200 tracking-wider">Pay by Check</span>
                                        @elseif($store->isOnlinePayment())
                                            @if($order->isPaid())
                                                <span class="text-[9px] font-black uppercase px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-200 tracking-wider">Paid (${{ number_format($order->total_paid, 2) }})</span>
                                            @elseif($order->payment_status === 'failed')
                                                <span class="text-[9px] font-black uppercase px-2 py-0.5 rounded bg-rose-100 text-rose-700 border border-rose-200 tracking-wider">Pay Failed</span>
                                            @else
                                                <span class="text-[9px] font-black uppercase px-2 py-0.5 rounded bg-amber-100 text-amber-700 border border-amber-200 tracking-wider">Pending Pay</span>
                                            @endif
                                        @else
                                            @php
                                                $athSubtotal = (float) ($order->isPaid() && $order->subtotal > 0 ? $order->subtotal : $order->getCalculatedSubtotal($store));
                                                $athTax = $store->isTaxExempt() ? 0.00 : (float) ($order->isPaid() && $order->tax_amount > 0 ? $order->tax_amount : round($athSubtotal * 0.075, 2));
                                                $athTotal = ($order->isPaid() && $order->total_paid > 0) ? (float) $order->total_paid : round($athSubtotal + $athTax, 2);
                                            @endphp
                                            <div class="text-right">
                                                <div class="text-[9px] text-slate-500 font-semibold leading-tight">
                                                    ${{ number_format($athSubtotal, 2) }} + ${{ number_format($athTax, 2) }} tax
                                                </div>
                                                <span class="text-[9px] font-black uppercase px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 border border-emerald-300 tracking-wider inline-block mt-0.5" title="Cash to collect from athlete">
                                                    Collect: ${{ number_format($athTotal, 2) }}
                                                </span>
                                            </div>
                                        @endif
                                        @if($order->is_edited)
                                            <span class="text-[10px] font-bold text-orange-500 uppercase">Edited</span>
                                        @endif
                                        @if(!$isLocked)
                                            <a href="{{ route('coach.order.edit', $order) }}" class="px-2 py-1 bg-white border border-slate-300 text-slate-600 text-[10px] font-bold uppercase rounded hover:bg-slate-50 transition-colors">View/Edit</a>
                                        @endif
                                        @if($store->isCheckPayment() || !$store->isOnlinePayment() || $order->isPaid())
                                        <span class="w-6 h-6 flex items-center justify-center bg-green-100 text-green-600 rounded-full border border-green-200" title="{{ $store->isCheckPayment() ? 'Pay by Check (Payment Requirements Waived)' : (!$store->isOnlinePayment() ? 'In-House Order Confirmed' : 'Paid Online') }}">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                        </span>
                                        @else
                                        <span class="w-6 h-6 flex items-center justify-center bg-amber-100 text-amber-600 rounded-full border border-amber-200" title="Awaiting Online Card Payment">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01"/></svg>
                                        </span>
                                        @endif
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Store Roster & Reminders --}}
            @if(!$isLocked)
            <div x-data="{ rosterTab: 'paste' }" class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden mb-6">
                <div class="p-5 border-b border-slate-200 bg-slate-50 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-primary/10 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </div>
                        <div>
                            <h3 class="text-base font-black uppercase tracking-tight text-slate-900">Store Roster & Reminders</h3>
                            <p class="text-[11px] text-slate-500 font-bold uppercase tracking-wider mt-0.5">Automated Ordering Alerts for Parents</p>
                        </div>
                    </div>
                    <div class="flex gap-2">
                        @if($store->rosters->count() > 0)
                        <form action="{{ route('coach.store.blast', $store) }}" method="POST" onsubmit="return confirm('Send an SMS blast to all parents who have not ordered yet? Make sure you have their phone numbers loaded.')">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 text-[10px] font-black uppercase tracking-widest rounded-lg transition-colors bg-secondary text-white hover:bg-[#a11825] shadow-sm flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                                Send Blast Now
                            </button>
                        </form>
                        @endif
                        <button @click="rosterTab = 'paste'" type="button" class="px-3 py-1.5 text-xs font-bold uppercase tracking-wider rounded-lg transition-colors" :class="rosterTab === 'paste' ? 'bg-primary text-white' : 'bg-slate-200 text-slate-600 hover:bg-slate-300'">Paste Contacts</button>
                        <button @click="rosterTab = 'csv'" type="button" class="px-3 py-1.5 text-xs font-bold uppercase tracking-wider rounded-lg transition-colors" :class="rosterTab === 'csv' ? 'bg-primary text-white' : 'bg-slate-200 text-slate-600 hover:bg-slate-300'">CSV Upload</button>
                    </div>
                </div>
                <div class="p-5">
                    <div class="mb-5 bg-blue-50 border border-blue-200 rounded-lg p-4 text-xs text-blue-800">
                        <strong>How it works:</strong> Add parent emails below. Our system will automatically email them a reminder to order before the store deadline. Parents who have already placed an order will not receive reminders.
                    </div>

                    {{-- Paste Emails Form --}}
                    <form x-show="rosterTab === 'paste'" action="{{ route('coach.store.roster.paste', $store) }}" method="POST">
                        @csrf
                        <div class="mb-4">
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Comma-Separated Emails</label>
                            <textarea name="emails" rows="3" placeholder="parent1@example.com, parent2@example.com..." class="w-full bg-white border border-slate-300 rounded-lg px-4 py-3 text-sm text-slate-900 focus:border-primary focus:outline-none shadow-sm" required></textarea>
                        </div>
                        <button type="submit" class="px-5 py-2.5 bg-slate-900 text-white text-sm font-bold uppercase tracking-widest rounded-lg hover:bg-slate-800 transition-colors">Add to Roster</button>
                    </form>

                    {{-- CSV Upload Form --}}
                    <form x-show="rosterTab === 'csv'" x-cloak action="{{ route('coach.store.roster.upload', $store) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-4">
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Upload CSV File</label>
                            <input type="file" name="roster_csv" accept=".csv" required class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 cursor-pointer mb-2">
                            <p class="text-[10px] text-slate-500">Your CSV should have at minimum a column named "Email" or "Phone". Optionally, a column named "Name" or "Athlete Name".</p>
                        </div>
                        <button type="submit" class="px-5 py-2.5 bg-slate-900 text-white text-sm font-bold uppercase tracking-widest rounded-lg hover:bg-slate-800 transition-colors">Upload Roster</button>
                    </form>

                    {{-- Existing Roster Emails --}}
                    @if($store->rosters->isNotEmpty())
                    <div class="mt-8 pt-6 border-t border-slate-200">
                        <div class="flex items-center justify-between mb-4">
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-700">Current Reminders List ({{ $store->rosters->count() }})</h4>
                            @if($store->rosters->where('has_ordered', false)->count() > 0)
                                <form action="{{ route('coach.store.blast', $store) }}" method="POST" onsubmit="return confirm('This will instantly send an Email and Text Message to all {{ $store->rosters->where('has_ordered', false)->count() }} parents on this list who have not ordered yet. Are you sure you want to continue?')">
                                    @csrf
                                    <button type="submit" class="bg-secondary text-white hover:bg-[#a11825] px-4 py-2 rounded-lg text-[10px] font-black uppercase tracking-widest transition-colors flex items-center gap-2 shadow-sm">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                                        Send Blast Now
                                    </button>
                                </form>
                            @endif
                        </div>
                        <div class="max-h-48 overflow-y-auto pr-2 space-y-2">
                            @foreach($store->rosters as $rosterEntry)
                            <div class="flex items-center justify-between p-2.5 bg-slate-50 border border-slate-200 rounded-lg">
                                <div>
                                    <span class="text-sm font-bold text-slate-900">{{ $rosterEntry->parent_email ?? $rosterEntry->parent_phone }}</span>
                                    @if($rosterEntry->athlete_name)
                                        <span class="text-xs text-slate-500 ml-2">({{ $rosterEntry->athlete_name }})</span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2">
                                    @if($rosterEntry->has_ordered)
                                        <span class="text-[9px] font-bold uppercase tracking-widest text-green-600 bg-green-100 px-2 py-1 rounded border border-green-200">Ordered</span>
                                    @else
                                        <span class="text-[9px] font-bold uppercase tracking-widest text-amber-600 bg-amber-100 px-2 py-1 rounded border border-amber-200">Waiting</span>
                                    @endif

                                    <form action="{{ route('coach.store.roster.remove', ['store' => $store, 'roster' => $rosterEntry]) }}" method="POST" onsubmit="return confirm('Remove this contact from the reminders list?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-slate-400 hover:text-red-500 transition-colors" title="Remove Contact">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>
            </div>
            @endif

            {{-- Set Deadline --}}
            @if(!$isLocked)
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-5">
                <h3 class="text-sm font-black uppercase tracking-tight text-slate-900 mb-4">Order Deadline</h3>
                <form action="{{ route('coach.store.deadline', $store) }}" method="POST" class="space-y-2">
                    @csrf
                    <div class="flex flex-col sm:flex-row gap-3">
                        <input type="date" name="deadline" min="{{ date('Y-m-d') }}" value="{{ $store->order_deadline?->format('Y-m-d') }}" class="flex-1 bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-slate-900 focus:border-primary focus:outline-none shadow-sm text-sm">
                        <input type="hidden" name="deadline_time" value="23:59">
                        <button type="submit" class="px-5 py-2.5 bg-secondary text-white text-sm font-bold rounded-lg hover:bg-[#a11825] transition-colors whitespace-nowrap">Set Deadline</button>
                    </div>
                    @error('deadline')
                        <p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p>
                    @enderror
                    <div class="text-center sm:text-left pt-1">
                        <span class="text-xs font-bold text-red-600">Note: The store will close at 11:59PM on the deadline date listed</span>
                    </div>
                </form>
            </div>
            @endif

            {{-- Current Store Items (Moved from Right Column) --}}
            <div x-data="{ expandedItems: localStorage.getItem('coachCurrentStoreItemsExpanded') ? localStorage.getItem('coachCurrentStoreItemsExpanded') === 'true' : true }" x-init="$watch('expandedItems', val => localStorage.setItem('coachCurrentStoreItemsExpanded', val))" class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                <button type="button" @click="expandedItems = !expandedItems" class="w-full p-5 border-b border-slate-200 bg-slate-50 flex items-center justify-between hover:bg-slate-100 transition-colors focus:outline-none">
                    <div class="flex items-center gap-3">
                        <h3 class="text-base font-black uppercase tracking-tight text-slate-900">Current Store Items</h3>
                        <svg class="w-5 h-5 text-slate-400 transition-transform duration-200" :class="expandedItems ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                    <span class="text-2xl font-black text-primary">{{ $store->items->count() }}</span>
                </button>
                <div x-show="expandedItems" x-cloak x-data="{ search: '' }">
                    <div id="coach-current-store-items-container">
                    <div class="p-5 bg-slate-50">
                        @if($store->items->isNotEmpty())
                            <div class="mb-4">
                                <div class="relative w-full max-w-md">
                                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                    <input type="text" x-model="search" placeholder="Search store items..." class="pl-9 pr-10 py-2 bg-white border border-slate-300 rounded-lg text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none shadow-sm w-full">
                                    <button type="button" x-show="search !== ''" @click="search = ''" x-cloak class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 focus:outline-none">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>
                            </div>
                            <div id="coach-sortable-list" class="space-y-3">
                                <form id="bulk-markup-form" action="{{ route('coach.store.items.bulk-markup', $store) }}" method="POST">
                                    @csrf
                                </form>
                                @foreach($store->items as $item)
                                <div x-data="{ itemName: {{ json_encode(strtolower($item->name)) }} }" x-show="search === '' || itemName.includes(search.toLowerCase())" class="flex items-center justify-between p-3 bg-white border border-slate-200 rounded-lg shadow-sm group hover:border-primary transition-colors bg-white">
                                    <div class="flex items-center gap-4 flex-1">
                                        <div class="cursor-move text-slate-300 hover:text-slate-500 transition-colors px-1" title="Drag to reorder">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8h16M4 16h16"/></svg>
                                        </div>
                                        @php
                                            $imageSrc = null;
                                            if (!empty($item->image_paths)) {
                                                $imageSrc = $item->image_paths[0];
                                            } elseif ($item->image_url) {
                                                $imageSrc = $item->image_url;
                                            } elseif ($item->designCatalog && !empty($item->designCatalog->image_paths)) {
                                                $imageSrc = $item->designCatalog->image_paths[0];
                                            }
                                        @endphp
                                        <div class="w-16 h-16 rounded overflow-hidden flex-shrink-0 border border-slate-200 bg-slate-50 flex items-center justify-center">
                                            @if($imageSrc)
                                                <img src="{{ Str::startsWith($imageSrc, 'http') || Str::startsWith($imageSrc, '/storage') ? asset($imageSrc) : asset('storage/' . $imageSrc) }}" class="w-full h-full object-cover">
                                            @else
                                                <span class="text-[10px] text-slate-400 font-bold uppercase">No Img</span>
                                            @endif
                                        </div>
                                        <div class="flex-1 pr-3">
                                        <div class="text-base font-bahnschrift font-semibold tracking-wide text-slate-900">{{ $item->name }}</div>
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mt-1 flex gap-3 flex-wrap">
                                            <span>Type: <span class="text-primary">{{ $item->designCatalog ? $item->designCatalog->type_label : implode(', ', array_map(fn($t) => str_replace('_', ' ', $t), $item->types ?? [])) }}</span></span>
                                            <span>Manufacturer's Price: <span class="text-slate-700">${{ number_format($item->wholesale_price, 2) }}</span></span>
                                            <span>Store Price: <span class="text-green-700">${{ number_format($item->retail_price, 2) }}</span></span>
                                        </div>
                                        <div class="mt-2">
                                            <div class="flex flex-wrap items-end gap-2">
                                                <div>
                                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Enter your retail price ($)</label>
                                                    <input
                                                        type="number"
                                                        form="bulk-markup-form"
                                                        name="items[{{ $item->id }}][retail_price]"
                                                        min="{{ $item->wholesale_price }}"
                                                        step="0.01"
                                                        value="{{ number_format($item->retail_price, 2, '.', '') }}"
                                                        class="w-24 bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 text-xs text-slate-900 focus:border-primary focus:outline-none"
                                                    >
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Sort Order</label>
                                                    <input
                                                        type="number"
                                                        form="bulk-markup-form"
                                                        name="items[{{ $item->id }}][sort_order]"
                                                        value="{{ $item->sort_order }}"
                                                        class="coach-sort-order-input w-16 bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 text-xs text-slate-900 focus:border-primary focus:outline-none"
                                                    >
                                                </div>
                                            </div>
                                            </div>
                                        </div>
                                    </div>
                                    <form action="{{ route('coach.store.item.remove', $item) }}" method="POST" onsubmit="event.preventDefault(); if(confirm('Remove this item from your store?')) { let form = this; let row = form.closest('.flex.items-center.justify-between'); if(row) row.style.opacity = '0.5'; fetch(form.action, { method: 'POST', body: new FormData(form), headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'} }).then(res => { if(res.ok) { window.dispatchEvent(new CustomEvent('item-removed', { detail: { id: {{ $item->design_catalog_id }} } })); fetch(window.location.href).then(r => r.text()).then(html => { const doc = new DOMParser().parseFromString(html, 'text/html'); const list = document.querySelector('#coach-current-store-items-container'); if (list && doc.querySelector('#coach-current-store-items-container')) list.innerHTML = doc.querySelector('#coach-current-store-items-container').innerHTML; }); } else { if(row) row.style.opacity = '1'; } }) }">
                                        @csrf
                                        <button type="submit" class="text-white transition-colors px-3 py-1.5 bg-slate-900 border border-slate-900 rounded-lg hover:bg-black flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                            Remove
                                        </button>
                                    </form>
                                </div>
                                @endforeach
                                <div class="mt-4 flex justify-end">
                                    <button type="submit" form="bulk-markup-form" class="px-5 py-2.5 bg-secondary text-white text-sm font-bold uppercase tracking-wider rounded-lg hover:bg-[#a11825] transition-colors shadow-sm">
                                        Save All Changes
                                    </button>
                                </div>
                            </div>
                            </form>
                        @else
                            <p class="text-xs text-slate-400 text-center py-4">No items added to store yet.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        </div> <!-- Close left column -->

        {{-- RIGHT: Team Builder --}}
        <div class="space-y-5">
            {{-- Public Link --}}
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-5">
                <h3 class="text-sm font-black uppercase tracking-tight text-slate-900 mb-3">Parent Order Link</h3>
                @if(!$store->pricing_approved)
                    <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 text-xs text-amber-800 font-medium">
                        ⚠ Store link is locked. You must approve the pricing structure before sharing the link with parents.
                    </div>
                @else
                    <div class="flex gap-2">
                        <input type="text" readonly value="{{ url('/store/' . $store->slug) }}" class="flex-1 bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-xs text-slate-700 focus:outline-none" id="storeUrl">
                        <button onclick="const input = document.getElementById('storeUrl'); input.select(); if(navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(input.value); } else { document.execCommand('copy'); } this.textContent = 'Copied!'; setTimeout(() => this.textContent = 'Copy', 2000)" class="px-3 py-2 bg-secondary text-white text-xs font-bold rounded-lg hover:bg-[#a11825] transition-colors">Copy</button>
                    </div>
                    <p class="text-[10px] text-slate-500 mt-2">Share this link with your athletes and parents.</p>
                @endif
            </div>

            {{-- Branding & Artwork --}}
            @if(!$isLocked)
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-200 bg-slate-50">
                    <h3 class="text-sm font-black uppercase tracking-tight text-slate-900">Branding & Artwork</h3>
                    <p class="text-xs text-slate-500 mt-1">Customize how your store appears to parents.</p>
                </div>

                {{-- Store Logo --}}
                <div class="p-5 border-b border-slate-100">
                    <h4 class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-3">Store Logo (Circle Display)</h4>
                    <form action="{{ route('coach.store.logo', $store) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="flex items-center gap-4 mb-3">
                            <div class="w-12 h-12 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center overflow-hidden flex-shrink-0">
                                @php
                                    $currentStoreLogo = $store->effective_logo_path;
                                @endphp
                                @if($currentStoreLogo)
                                    <img src="{{ Str::startsWith($currentStoreLogo, 'http') ? $currentStoreLogo : asset('storage/' . $currentStoreLogo) }}" alt="Logo" class="w-full h-full object-cover">
                                @else
                                    <span class="text-lg font-black text-slate-400">{{ substr($store->name ?? $user->organization ?? $user->name, 0, 1) }}</span>
                                @endif
                            </div>
                            <div class="flex-1 flex gap-2 flex-col sm:flex-row">
                                <input type="file" name="logo" accept="image/jpeg,image/png,image/webp" required class="flex-1 block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:uppercase file:tracking-wider file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 border border-slate-300 rounded-lg bg-white focus:outline-none">
                                <button type="submit" class="px-4 py-2 bg-secondary text-white text-xs font-bold uppercase rounded-lg hover:bg-[#a11825] transition-colors">Save Store Logo</button>
                            </div>
                        </div>
                        <p class="text-[10px] text-slate-500">Max 5MB. Square PNG with transparent background recommended. This updates the logo for <strong>{{ $store->name }}</strong> only.</p>
                        @error('logo')<p class="text-red-500 text-[10px] mt-1 font-bold">{{ $message }}</p>@enderror
                    </form>
                </div>

                {{-- Store Cover --}}
                <div class="p-5">
                    <h4 class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-3">Store Cover Image (Wide Display)</h4>
                    @if($store->cover_image_path)
                        <div class="w-full aspect-[4/1] rounded-xl border-2 border-slate-200 overflow-hidden relative group mb-4 bg-slate-950">
                            <img src="{{ Storage::url($store->cover_image_path) }}" alt="Cover" class="w-full h-full object-cover">
                            <div class="absolute inset-0 bg-slate-900/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                <span class="text-white text-xs font-bold uppercase tracking-wider bg-black/50 px-3 py-1 rounded-full backdrop-blur-sm">Current Cover</span>
                            </div>
                        </div>
                    @endif
                    <div x-data="imageCropper('{{ route('coach.store.cover', $store) }}', 4 / 1)">
                                            <form x-ref="form" action="{{ route('coach.store.cover', $store) }}" method="POST" enctype="multipart/form-data" class="flex flex-col sm:flex-row gap-3">
                                                @csrf
                                                <input type="file" name="cover_image" x-ref="fileInput" @change="fileSelected" accept="image/jpeg,image/png,image/jpg,image/webp" required class="block w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-bold file:uppercase file:tracking-wider file:bg-primary/10 file:text-primary hover:file:bg-primary/20 transition-colors">
                                                <button type="submit" x-show="!isCropping" class="px-5 py-2 bg-slate-900 text-white text-xs font-bold uppercase tracking-wider rounded-lg hover:bg-slate-800 transition-colors shadow-sm whitespace-nowrap">Upload Cover</button>
                                            </form>
                                            <p class="text-[10px] text-slate-400 mt-2">Recommended: Wide 4:1 banner (e.g. 1200×300 or 1600×400). Max 5MB. You can crop it after selecting.</p>
                                            @error('cover_image')<p class="text-red-500 text-[10px] mt-1 font-bold">{{ $message }}</p>@enderror

                        <!-- Cropper Modal -->
                        <div x-show="isCropping" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center p-4">
                            <div class="absolute inset-0 bg-slate-900/80 backdrop-blur-sm" @click="cancelCrop"></div>
                            <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden">
                                <div class="p-4 border-b border-slate-200 flex justify-between items-center bg-slate-50">
                                    <h3 class="font-black uppercase tracking-tight text-slate-900 text-lg">Crop Cover Image</h3>
                                    <button type="button" @click="cancelCrop" class="text-slate-400 hover:text-slate-900 transition-colors focus:outline-none">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>
                                <div class="bg-slate-900 flex-1 w-full h-[60vh] relative overflow-hidden flex items-center justify-center">
                                    <img x-ref="imageElement" class="block max-w-full max-h-full">
                                </div>
                                <div class="p-4 border-t border-slate-200 bg-slate-50 flex justify-end gap-3">
                                    <button type="button" @click="cancelCrop" class="px-5 py-2.5 text-sm font-bold text-slate-600 hover:text-slate-900 transition-colors focus:outline-none">Cancel</button>
                                    <button type="button" @click="saveCrop" class="px-6 py-2.5 bg-primary text-white text-sm font-bold uppercase tracking-wider rounded-lg hover:bg-[#a11825] transition-colors shadow-sm focus:outline-none flex items-center gap-2" :disabled="isSaving">
                                        <svg x-show="isSaving" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                        <span x-text="isSaving ? 'Saving...' : 'Apply Crop & Upload'"></span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            {{-- Payment, Production & Delivery Notes --}}
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden mb-6">
                <div class="p-5 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-black uppercase tracking-tight text-slate-900">Payment Collection Method</h3>
                        <p class="text-xs text-slate-500 mt-1">Payment configuration for this team store.</p>
                    </div>
                    @if($store->isCheckPayment())
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-blue-100 text-blue-800 border border-blue-200">
                            📑 Super Admin Managed
                        </span>
                    @endif
                </div>
                <div class="p-5">
                    @if($store->isCheckPayment())
                        <div class="flex items-start gap-3.5 p-4 rounded-xl bg-blue-50/70 border border-blue-200">
                            <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center text-lg flex-shrink-0 font-black shadow-sm">
                                📑
                            </div>
                            <div>
                                <span class="block text-xs font-black uppercase tracking-wider text-blue-900">Pay by Check (Assigned by Super Admin)</span>
                                <p class="text-xs text-blue-800 mt-1 leading-relaxed">
                                    Payment requirements have been waived for your school. You can finalize and submit your team orders for production without requiring online parent payments; your school or athletic program can mail the check directly to Commission Apparel upon receipt of items.
                                </p>
                                <p class="text-[11px] text-blue-600 font-semibold mt-2">
                                    Note: This payment method was granted and configured by Commission Apparel Super Admin. If you have questions or need this changed, please contact Super Admin support.
                                </p>
                            </div>
                        </div>
                    @elseif($store->isOnlinePayment())
                        <div class="flex items-start gap-3.5 p-4 rounded-xl bg-emerald-50/70 border border-emerald-200">
                            <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-lg flex-shrink-0 font-black shadow-sm">
                                💳
                            </div>
                            <div>
                                <span class="block text-xs font-black uppercase tracking-wider text-emerald-900">Online Credit Card Payment (Stripe Checkout)</span>
                                <p class="text-xs text-emerald-800 mt-1 leading-relaxed">
                                    Your store has been moved to <strong>Online Credit Card Payment</strong> by Commission Apparel Super Admin. Parents pay securely online via Stripe checkout upon placing their orders.
                                </p>
                                <p class="text-[11px] text-emerald-600 font-semibold mt-2">
                                    Note: Payment method is managed by Super Admin. If you need to switch back to Cash Collection, please contact Super Admin support.
                                </p>
                            </div>
                        </div>
                    @else
                        <div class="flex items-start gap-3.5 p-4 rounded-xl bg-amber-50/70 border border-amber-200">
                            <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-lg flex-shrink-0 font-black shadow-sm">
                                💵
                            </div>
                            <div>
                                <span class="block text-xs font-black uppercase tracking-wider text-amber-900">Cash Collection (Default)</span>
                                <p class="text-xs text-amber-800 mt-1 leading-relaxed">
                                    Your store is set to <strong>Cash Collection</strong>. You collect funds from parents directly, and Commission Apparel invoices you for the manufacturing total when your master order is finalized.
                                </p>
                                <p class="text-[11px] text-amber-700 font-semibold mt-2">
                                    Note: To enable Online Credit Card Payment (Stripe Checkout) for this store, please contact Commission Apparel Super Admin.
                                </p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Team Builder: Add Items --}}
            @if(!$isLocked)
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-200 bg-slate-50">
                    <h3 class="text-sm font-black uppercase tracking-tight text-slate-900">Store Builder</h3>
                    <p class="text-xs text-slate-500 mt-1">Add your approved custom designs to the store.</p>
                </div>
                <div class="p-5">
                    @if($assignedDesigns->isEmpty())
                        <div class="text-center py-6">
                            <p class="text-sm text-slate-500 font-medium">No designs in the catalog yet.</p>
                        </div>
                    @else
                        <div x-data="{ catalogOpen: localStorage.getItem('coachCatalogOpen') === 'true' }" x-init="$watch('catalogOpen', val => localStorage.setItem('coachCatalogOpen', val))" class="mb-8">
                            <div class="flex items-center justify-between bg-slate-50 border border-slate-200 rounded-xl p-5 shadow-sm">
                                <div>
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900">Your Assigned Designs</h4>
                                    <p class="text-[10px] text-slate-500 mt-1">Browse and add custom designs to your team store.</p>
                                </div>
                                <button type="button" @click="catalogOpen = true" class="px-5 py-2.5 bg-secondary text-white text-xs font-bold uppercase tracking-wider rounded-lg hover:bg-[#a11825] transition-colors shadow-sm flex items-center gap-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                    Browse Catalog
                                </button>
                            </div>

                            <!-- Catalog Modal -->
                            <div x-show="catalogOpen" x-cloak class="fixed inset-0 z-50 flex justify-center items-center">
                                <!-- Backdrop -->
                                <div x-show="catalogOpen" x-transition.opacity @click="catalogOpen = false" class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm"></div>

                                <!-- Modal Content -->
                                <div x-show="catalogOpen"
                                     x-transition:enter="transition ease-out duration-300 transform"
                                     x-transition:enter-start="opacity-0 translate-y-8 scale-95"
                                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                     x-transition:leave="transition ease-in duration-200 transform"
                                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                     x-transition:leave-end="opacity-0 translate-y-8 scale-95"
                                     class="relative w-full max-w-6xl max-h-[90vh] bg-slate-50 rounded-2xl shadow-2xl flex flex-col mx-4 overflow-hidden">

                                    <!-- Header -->
                                    <div class="flex items-center justify-between p-6 bg-white border-b border-slate-200">
                                        <div>
                                            <h2 class="text-xl font-black uppercase tracking-tight text-slate-900">Assigned Design Catalog</h2>
                                            <p class="text-[10px] text-slate-500 mt-1 uppercase tracking-wider font-bold">Parents will not see your wholesale costs</p>
                                        </div>
                                        <button type="button" @click="catalogOpen = false" class="text-slate-400 hover:text-slate-900 p-2 rounded-lg hover:bg-slate-100 transition-colors">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </div>

                                    <!-- Grid Container -->
                                    <div class="flex-1 overflow-y-auto p-4 md:p-6">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                                            @forelse($assignedDesigns->sortByDesc('id') as $design)
                                                @php
                                                    $alreadyAdded = $store->items->pluck('design_catalog_id')->contains($design->id);
                                                @endphp
                                                <div x-data="{ added: {{ $alreadyAdded ? 'true' : 'false' }}, submitting: false }" @item-removed.window="if($event.detail.id == {{ $design->id }}) added = false" class="flex flex-col group transition-opacity duration-300" :class="added ? 'opacity-80' : ''">
                                                    <!-- Image Hero -->
                                                    <div class="aspect-[4/5] bg-white rounded-2xl relative overflow-hidden transition-colors flex items-center justify-center" :class="added ? 'ring-2 ring-secondary ring-offset-2' : ''">
                                                        @if(!empty($design->image_paths))
                                                            @if(count($design->image_paths) > 1)
                                                                <div class="w-full h-full relative group/slider" x-data="{ imgIdx: 0, imgs: {{ json_encode($design->image_paths) }}, imgInterval: null }" @mouseenter="imgInterval = setInterval(() => { imgIdx = (imgIdx + 1) % imgs.length }, 1500)" @mouseleave="clearInterval(imgInterval); imgIdx = 0">
                                                                    <img :src="imgs[imgIdx]" alt="" class="w-full h-full object-cover object-top transition-opacity duration-300">

                                                                    <!-- Manual Navigation Arrows -->
                                                                    <button type="button" @click.stop="imgIdx = (imgIdx - 1 + imgs.length) % imgs.length; clearInterval(imgInterval)" class="absolute left-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-white/80 text-slate-700 flex items-center justify-center shadow hover:bg-white transition-colors lg:opacity-0 lg:group-hover/slider:opacity-100 focus:outline-none">
                                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                                                    </button>
                                                                    <button type="button" @click.stop="imgIdx = (imgIdx + 1) % imgs.length; clearInterval(imgInterval)" class="absolute right-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-white/80 text-slate-700 flex items-center justify-center shadow hover:bg-white transition-colors lg:opacity-0 lg:group-hover/slider:opacity-100 focus:outline-none">
                                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                                                    </button>

                                                                    <div class="absolute bottom-3 left-0 right-0 flex justify-center gap-1.5 z-10">
                                                                        <template x-for="(img, idx) in imgs" :key="idx">
                                                                            <button type="button" @click.stop="imgIdx = idx; clearInterval(imgInterval)" class="w-1.5 h-1.5 rounded-full transition-colors shadow-sm focus:outline-none" :class="idx === imgIdx ? 'bg-secondary' : 'bg-white/60'"></button>
                                                                        </template>
                                                                    </div>
                                                                </div>
                                                            @else
                                                                <img src="{{ $design->image_paths[0] }}" alt="" class="w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-500">
                                                            @endif
                                                        @elseif($design->image_url)
                                                            <img src="{{ $design->image_url }}" alt="" class="w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-500">
                                                        @else
                                                            <div class="text-slate-400 font-medium text-xs">No Image</div>
                                                        @endif
                                                    </div>

                                                    <!-- Card Content -->
                                                    <div class="pt-4 flex flex-col text-center items-center">
                                                        <span class="text-base font-medium text-red-600 mb-1">{{ $design->type_label }}</span>
                                                        <h3 class="text-lg font-bahnschrift font-semibold tracking-wide text-slate-900 mb-1 line-clamp-2" title="{{ $design->name }}">{{ $design->name }}</h3>
                                                        <div class="text-base text-slate-500 mb-3">Base Cost: <span class="text-slate-900 font-medium">${{ number_format($design->wholesale_price, 2) }}</span></div>

                                                        <div class="mt-auto w-full">
                                                            <template x-if="added">
                                                                <div class="w-full py-2.5 bg-secondary/10 text-secondary text-[11px] font-black uppercase tracking-widest rounded-xl text-center shadow-sm flex items-center justify-center gap-2">
                                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                                                    Added
                                                                </div>
                                                            </template>
                                                            <template x-if="!added">
                                                                <form action="{{ route('coach.store.item.add', $store) }}" method="POST" @submit.prevent="if(!submitting) { submitting = true; fetch($el.action, { method: 'POST', body: new FormData($el), headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'} }).then(res => { if(res.ok) { added = true; fetch(window.location.href).then(r => r.text()).then(html => { const doc = new DOMParser().parseFromString(html, 'text/html'); const list = document.querySelector('#coach-current-store-items-container'); if (list && doc.querySelector('#coach-current-store-items-container')) list.innerHTML = doc.querySelector('#coach-current-store-items-container').innerHTML; }); } else { alert('Error adding item'); } submitting = false; }) }">
                                                                    @csrf
                                                                    <input type="hidden" name="design_catalog_id" value="{{ $design->id }}">
                                                                    <div class="flex items-center justify-center gap-2 mb-3">
                                                                        <label class="text-sm font-bold text-green-700">Store Price:</label>
                                                                        <input type="number" name="retail_price" value="{{ number_format($design->wholesale_price, 2, '.', '') }}" min="{{ $design->wholesale_price }}" step="0.01" class="w-20 px-2 py-1 text-sm border-2 border-green-600 rounded focus:outline-none focus:border-green-700 text-slate-900 font-medium text-center">
                                                                    </div>
                                                                    <button type="submit" class="w-full py-2.5 bg-white border-2 border-slate-200 hover:border-slate-900 hover:bg-slate-900 hover:text-white text-slate-900 text-[11px] font-black uppercase tracking-widest rounded-xl transition-all" :disabled="submitting" x-text="submitting ? 'Adding...' : 'Add to Store'">
                                                                        Add to Store
                                                                    </button>
                                                                </form>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </div>
                                            @empty
                                                <div class="col-span-full py-12 text-center">
                                                    <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4 border border-slate-200">
                                                        <svg class="w-8 h-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                    </div>
                                                    <h3 class="text-lg font-black text-slate-900 uppercase tracking-tight">No Designs Assigned</h3>
                                                    <p class="text-sm text-slate-500 mt-2 max-w-md mx-auto">You do not currently have any approved designs assigned to your profile. Please contact The Commission Apparel to request designs.</p>
                                                </div>
                                            @endforelse
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                </div>
            </div>
            @else
            <div class="bg-green-50 border border-green-200 rounded-xl p-5 text-sm text-green-800">
                <p class="font-bold uppercase text-sm mb-1">✓ Store Submitted for Production</p>
                <p class="text-xs text-green-700">The master roster has been submitted. No further modifications can be made. Contact The Commission Apparel if corrections are needed.</p>
            </div>
            @endif
        </div>
    </div>
    @endif
</div>

@if($store && in_array($store->status, ['approved', 'submitted_to_admin']))
<div x-show="activeCoachTab === 'sales'" x-cloak class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Total Sales</p>
                <p class="text-3xl font-black text-green-700">${{ number_format($salesSummary['total_sales'], 2) }}</p>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Orders Submitted</p>
                <p class="text-3xl font-black text-slate-900">{{ $salesSummary['orders_count'] }}</p>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Average Order</p>
                <p class="text-3xl font-black text-primary">${{ number_format($salesSummary['average_order_value'], 2) }}</p>
                <p class="text-[10px] uppercase tracking-wider text-slate-500 mt-1">Items sold: {{ $salesSummary['total_items_sold'] }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-white border-2 border-slate-200 rounded-xl shadow-sm p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Due to The Commission Apparel</p>
                <p class="text-3xl font-black text-red-600">${{ number_format($salesSummary['total_wholesale'] ?? 0, 2) }}</p>
            </div>
            <div class="bg-white border-2 border-indigo-200 rounded-xl shadow-sm p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-indigo-900 mb-1">Store Profit</p>
                <p class="text-3xl font-black text-indigo-600">${{ number_format($salesSummary['coach_profit_owed'] ?? $salesSummary['net_proceeds'] ?? 0, 2) }}</p>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-200 bg-slate-50">
                <h3 class="text-sm font-black uppercase tracking-tight text-slate-900">Sales by Parent Order</h3>
            </div>
            @if(empty($salesSummary['order_rows']))
                <div class="p-8 text-center text-sm text-slate-500">No parent orders yet. Share your parent order link to start generating sales.</div>
            @else
                <div class="p-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-12 gap-y-6 max-h-[500px] overflow-y-auto">
                    @foreach($salesSummary['order_rows'] as $row)
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <p class="font-bold text-slate-900 text-sm">{{ $row['athlete_name'] }}</p>
                                <p class="text-[10px] uppercase tracking-wider text-slate-400 mt-0.5">{{ $row['items_count'] }} ITEM(S) · {{ strtoupper($row['submitted_at']->format('M d, Y')) }}</p>
                            </div>
                            <p class="text-sm font-black text-green-700">${{ number_format($row['order_total'], 2) }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endif

<div x-show="activeCoachTab === 'order_status'" x-cloak class="space-y-6">
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-200 bg-slate-50">
            <h2 class="text-xl font-black uppercase tracking-tight text-slate-900">Order Status Tracker</h2>
            <p class="text-sm text-slate-600 mt-1">Track the production status of all your submitted master and direct order batches.</p>
        </div>

        <div class="w-full">
            <div class="grid grid-cols-12 gap-4 px-6 py-3 bg-slate-100 border-b border-slate-200 text-xs font-bold uppercase tracking-wider text-slate-500">
                <div class="col-span-5 md:col-span-4">Order Batch</div>
                <div class="hidden md:block md:col-span-2">Type</div>
                <div class="col-span-2 text-center">Items</div>
                <div class="col-span-3 md:col-span-2">Date Submitted</div>
                <div class="col-span-2 md:col-span-2 text-right">Production Status</div>
            </div>

            <div class="divide-y divide-slate-100">
                @php
                    $allBatches = collect();
                    foreach ($directOrderBatches->filter(fn($v, $k) => $k !== '') as $batchId => $batchOrders) {
                        $allBatches->push(['id' => $batchId, 'orders' => $batchOrders, 'archived' => false]);
                    }
                    foreach ($archivedOrderBatches->filter(fn($v, $k) => $k !== '') as $batchId => $batchOrders) {
                        $allBatches->push(['id' => $batchId, 'orders' => $batchOrders, 'archived' => true]);
                    }
                    $allBatches = $allBatches->sortByDesc(fn($b) => $b['orders']->max(fn($o) => $o->submitted_at ?? $o->paid_at ?? $o->created_at));
                @endphp

                @if($allBatches->isEmpty())
                    <div class="p-12 text-center">
                        <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4 border border-slate-200">
                            <svg class="w-8 h-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                        </div>
                        <h3 class="text-lg font-black text-slate-900 uppercase tracking-tight">No Submitted Orders</h3>
                        <p class="text-sm text-slate-500 mt-2">When you submit a batch of orders, you will be able to track its production status here.</p>
                    </div>
                @else
                    @foreach($allBatches as $batch)
                        @php
                            $batchId = $batch['id'];
                            $batchOrders = $batch['orders'];
                            $isArchived = $batch['archived'];
                            $firstOrder = $batchOrders->first();
                            $status = $firstOrder->status ?? 'Submitted to Admin';
                            $isDirect = $firstOrder->isDirectOrder();
                            $isMaster = !$isDirect;
                            $batchSubmittedDate = $batchOrders->max(fn($o) => $o->submitted_at ?? $o->paid_at ?? $o->created_at);
                            $isBatchCheckPayment = $isMaster ? (bool) ($firstOrder->teamStore?->isCheckPayment()) : ($firstOrder->payment_status === 'not_applicable');
                            $isBatchInHouseUnpaid = $isMaster && $firstOrder->teamStore?->isInHousePayment() && $firstOrder->payment_status !== 'paid';

                            $statusBadge = $isArchived ? 'ARCHIVED' : ($status === 'Shipped' ? 'SHIPPED' : strtoupper($status));
                            $totalItems = $batchOrders->sum(fn($o) => collect(is_array($o->items_json) ? $o->items_json : [])->sum(fn($i) => $i['qty'] ?? 1));

                            $badgeColor = $isArchived ? 'bg-slate-200 text-slate-600' : match($status) {
                                'Submitted to Admin' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
                                'Processing' => 'bg-blue-100 text-blue-800 border-blue-200',
                                'In Production' => 'bg-orange-100 text-orange-800 border-orange-200',
                                'Shipped' => 'bg-green-100 text-green-800 border-green-200',
                                default => 'bg-slate-100 text-slate-800 border-slate-200'
                            };

                            $typeText = $isMaster ? 'MASTER ORDER' : 'DIRECT ORDER';
                            $typeColor = $isMaster ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800';
                            $batchTitle = $isMaster ? ($firstOrder->teamStore?->name ?? 'Store Order Batch') : 'Direct Order Batch';
                        @endphp
                        <div x-data="{ expanded: localStorage.getItem('coachBatchExpanded_{{ $batchId }}') === 'true' }" x-init="$watch('expanded', val => localStorage.setItem('coachBatchExpanded_{{ $batchId }}', val))" class="border-b border-slate-100 last:border-b-0 hover:bg-slate-50 transition-colors">
                            <div @click="expanded = !expanded" class="grid grid-cols-12 gap-4 px-6 py-4 items-center cursor-pointer">
                                <div class="col-span-5 md:col-span-4 flex items-center gap-3">
                                    <svg class="w-4 h-4 text-slate-400 transition-transform" :class="expanded ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    <div>
                                        <div class="font-bold text-slate-900 text-sm">{{ $batchTitle }}</div>
                                        @if($isDirect && $firstOrder->teamStore)
                                            <div class="text-[11px] font-semibold text-primary truncate">{{ $firstOrder->teamStore->name }}</div>
                                        @endif
                                        <div class="text-xs text-slate-500">{{ $batchOrders->count() }} Athlete(s)</div>
                                    </div>
                                </div>
                                <div class="hidden md:flex md:col-span-2">
                                    <span class="text-[10px] font-bold {{ $typeColor }} px-2.5 py-0.5 rounded-md uppercase tracking-wider">{{ $typeText }}</span>
                                </div>
                                <div class="col-span-2 text-center text-sm font-bold text-slate-900">
                                    {{ $totalItems }}
                                </div>
                                <div class="col-span-3 md:col-span-2 text-sm text-slate-600">
                                    {{ $batchSubmittedDate?->format('M d, Y') ?? '—' }}
                                </div>
                                <div class="col-span-2 md:col-span-2 text-right flex flex-col items-end gap-1">
                                    <span class="{{ $badgeColor }} text-[10px] font-black uppercase tracking-wider px-3 py-1 rounded-full border">{{ $statusBadge }}</span>
                                    @if($firstOrder->payment_status === 'paid')
                                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-green-700 bg-green-50 px-2 py-0.5 rounded-full border border-green-200">
                                            <svg class="w-3 h-3 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                            PAID
                                        </span>
                                    @elseif($isBatchCheckPayment)
                                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-blue-700 bg-blue-50 px-2 py-0.5 rounded-full border border-blue-200">
                                            Pay by Check
                                        </span>
                                    @elseif($isBatchInHouseUnpaid)
                                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-800 bg-amber-50 px-2 py-0.5 rounded-full border border-amber-300">
                                            Payment Due
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div x-show="expanded" x-collapse class="px-6 pb-4 bg-slate-50/50 border-t border-slate-200 pt-6">
                                @php
                                    $financials = \App\Models\ParentOrder::calculateBatchFinancials($batchOrders, $isMaster ? $firstOrder->teamStore : null);
                                @endphp
                                <div class="flex flex-col lg:flex-row gap-6">
                                    <div class="lg:w-2/3 space-y-6">
                                        <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                                            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                                <div>
                                                    <h3 class="text-sm font-black uppercase tracking-wider text-slate-900">Placed Orders</h3>
                                                </div>
                                                <div class="flex items-center gap-4">
                                                    <div class="text-xs font-bold text-slate-500">{{ $batchOrders->count() }} Orders</div>
                                                    <div class="flex flex-wrap gap-2">
                                                        <a href="{{ route('coach.direct-order.export-manufacturer', $batchId) }}" class="px-3 py-1.5 bg-emerald-600 text-white text-[11px] font-bold uppercase tracking-wide rounded hover:bg-emerald-700 transition-colors flex items-center gap-2 shadow-sm whitespace-nowrap" title="Download Visual Excel with Product Photos & Size Matrix">
                                                            📊 Visual Excel
                                                        </a>
                                                        <a href="{{ route('coach.direct-order.export', $batchId) }}" class="px-3 py-1.5 bg-white border border-slate-300 text-slate-700 text-[11px] font-bold uppercase tracking-wide rounded hover:bg-slate-50 transition-colors flex items-center gap-2 shadow-sm whitespace-nowrap">
                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                                                            Roster CSV
                                                        </a>
                                                        @if(!$isArchived)
                                                        <form action="{{ route('coach.direct-order.archive', $batchId) }}" method="POST" onsubmit="return confirm('Archive this batch? You can still view it in the archived section.')">
                                                            @csrf
                                                            <button type="submit" class="px-3 py-1.5 bg-slate-900 border border-slate-900 text-white text-[11px] font-bold uppercase tracking-wide rounded hover:bg-slate-800 transition-colors flex items-center gap-2 shadow-sm whitespace-nowrap">
                                                                Archive
                                                            </button>
                                                        </form>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="divide-y divide-slate-100">
                                                @foreach($batchOrders as $order)
                                                    <div class="p-6 hover:bg-slate-50 transition-colors group">
                                                        <div class="flex flex-wrap md:flex-nowrap justify-between gap-4">
                                                            <div class="w-full md:w-auto">
                                                                <div class="font-bold text-slate-900">{{ $order->athlete_first_name }} {{ $order->athlete_last_name }}</div>
                                                                <div class="text-xs text-slate-500 mt-1 flex gap-3">

                                                                </div>
                                                            </div>
                                                            <div class="w-full md:w-auto space-y-2 flex-grow">
                                                                @foreach(is_array($order->items_json) ? $order->items_json : [] as $item)
                                                                    <div class="text-sm flex justify-between bg-white border border-slate-100 p-2 rounded items-center">
                                                                        <div>
                                                                            <div class="text-slate-700 font-medium truncate pr-4 max-w-[200px]">{{ $item['name'] ?? 'Item' }} @if(isset($item['gender'])) <span class="text-[10px] text-slate-400 font-normal ml-1">({{ $item['gender'] }})</span> @endif</div>
                                                                            @if(!empty($item['components']) && is_array($item['components']))
                                                                                <div class="text-[11px] text-slate-500 mt-0.5">
                                                                                    @foreach($item['components'] as $comp)
                                                                                        <span>{{ $comp['name'] ?? '' }}: <strong>{{ $comp['size'] ?? '' }}</strong></span>@if(!$loop->last), @endif
                                                                                    @endforeach
                                                                                </div>
                                                                            @endif
                                                                        </div>
                                                                        <div class="text-slate-500 text-right whitespace-nowrap flex items-center">
                                                                            @if(!empty($item['sizes']))
                                                                                @foreach($item['sizes'] as $sizeType => $size)
                                                                                    <span class="mr-2 border-r border-slate-200 pr-2 last:border-0 last:mr-0 last:pr-0">
                                                                                        {{ $sizeType === 'default' ? '' : \App\Models\DesignCatalog::formatTypeLabel($sizeType).':' }} <strong>{{ $size }}</strong>
                                                                                    </span>
                                                                                @endforeach
                                                                            @elseif(!empty($item['size']))
                                                                                <span class="mr-2 border-r border-slate-200 pr-2 last:border-0 last:mr-0 last:pr-0"><strong>{{ $item['size'] }}</strong></span>
                                                                            @endif
                                                                            <span class="ml-2 bg-slate-100 px-2 py-0.5 rounded font-bold text-slate-700">Qty: {{ $item['qty'] ?? 1 }}</span>
                                                                        </div>
                                                                    </div>
                                                                @endforeach
                                                                @if($order->special_notes)
                                                                    <div class="text-xs text-slate-600 bg-yellow-50 p-2 rounded border border-yellow-100 mt-2">
                                                                        <strong class="text-yellow-800">Note:</strong> {{ $order->special_notes }}
                                                                    </div>
                                                                @endif
                                                            </div>
                                                            @if($status === 'Draft' || $status === 'Submitted to Admin')
                                                            <div class="w-full md:w-auto flex md:flex-col gap-2 items-end justify-start">
                                                                <a href="{{ route('coach.order.edit', $order) }}" class="px-4 py-2 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 hover:text-primary rounded-lg text-xs font-bold uppercase transition-colors shadow-sm whitespace-nowrap">Edit</a>
                                                            </div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                    <div class="lg:w-1/3">
                                        <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden sticky top-6">
                                            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
                                                <h3 class="text-sm font-black uppercase tracking-wider text-slate-900">Batch Summary</h3>
                                            </div>
                                            @php
                                                $isOnlinePayment = $isMaster
                                                    ? ($firstOrder->teamStore?->isOnlinePayment() || ($financials['total_online_paid'] ?? 0) > 0)
                                                    : ($firstOrder->payment_status === 'paid' || $firstOrder->stripe_session_id || ($financials['total_online_paid'] ?? 0) > 0);
                                                $isCheckPayment = $isBatchCheckPayment;
                                                $isTaxExempt = $isMaster ? (bool) ($firstOrder->teamStore?->isTaxExempt()) : (bool) ($firstOrder->user?->is_tax_exempt);
                                            @endphp
                                            <div class="p-6 space-y-3">
                                                <div class="flex justify-between text-sm"><span class="text-slate-500">Coach</span><span class="font-bold text-slate-900 text-right">{{ $firstOrder->user->first_name ?? $firstOrder->teamStore?->user?->first_name ?? 'Unknown' }} {{ $firstOrder->user->last_name ?? $firstOrder->teamStore?->user?->last_name ?? '' }}<br><span class="text-xs font-normal text-slate-500">{{ $firstOrder->teamStore?->name ?? $firstOrder->user->organization ?? '' }}</span></span></div>
                                                <div class="flex justify-between text-sm"><span class="text-slate-500">Submitted</span><span class="font-bold text-slate-900">{{ $batchSubmittedDate?->format('M d, Y') ?? '—' }}</span></div>
                                                <div class="flex justify-between text-sm"><span class="text-slate-500">Payment Mode</span>
                                                    <span class="font-bold text-slate-900 uppercase text-xs">{{ $isOnlinePayment ? 'Online (Stripe)' : ($isCheckPayment ? 'Pay by Check' : 'In-House') }}</span>
                                                </div>
                                                <div class="flex justify-between text-sm"><span class="text-slate-500">Athletes Ordered</span><span class="font-bold text-slate-900">{{ $batchOrders->count() }}</span></div>
                                                <div class="flex justify-between text-sm"><span class="text-slate-500">Total Items</span><span class="font-bold text-slate-900">{{ $financials['total_items_sold'] ?? 0 }}</span></div>
                                                
                                                <div class="pt-3 mt-3 border-t border-slate-200 space-y-2.5">
                                                    <div class="flex justify-between text-sm"><span class="text-slate-500">Total Sales</span><span class="font-bold text-slate-900">${{ number_format($financials['total_sales'] ?? 0, 2) }}</span></div>
                                                    <div class="flex justify-between text-sm"><span class="text-slate-500">Average order</span><span class="font-bold text-slate-900">${{ number_format($financials['average_order_value'] ?? 0, 2) }}</span></div>
                                                    @if(($financials['deposit_credit_applied'] ?? 0) > 0)
                                                        <div class="flex justify-between text-sm"><span class="text-emerald-700 font-bold">Upfront Deposit Credit Applied</span><span class="font-bold text-emerald-700">-${{ number_format($financials['deposit_credit_applied'], 2) }}</span></div>
                                                    @endif
                                                    @if(($financials['total_online_paid'] ?? 0) > 0)
                                                        <div class="flex justify-between text-sm">
                                                            <span class="text-slate-500">Sales Tax {{ $isTaxExempt ? '(501(c)(3) Waived)' : '(7.5%)' }}</span>
                                                            <span class="font-bold {{ $isTaxExempt ? 'text-blue-700' : 'text-slate-700' }}">${{ number_format($financials['total_tax'] ?? 0, 2) }}</span>
                                                        </div>
                                                        <div class="flex justify-between text-sm"><span class="text-slate-500">Processing Fee (Stripe)</span><span class="font-bold text-slate-600">${{ number_format($financials['total_fees'] ?? 0, 2) }}</span></div>
                                                        <div class="flex justify-between text-sm pt-1 border-t border-slate-100"><span class="font-bold text-emerald-600">Online Payment (Stripe)</span><span class="font-bold text-emerald-600">${{ number_format($financials['total_online_paid'] ?? 0, 2) }}</span></div>
                                                    @else
                                                        @php
                                                            $estTaxRate = $isTaxExempt ? 0.00 : (float) config('services.stripe.tax_rate', 0.075);
                                                            $estTaxBase = (!$isMaster || $firstOrder->teamStore?->isInHousePayment()) ? (float) ($financials['total_wholesale'] ?? 0) : (float) ($financials['total_sales'] ?? 0);
                                                            $estimatedSalesTax = ($financials['total_tax'] ?? 0) > 0
                                                                ? (float) $financials['total_tax']
                                                                : ($isTaxExempt ? 0.00 : round($estTaxBase * $estTaxRate, 2));
                                                        @endphp
                                                        <div class="flex justify-between text-sm">
                                                            <span class="text-slate-500">Estimated Sales Tax {{ $isTaxExempt ? '(501(c)(3) Waived)' : '(7.5%)' }}</span>
                                                            <span class="font-bold {{ $isTaxExempt ? 'text-blue-700' : 'text-slate-700' }}">${{ number_format($estimatedSalesTax, 2) }}</span>
                                                        </div>
                                                    @endif
                                                    <div class="flex justify-between text-sm pt-1 border-t border-slate-100"><span class="font-bold text-secondary">Due to TCA</span><span class="font-bold text-secondary">${{ number_format($financials['total_wholesale'] ?? 0, 2) }}</span></div>
                                                    @if($isMaster || ($financials['coach_profit_owed'] ?? 0) > 0)
                                                        <div class="flex justify-between text-sm pt-1.5 border-t border-slate-100"><span class="text-indigo-900 font-bold">Store Profit Owed</span><span class="font-black text-indigo-600">${{ number_format($financials['coach_profit_owed'] ?? $financials['net_proceeds'] ?? 0, 2) }}</span></div>
                                                    @endif
                                                    @if($isBatchInHouseUnpaid && $firstOrder->teamStore && ($financials['total_wholesale'] ?? 0) > 0)
                                                        <div class="pt-3 mt-2 border-t border-slate-200">
                                                            <form action="{{ route('coach.store.batch.pay', [$firstOrder->teamStore, $batchId]) }}" method="POST">
                                                                @csrf
                                                                <button type="submit" class="w-full py-2.5 px-4 bg-secondary hover:bg-[#a11825] text-white text-xs font-black uppercase tracking-wider rounded-lg transition-colors shadow-sm cursor-pointer">
                                                                    Pay Manufacturing Balance (${{ number_format($financials['total_wholesale'] ?? 0, 2) }} + Fees)
                                                                </button>
                                                            </form>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const el = document.getElementById('coach-sortable-list');
        if (el) {
            new Sortable(el, {
                animation: 150,
                handle: '.cursor-move',
                ghostClass: 'bg-slate-50',
                onEnd: function () {
                    const inputs = Array.from(el.querySelectorAll('.coach-sort-order-input'));
                    inputs.forEach((input, index) => {
                        input.value = index + 1;
                    });
                }
            });
        }
    });
</script>
@endsection
