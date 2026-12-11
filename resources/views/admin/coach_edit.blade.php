@extends('layouts.app')
@section('title', 'Edit Coach | Admin')
@section('content')
<div class="max-w-5xl mx-auto px-6 pb-8 pt-32 lg:pt-40">
    @php
        $returnUrl = request('return_to');
        if (!$returnUrl) {
            $referer = request()->headers->get('referer');
            if ($referer && (
                str_contains($referer, 'rep/dashboard') ||
                str_contains($referer, 'sales-rep') || 
                str_contains($referer, 'sales_rep') || 
                str_contains($referer, 'sales-reps')
            )) {
                $returnUrl = $referer;
            }
        }
        if ($returnUrl && (str_contains($returnUrl, 'sales-reps') || str_contains($returnUrl, 'sales-rep') || str_contains($returnUrl, 'sales_rep'))) {
            if (preg_match('/sales[-_]reps?\/(\d+)/', $returnUrl, $matches)) {
                $checkUser = \App\Models\User::find($matches[1]);
                if (!$checkUser || !$checkUser->isSalesRep()) {
                    $returnUrl = route('admin.dashboard', ['tab' => 'coaches']);
                }
            }
        }
        $isRep = auth()->check() && auth()->user()->isSalesRep() && !auth()->user()->isAdmin();
        if ($isRep) {
            $defaultBack = route('rep.dashboard', ['tab' => 'clients']);
            $backUrl = $returnUrl ?: $defaultBack;
            $backLabel = 'Back to Assigned Coaches';
        } else {
            $backUrl = $returnUrl ?: route('admin.dashboard', ['tab' => 'coaches']);
            $backLabel = ($returnUrl && (str_contains($returnUrl, 'sales-rep') || str_contains($returnUrl, 'sales-reps') || str_contains($returnUrl, 'sales_rep'))) ? 'Back to Sales Partner' : 'Back to Coaches';
        }
    @endphp
    <div class="mb-4">
        @if($isRep)
            <a href="{{ route('rep.dashboard') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-black uppercase tracking-wider transition-all shadow-sm hover:shadow cursor-pointer">
                <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span>Sales Partner Portal</span>
            </a>
        @else
            <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-red-600 hover:bg-red-700 active:bg-red-800 text-white rounded-lg text-xs font-black uppercase tracking-wider transition-all shadow-sm hover:shadow cursor-pointer">
                <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span>Admin Control Center</span>
            </a>
        @endif
    </div>

    <div class="flex items-center gap-4 mb-8">
        <a href="{{ $backUrl }}" class="text-slate-500 hover:text-primary transition-colors flex items-center gap-1.5 text-sm font-bold uppercase tracking-wide">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            {{ $backLabel }}
        </a>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-bold">Editing: {{ $user->name }}</span>
    </div>

    @if(session('success'))
        <div class="mb-6 p-4 rounded-xl bg-green-50 border border-green-200 text-green-700 font-bold">{{ session('success') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-[1fr_380px] gap-8">
        {{-- Left: Edit Profile --}}
        <div class="space-y-6">
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                <div class="p-6 border-b border-slate-200 bg-slate-50">
                    <h2 class="text-lg font-black uppercase tracking-tight text-slate-900">Coach Profile</h2>
                </div>
                <div class="p-6">
                    <form action="{{ route('admin.coach.update', $user) }}" method="POST" class="space-y-5">
                        @csrf
                        <input type="hidden" name="return_to" value="{{ $backUrl }}">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">First Name</label>
                                <input type="text" name="first_name" value="{{ old('first_name', $user->first_name) }}" required class="w-full bg-white border border-slate-300 rounded-lg px-4 py-3 text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none shadow-sm">
                                @error('first_name')<p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Last Name</label>
                                <input type="text" name="last_name" value="{{ old('last_name', $user->last_name) }}" required class="w-full bg-white border border-slate-300 rounded-lg px-4 py-3 text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none shadow-sm">
                                @error('last_name')<p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Email Address</label>
                                <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full bg-white border border-slate-300 rounded-lg px-4 py-3 text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none shadow-sm">
                                @error('email')<p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Organization</label>
                                <input type="text" name="organization" value="{{ old('organization', $user->organization) }}" required class="w-full bg-white border border-slate-300 rounded-lg px-4 py-3 text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none shadow-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Phone</label>
                                <input type="tel" name="phone" value="{{ old('phone', $user->phone) }}" required class="w-full bg-white border border-slate-300 rounded-lg px-4 py-3 text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none shadow-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Sport / Activity</label>
                                <select name="sport" required class="w-full bg-white border border-slate-300 rounded-lg px-4 py-3 text-slate-900 focus:border-primary focus:outline-none shadow-sm">
                                    @foreach(config('sports.categories') as $sport)
                                        <option value="{{ $sport }}" {{ old('sport', $user->sport) === $sport ? 'selected' : '' }}>{{ $sport }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Account Status</label>
                                <select name="status" required class="w-full bg-white border border-slate-300 rounded-lg px-4 py-3 text-slate-900 focus:border-primary focus:outline-none shadow-sm">
                                    <option value="active" {{ old('status', $user->status) === 'active' ? 'selected' : '' }}>Active</option>
                                    <option value="declined" {{ old('status', $user->status) === 'declined' ? 'selected' : '' }}>Declined</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Commission Apparel Partner / Rep</label>
                                <div class="space-y-2">
                                    @if($isRep)
                                        <div class="w-full bg-slate-100 border border-slate-300 rounded-lg px-4 py-2.5 text-sm font-bold text-slate-700">
                                            {{ $user->sales_rep ?: auth()->user()->name }}
                                        </div>
                                        <input type="hidden" name="sales_rep_id" value="{{ $user->sales_rep_id ?: auth()->id() }}">
                                        <input type="hidden" name="sales_rep" value="{{ $user->sales_rep ?: auth()->user()->name }}">
                                    @else
                                        <select name="sales_rep_id" class="w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none shadow-sm">
                                            <option value="">-- Select Registered Sales Partner --</option>
                                            @if(isset($salesReps))
                                                @foreach($salesReps as $rep)
                                                    <option value="{{ $rep->id }}" {{ (old('sales_rep_id', $user->sales_rep_id) == $rep->id) ? 'selected' : '' }}>
                                                        {{ $rep->name }} ({{ number_format($rep->getEffectiveCommissionRate(), 1) }}% Tier Split)
                                                    </option>
                                                @endforeach
                                            @endif
                                        </select>
                                        <input type="text" name="sales_rep" value="{{ old('sales_rep', $user->sales_rep) }}" class="w-full bg-white border border-slate-300 rounded-lg px-4 py-2 text-xs text-slate-700 focus:border-primary focus:outline-none shadow-sm" placeholder="Or enter custom partner name">
                                    @endif
                                </div>
                                @error('sales_rep')<p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                            </div>

                            @if(!$isRep)
                                @php
                                    $coachActiveStore = $user->teamStores()->where('is_archived', false)->latest()->first();
                                    $effectiveCoachPaymentMode = old('payment_mode', $coachActiveStore?->payment_mode ?? ($user->payment_mode ?? 'in_house'));
                                @endphp
                                <div class="md:col-span-2 p-4 bg-slate-50 border border-slate-200 rounded-xl">
                                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                        <div class="flex items-center gap-2">
                                            <label class="block text-xs font-black uppercase tracking-wider text-slate-900">Payment Collection Method (Super Admin Only)</label>
                                            @if(!$coachActiveStore)
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-black uppercase tracking-wider bg-slate-200 text-slate-700 border border-slate-300">No Active Store</span>
                                            @endif
                                        </div>
                                        @if($effectiveCoachPaymentMode === 'online')
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                Online Credit Card Active
                                            </span>
                                        @elseif($effectiveCoachPaymentMode === 'check')
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-blue-100 text-blue-800 border border-blue-200">
                                                Pay by Check Active (Payment Waived)
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-amber-100 text-amber-800 border border-amber-200">
                                                Cash Collection Active
                                            </span>
                                        @endif
                                    </div>
                                    <select name="payment_mode" class="w-full bg-white border border-slate-300 rounded-lg px-4 py-3 text-slate-900 font-bold focus:border-primary focus:outline-none shadow-sm">
                                        <option value="in_house" {{ $effectiveCoachPaymentMode === 'in_house' ? 'selected' : '' }}>💵 Cash Collection (In-House by Coach)</option>
                                        <option value="online" {{ $effectiveCoachPaymentMode === 'online' ? 'selected' : '' }}>💳 Online Credit Card Payment (Stripe Checkout)</option>
                                        <option value="check" {{ $effectiveCoachPaymentMode === 'check' ? 'selected' : '' }}>📑 Pay by Check (School PO / Payment Requirements Waived)</option>
                                    </select>
                                    <p class="text-[11px] text-slate-500 mt-2 leading-relaxed">
                                        @if(!$coachActiveStore)
                                            This coach does not currently have a team store. The selected payment method applies immediately to their <strong>Direct Orders</strong> and will carry over if they create a store later.<br>
                                        @else
                                            Applies to this coach's Direct Orders and stays synced with their active store (<strong>{{ $coachActiveStore->name }}</strong>).<br>
                                        @endif
                                        <strong>Cash Collection:</strong> Coach collects funds directly from parents/athletes; Commission Apparel invoices coach for manufacturing.<br>
                                        <strong>Online Credit Card Payment:</strong> Payment is collected securely via Stripe credit card checkout.<br>
                                        <strong>Pay by Check (Super Admin Only):</strong> Waives online payment requirements for schools/programs paying by check or PO.
                                    </p>
                                    @error('payment_mode')<p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                                </div>
                            @endif

                            <div class="md:col-span-2 pt-2">
                                <label class="flex items-start gap-3.5 p-4 bg-blue-50/60 border border-blue-200 rounded-xl cursor-pointer hover:bg-blue-50 transition-colors">
                                    <input type="checkbox" name="is_tax_exempt" value="1" {{ old('is_tax_exempt', $user->is_tax_exempt) ? 'checked' : '' }} class="mt-0.5 rounded text-primary focus:ring-primary w-5 h-5">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="block text-xs font-black uppercase tracking-wider text-slate-900">501(c)(3) Nonprofit / Tax-Exempt Organization (Waive Sales Tax)</span>
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-black uppercase tracking-wider bg-blue-100 text-blue-800 border border-blue-200">Nonprofit</span>
                                        </div>
                                        <p class="text-[11px] text-slate-600 mt-1 leading-relaxed">
                                            Check this box if this school or club is a registered 501(c)(3) nonprofit or tax-exempt entity. When enabled, sales tax (7.5%) will be completely waived ($0.00) on all direct orders and store orders for this organization.
                                        </p>
                                    </div>
                                </label>
                            </div>

                            {{-- Deposit / First-Purchase Credit Feature --}}
                            @php
                                $effectiveCoachDeposit = (float) ($user->deposit_amount ?? 0);
                                $effectiveCoachApplyTo = $user->deposit_apply_to ?: 'both';
                                $effectiveCoachApplied = (bool) $user->deposit_applied;
                                $effectiveCoachNotes   = $user->deposit_notes;
                                $effectiveCoachAppliedAt = $user->deposit_applied_at;
                                $effectiveCoachBatchId = $user->deposit_applied_batch_id;
                            @endphp
                            <div class="md:col-span-2 p-5 bg-emerald-50/60 border border-emerald-200 rounded-xl space-y-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="block text-xs font-black uppercase tracking-wider text-slate-900">Upfront Deposit / Account Credit (First Purchase Discount)</span>
                                        @if($effectiveCoachDeposit > 0 && !$effectiveCoachApplied)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-300">
                                                ${{ number_format($effectiveCoachDeposit, 2) }} Credit Available
                                            </span>
                                        @elseif($effectiveCoachDeposit > 0 && $effectiveCoachApplied)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-slate-200 text-slate-700 border border-slate-300">
                                                Redeemed (${{ number_format($effectiveCoachDeposit, 2) }})
                                            </span>
                                        @endif
                                    </div>
                                </div>
                                <p class="text-[11px] text-slate-600 leading-relaxed">
                                    If this coach/program paid an upfront deposit (typically $250–$300), enter the amount below and select which order type it applies to. Sales tax (7.5%) and Sales Rep commission will still be calculated on the full order total.
                                </p>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Deposit Credit Amount ($)</label>
                                        <div class="relative">
                                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 font-bold text-sm pointer-events-none">$</span>
                                            <input type="number" step="0.01" min="0" name="deposit_amount" value="{{ old('deposit_amount', $effectiveCoachDeposit > 0 ? number_format($effectiveCoachDeposit, 2, '.', '') : '') }}" placeholder="e.g. 250.00 or 300.00" class="w-full bg-white border border-slate-300 rounded-lg pl-8 pr-4 py-2.5 text-sm font-bold text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none shadow-sm">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Apply Deposit To</label>
                                        <select name="deposit_apply_to" class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm font-bold text-slate-900 focus:border-primary focus:outline-none shadow-sm">
                                            <option value="both" {{ old('deposit_apply_to', $effectiveCoachApplyTo) === 'both' ? 'selected' : '' }}>First Purchase (Direct Order or Team Store)</option>
                                            <option value="direct" {{ old('deposit_apply_to', $effectiveCoachApplyTo) === 'direct' ? 'selected' : '' }}>Direct Order Only</option>
                                            <option value="store" {{ old('deposit_apply_to', $effectiveCoachApplyTo) === 'store' ? 'selected' : '' }}>Team Store Order Only</option>
                                        </select>
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Deposit Notes (Optional)</label>
                                        <input type="text" name="deposit_notes" value="{{ old('deposit_notes', $effectiveCoachNotes) }}" placeholder="e.g. Paid $250 deposit via Stripe/Zelle on 11/10" class="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2 text-xs text-slate-800 focus:border-primary focus:outline-none shadow-sm">
                                    </div>
                                    <div class="md:col-span-2 pt-1">
                                        <label class="inline-flex items-center gap-2.5 cursor-pointer">
                                            <input type="checkbox" name="deposit_applied" value="1" {{ old('deposit_applied', $effectiveCoachApplied) ? 'checked' : '' }} class="rounded text-emerald-600 focus:ring-emerald-600 w-4 h-4">
                                            <span class="text-xs font-bold text-slate-700">
                                                Mark Deposit as Already Redeemed / Applied
                                                @if($effectiveCoachApplied && $effectiveCoachAppliedAt)
                                                    <span class="text-slate-500 font-normal">(Applied {{ $effectiveCoachAppliedAt->format('M d, Y') }}{{ $effectiveCoachBatchId ? ' · Batch #' . substr($effectiveCoachBatchId, 0, 8) : '' }} — uncheck to re-enable credit)</span>
                                                @else
                                                    <span class="text-slate-500 font-normal">(Leave unchecked so it automatically deducts on their next qualifying purchase)</span>
                                                @endif
                                            </span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary py-3 px-8 text-sm uppercase tracking-wider font-bold">Save Changes</button>
                    </form>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden" x-data="{ showPass: false, showConfirmPass: false }">
                <div class="p-6 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                    <h2 class="text-lg font-black uppercase tracking-tight text-slate-900">Reset Coach Password</h2>
                </div>
                <div class="p-6">
                    <form action="{{ route('admin.coach.reset-password', $user) }}" method="POST" class="space-y-5">
                        @csrf
                        <input type="hidden" name="return_to" value="{{ $backUrl }}">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">New Password</label>
                                <div class="relative">
                                    <input :type="showPass ? 'text' : 'password'" type="password" id="coach_new_password" name="password" required minlength="8" placeholder="Minimum 8 characters" class="w-full bg-white border border-slate-300 rounded-lg px-4 py-3 pr-11 text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none shadow-sm">
                                    <button type="button" @click="showPass = !showPass" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-primary transition-colors p-1" tabindex="-1" title="Toggle password visibility">
                                        <svg x-show="!showPass" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <svg x-show="showPass" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                                    </button>
                                </div>
                                @error('password')<p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Confirm New Password</label>
                                <div class="relative">
                                    <input :type="showConfirmPass ? 'text' : 'password'" type="password" id="coach_confirm_password" name="password_confirmation" required minlength="8" placeholder="Re-enter new password" class="w-full bg-white border border-slate-300 rounded-lg px-4 py-3 pr-11 text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none shadow-sm">
                                    <button type="button" @click="showConfirmPass = !showConfirmPass" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-primary transition-colors p-1" tabindex="-1" title="Toggle confirm password visibility">
                                        <svg x-show="!showConfirmPass" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <svg x-show="showConfirmPass" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center justify-between pt-1">
                            <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-500 hover:text-slate-700 select-none">
                                <input type="checkbox" @change="showPass = $event.target.checked; showConfirmPass = $event.target.checked" class="w-4 h-4 rounded border-slate-300 text-primary focus:ring-primary shadow-sm">
                                <span>Show passwords while typing</span>
                            </label>
                        </div>
                        <button type="submit" class="btn btn-outline py-3 px-8 text-sm uppercase tracking-wider font-bold" onclick="return confirm('Reset this coach password now?')">Reset Password</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Right: Assigned Designs --}}
        <div class="space-y-6">
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-200 bg-slate-50">
                    <h2 class="text-base font-black uppercase tracking-tight text-slate-900">Assigned Designs</h2>
                    <p class="text-xs text-slate-500 mt-1">Only these designs will appear in the coach's store builder.</p>
                </div>
                <div class="p-5">
                    {{-- Assign new design --}}
                    @if($designCatalog->count() > $assignedDesignIds ? count($assignedDesignIds) : 0)
                    <form action="{{ route('admin.coach.assign-design', $user) }}" method="POST" class="flex gap-2 mb-5">
                        @csrf
                        <div class="flex-1">
                            <select name="design_catalog_id" required class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2.5 text-sm text-slate-900 focus:border-primary focus:outline-none shadow-sm">
                                <option value="">Select a design to assign...</option>
                                @foreach($designCatalog as $design)
                                    @if(!in_array($design->id, $assignedDesignIds))
                                        <option value="{{ $design->id }}">{{ $design->name }} ({{ $design->type_label }})</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="px-4 py-2.5 bg-secondary text-white text-sm font-bold rounded-lg hover:bg-[#a11825] transition-colors flex-shrink-0">Assign</button>
                    </form>
                    @endif

                    {{-- Assigned designs list --}}
                    @if(empty($assignedDesignIds))
                        <p class="text-sm text-slate-400 text-center py-6">No designs assigned to this coach yet.</p>
                    @else
                        <div class="space-y-2">
                            @foreach($designCatalog->whereIn('id', $assignedDesignIds) as $design)
                            <div class="flex items-center justify-between p-3 bg-slate-50 border border-slate-200 rounded-lg">
                                <div>
                                    <div class="text-sm font-bold text-slate-900">{{ $design->name }}</div>
                                    <div class="text-[10px] font-bold uppercase tracking-wider text-primary">{{ $design->type_label }}</div>
                                </div>
                                <form action="{{ route('admin.coach.remove-design', [$user, $design]) }}" method="POST" onsubmit="return confirm('Remove this design from the coach?')">
                                    @csrf @method('DELETE')
                                    <button class="text-red-400 hover:text-red-600 transition-colors p-1">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </form>
                            </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- Coach's Team Stores Info --}}
            @if($user->teamStores && $user->teamStores->isNotEmpty())
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                    <h2 class="text-base font-black uppercase tracking-tight text-slate-900">Linked Stores ({{ $user->teamStores->count() }})</h2>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach($user->teamStores as $coachStore)
                    <div class="p-5">
                        <div class="font-bold text-slate-900 text-sm">{{ $coachStore->name }}</div>
                        <div class="text-xs text-slate-500 mt-1">Status: <span class="font-bold uppercase {{ $coachStore->status === 'approved' ? 'text-green-600' : ($coachStore->status === 'pending' ? 'text-amber-600' : 'text-slate-600') }}">{{ $coachStore->status }}</span> · {{ $coachStore->items->count() }} items · {{ $coachStore->parentOrders->count() }} orders</div>
                        <div class="mt-3 flex gap-2">
                            <a href="{{ route('admin.store.edit', ['store' => $coachStore, 'return_to' => request()->fullUrl()]) }}" class="btn btn-outline py-1.5 px-3 text-xs uppercase tracking-wide">Manage Store →</a>
                            <a href="{{ route('store.show', $coachStore->slug) }}" target="_blank" class="px-3 py-1.5 bg-slate-100 text-slate-700 hover:bg-slate-200 rounded text-xs font-bold uppercase tracking-wide">View Public ↗</a>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
