@extends('layouts.app')
@section('title', 'Lead Details: ' . ($lead->organization_name ?: trim("{$lead->first_name} {$lead->last_name}")) . ' | The Commission Apparel')

@section('content')
@php
    $displayName = trim("{$lead->first_name} {$lead->last_name}");
    $effectiveStatus = $lead->effectiveLeadStatus();
    $badgeClasses = \App\Models\QuoteRequest::leadStatusBadgeClasses($effectiveStatus);
    $leadMeta = $lead->campaignBadgeMeta();
    $entryDateValue = old('lead_entry_date', ($lead->lead_entry_date ?: $lead->created_at)?->format('Y-m-d'));
    $currentLeadSource = old('lead_source', $lead->lead_source);
@endphp
<div class="max-w-6xl mx-auto px-6 pb-16 pt-28 lg:pt-36">
    {{-- Top Navigation & Header --}}
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <a href="{{ route('rep.dashboard', ['tab' => 'inquiries']) }}" class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-slate-500 hover:text-primary transition-colors mb-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                Back to Assigned Leads &amp; Quotes
            </a>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-2xl font-black uppercase tracking-tight text-slate-900">
                    {{ $lead->organization_name ?: $displayName }}
                </h1>
                <span class="px-2.5 py-0.5 text-[11px] font-black uppercase rounded-md border {{ $badgeClasses }}">
                    {{ $effectiveStatus }}
                </span>
                @if($lead->lead_source)
                    <span class="px-2.5 py-0.5 bg-indigo-50 text-indigo-700 text-[11px] font-black uppercase rounded-md border border-indigo-200">
                        {{ $lead->lead_source }}
                    </span>
                @endif
                @if($leadMeta['show_badge'])
                    <span class="px-2.5 py-0.5 {{ $leadMeta['badge_classes'] }} text-[11px] font-black uppercase rounded-md border">
                        {{ $leadMeta['label'] }}
                    </span>
                @endif
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Lead #{{ $lead->id }} · Entry Date: <strong>{{ ($lead->lead_entry_date ?: $lead->created_at)?->format('M d, Y') }}</strong>
                @if($lead->created_at) ({{ $lead->created_at->diffForHumans() }}) @endif
            </p>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-bold flex items-center gap-3">
            <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
            <div class="font-bold mb-1">Please fix the following errors:</div>
            <ul class="list-disc list-inside text-xs space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left 2/3: Editable Lead Details Form --}}
        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
                <h2 class="text-sm font-black uppercase tracking-wider text-slate-900">Lead Information &amp; Pipeline Details</h2>
                <p class="text-xs text-slate-500 mt-0.5">Edit any field below and click <strong>Save Lead Changes</strong>.</p>
            </div>

            <form action="{{ route('rep.inquiries.update', $lead) }}" method="POST" class="p-6 space-y-5">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Name <span class="text-red-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $displayName) }}" required class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Team / Organization</label>
                        <input type="text" name="organization_name" value="{{ old('organization_name', $lead->organization_name) }}" class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Position / Role</label>
                        <input type="text" name="position_title" value="{{ old('position_title', $lead->position_title) }}" placeholder="e.g. Head Coach" class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Email</label>
                        <input type="email" name="email" value="{{ old('email', $lead->email) }}" class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Phone</label>
                        <input type="text" name="phone" value="{{ old('phone', $lead->phone) }}" class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Sport / Category <span class="text-red-500">*</span></label>
                        <input type="text" name="apparel_category" list="expand-lead-sports-list" value="{{ old('apparel_category', $lead->apparel_category) }}" required class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                        <datalist id="expand-lead-sports-list">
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
                        <input type="date" name="lead_entry_date" value="{{ $entryDateValue }}" class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Lead Type</label>
                        <select name="lead_source" class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                            @if($currentLeadSource && !in_array($currentLeadSource, $leadTypes, true))
                                <option value="{{ $currentLeadSource }}" selected>{{ $currentLeadSource }}</option>
                            @endif
                            @foreach($leadTypes as $lt)
                                <option value="{{ $lt }}" {{ $currentLeadSource === $lt ? 'selected' : '' }}>{{ $lt }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Lead Status <span class="text-red-500">*</span></label>
                        <select name="lead_status" required class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm font-bold text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                            @foreach($leadStatuses as $st)
                                <option value="{{ $st }}" {{ old('lead_status', $effectiveStatus) === $st ? 'selected' : '' }}>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Target Date</label>
                        <input type="date" name="target_delivery_date" value="{{ old('target_delivery_date', $lead->target_delivery_date?->format('Y-m-d')) }}" class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Estimated QTY</label>
                        <input type="text" name="estimated_quantity" value="{{ old('estimated_quantity', $lead->raw_quantity ?: $lead->estimated_quantity) }}" class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Package Type</label>
                        @php $pkgVal = old('package_type', $lead->package_type); @endphp
                        <select name="package_type" class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                            @if($pkgVal && !in_array($pkgVal, ['full_program_bundle', 'package_a', 'package_b', 'package_c', 'free_3d_mockup', 'individual'], true))
                                <option value="{{ $pkgVal }}" selected>{{ str_replace('_', ' ', ucwords($pkgVal, '_')) }}</option>
                            @endif
                            <option value="full_program_bundle" {{ $pkgVal === 'full_program_bundle' ? 'selected' : '' }}>Full Program Bundle</option>
                            <option value="package_a" {{ $pkgVal === 'package_a' ? 'selected' : '' }}>Package A</option>
                            <option value="package_b" {{ $pkgVal === 'package_b' ? 'selected' : '' }}>Package B</option>
                            <option value="package_c" {{ $pkgVal === 'package_c' ? 'selected' : '' }}>Package C</option>
                            <option value="free_3d_mockup" {{ $pkgVal === 'free_3d_mockup' ? 'selected' : '' }}>Free 3D Mockup</option>
                            <option value="individual" {{ $pkgVal === 'individual' ? 'selected' : '' }}>Individual / Custom</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Design Vision &amp; Notes</label>
                    <textarea name="design_vision" rows="4" class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none">{{ old('design_vision', $lead->design_vision) }}</textarea>
                </div>

                <div class="pt-4 border-t border-slate-200 flex items-center justify-end gap-3">
                    <a href="{{ route('rep.dashboard', ['tab' => 'inquiries']) }}" class="px-4 py-2.5 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-bold uppercase tracking-wider rounded-lg transition-colors">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-2.5 bg-secondary hover:bg-[#a11825] text-white text-xs font-black uppercase tracking-wider rounded-lg shadow-sm transition-colors cursor-pointer">
                        Save Lead Changes
                    </button>
                </div>
            </form>
        </div>

        {{-- Right 1/3: Comments & Follow-Up Notes --}}
        <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden flex flex-col">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
                <h2 class="text-sm font-black uppercase tracking-wider text-slate-900">Comments &amp; Follow-up Notes ({{ $lead->comments->count() }})</h2>
                <p class="text-xs text-slate-500 mt-0.5">Log outreach attempts and follow-up details so you know where you left off.</p>
            </div>

            <div class="p-5 border-b border-slate-200 bg-slate-50/40">
                <form action="{{ route('rep.inquiries.comments.store', $lead) }}" method="POST" class="space-y-2.5">
                    @csrf
                    <textarea name="body" rows="3" required placeholder="Add a follow-up note..." class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-xs text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary outline-none"></textarea>
                    <button type="submit" class="w-full py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-black uppercase tracking-wider rounded-lg shadow-sm transition-colors cursor-pointer">
                        Add Comment
                    </button>
                </form>
            </div>

            <div class="p-5 space-y-3 flex-1 overflow-y-auto max-h-[540px]">
                @forelse($lead->comments as $comment)
                    <div class="bg-slate-50 border border-slate-200 rounded-lg p-3.5 text-xs">
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <span class="font-bold text-slate-900">
                                {{ $comment->user ? (trim("{$comment->user->first_name} {$comment->user->last_name}") ?: $comment->user->email) : 'Agent' }}
                            </span>
                            <span class="text-[10px] text-slate-400 font-medium">
                                {{ $comment->created_at->format('M d, Y g:i A') }}
                            </span>
                        </div>
                        <p class="text-slate-700 leading-relaxed whitespace-pre-line">{{ $comment->body }}</p>
                    </div>
                @empty
                    <div class="text-center py-8 text-xs text-slate-400 italic">
                        No comments yet. Add your first note above.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
