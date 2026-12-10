@extends('layouts.app')

@section('title', $store->name . ' | The Commission Apparel')

@section('meta')
    <meta property="og:title" content="{{ $store->name }} | The Commission Apparel">
    <meta property="og:description" content="Official Custom Apparel Storefront for {{ $store->name }}. Order before the deadline!">
    @php
        $ogImage = null;
        // Prioritize the store's cover image (which is wide and creates a large preview card)
        if ($store->cover_image_path) {
            $storageUrl = Storage::url($store->cover_image_path);
            if (!str_starts_with($storageUrl, 'http')) {
                $ogImage = rtrim(request()->getSchemeAndHttpHost(), '/') . '/' . ltrim($storageUrl, '/');
            } else {
                $ogImage = $storageUrl;
            }
        }

        // Fallback to specific design if query parameter is set
        if (!$ogImage && request()->filled('design')) {
            $sharedDesign = \App\Models\DesignCatalog::find(request()->query('design'));
            if ($sharedDesign) {
                if (!empty($sharedDesign->image_paths)) {
                    $ogImage = $sharedDesign->image_paths[0];
                } elseif ($sharedDesign->image_url) {
                    $ogImage = $sharedDesign->image_url;
                }
            }
        }
        
        // Fallback to the first store item's design catalog image
        if (!$ogImage && isset($store->items)) {
            $firstItem = $store->items->first();
            if ($firstItem) {
                if (!empty($firstItem->image_paths)) {
                    $ogImage = $firstItem->image_paths[0];
                } elseif ($firstItem->image_url) {
                    $ogImage = $firstItem->image_url;
                } elseif ($firstItem->designCatalog) {
                    if (!empty($firstItem->designCatalog->image_paths)) {
                        $ogImage = $firstItem->designCatalog->image_paths[0];
                    } elseif ($firstItem->designCatalog->image_url) {
                        $ogImage = $firstItem->designCatalog->image_url;
                    }
                }
            }
        }

        // Final fallback to generic background
        if (!$ogImage) {
            $ogImage = 'https://images.unsplash.com/photo-1541534741688-6078c6bfb5c5?auto=format&fit=crop&q=80&w=1200';
        }

        if ($ogImage && !str_starts_with($ogImage, 'http')) {
            $ogImage = url($ogImage);
        }
        
        if ($ogImage && str_contains($ogImage, 'thecommissionapparel.com')) {
            $ogImage = str_replace('http://', 'https://', $ogImage);
        }

        $ogUrl = route('store.show', $store->slug);
        if (str_contains($ogUrl, 'thecommissionapparel.com')) {
            $ogUrl = str_replace('http://', 'https://', $ogUrl);
        }
        $ogImageType = 'image/jpeg';
        if ($ogImage && (str_contains(strtolower($ogImage), '.png') || str_ends_with(strtolower(parse_url($ogImage, PHP_URL_PATH) ?? ''), '.png'))) {
            $ogImageType = 'image/png';
        }
    @endphp
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:secure_url" content="{{ $ogImage }}">
    <meta property="og:image:type" content="{{ $ogImageType }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:image" content="{{ $ogImage }}">
    <meta property="og:url" content="{{ $ogUrl }}">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $store->name }} | The Commission Apparel">
    <meta name="twitter:description" content="Official Custom Apparel Storefront for {{ $store->name }}. Order before the deadline!">
@endsection

@section('content')
{{-- Spacer to prevent the fixed header from overlapping the cover image --}}
<div class="w-full bg-black h-[12px] md:h-[20px] lg:h-[84px]"></div>

{{-- Hero Banner --}}
<div class="relative w-full aspect-[4/1] max-h-[360px] flex flex-col overflow-hidden bg-slate-950">
    <div class="absolute inset-0 bg-slate-950"></div>
    @if($store->cover_image_path)
        <div class="absolute inset-0 bg-cover bg-center bg-no-repeat" style="background-image: url('{{ Storage::url($store->cover_image_path) }}')"></div>
    @else
        <div class="absolute inset-0 bg-[url('https://images.unsplash.com/photo-1541534741688-6078c6bfb5c5?auto=format&fit=crop&q=80&w=2500')] bg-cover bg-center"></div>
    @endif
</div>

{{-- Store Header Content --}}
<div class="max-w-6xl w-full mx-auto px-4 md:px-6 py-4 md:py-6 flex flex-col md:flex-row items-start md:items-end justify-between gap-4 md:gap-6 bg-white border border-slate-200 rounded-xl shadow-sm">
    <div class="flex flex-row items-center md:items-end gap-3 md:gap-5 w-full">
        @php
            $storeLogo = $store->effective_logo_path;
        @endphp
        @if($storeLogo)
            <div class="w-16 h-16 md:w-24 md:h-24 rounded-full bg-white border border-slate-200 overflow-hidden flex items-center justify-center shadow-sm flex-shrink-0 p-1.5 md:p-2">
                <img src="{{ Str::startsWith($storeLogo, 'http') ? $storeLogo : Storage::url($storeLogo) }}" alt="Team Logo" class="w-full h-full object-contain">
            </div>
        @endif
        <div class="flex-1 min-w-0">
            <div class="inline-flex items-center gap-1.5 px-2 md:px-3 py-0.5 md:py-1 bg-slate-100 border border-slate-200 text-slate-600 text-[9px] md:text-xs font-bold uppercase tracking-widest rounded-full mb-1 md:mb-2">
                {{ $store->sport ?: ($store->user->sport ?? 'Team Athletics') }}
            </div>
            <h1 class="text-xl sm:text-2xl md:text-5xl font-black uppercase tracking-tight text-slate-900 leading-tight md:leading-none truncate md:overflow-visible md:whitespace-normal">{{ $store->name }}</h1>
            <p class="text-slate-500 text-[10px] md:text-[1rem] mt-0.5 md:mt-2 truncate md:overflow-visible md:whitespace-normal">
                Official Custom Apparel Storefront
            </p>
        </div>
    </div>
    @if($store->order_deadline)
        <div class="bg-white border border-slate-200 shadow-sm rounded-xl p-4 text-center flex-shrink-0 w-full md:w-auto mt-2 md:mt-0">
            <p class="text-slate-500 text-[10px] font-bold uppercase tracking-widest mb-1">Order Deadline</p>
            <div class="text-xl font-black text-slate-900">{{ $store->order_deadline->format('M d, Y') }}</div>
            <div class="text-[10px] font-bold text-slate-500 uppercase mt-0.5 tracking-wider">
                11:59 PM EST
            </div>
            @if($store->order_deadline->isPast())
                <div class="text-red-500 text-[10px] font-bold uppercase mt-1">Deadline Passed</div>
            @else
                <div class="text-green-600 text-[10px] font-bold uppercase mt-1">{{ $store->order_deadline->diffForHumans() }}</div>
            @endif
        </div>
    @endif
</div>

<div class="max-w-[1400px] mx-auto px-6 pt-4 pb-12">
    @if(session('success'))
        <div class="mb-8 p-5 rounded-xl bg-green-50 border border-green-200 text-green-700 font-bold flex items-center gap-4">
            <svg class="w-7 h-7 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-8 p-5 rounded-xl bg-red-50 border border-red-200 text-red-700 font-bold flex items-center gap-4">
            <svg class="w-7 h-7 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            {{ session('error') }}
        </div>
    @endif

    <div class="max-w-6xl mx-auto space-y-8">
                @php
            $isClosed = true;
            $closedReason = null;
            if ($store->status === 'submitted_to_admin') {
                $closedReason = 'submitted_to_admin';
            } elseif ($store->status !== 'approved' && $store->status !== 'submitted_to_admin') {
                $closedReason = 'not_active';
            } elseif (!$store->pricing_approved) {
                $closedReason = 'pricing_review';
            } elseif ($store->items->isEmpty()) {
                $closedReason = 'no_items';
            } elseif ($store->order_deadline && $store->order_deadline->isPast()) {
                $closedReason = 'deadline_passed';
            } else {
                $isClosed = false;
            }
        @endphp

        @if($closedReason === 'submitted_to_admin')
            <div class="bg-red-50 border border-red-200 rounded-2xl shadow-sm p-10 text-center">
                <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-5 border border-red-200">
                    <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                </div>
                <h3 class="text-2xl font-black uppercase tracking-tight text-slate-900 mb-2">Store Closed — In Production</h3>
                <p class="text-slate-600 text-base max-w-lg mx-auto">The coach has finalized the order roster. Production is underway. No new orders can be taken at this time.</p>
            </div>
        @elseif($closedReason === 'not_active')
            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-10 text-center">
                <h3 class="text-2xl font-black uppercase tracking-tight text-amber-900 mb-2">Store Not Yet Active</h3>
                <p class="text-slate-600 text-base">This store is awaiting approval. Check back soon.</p>
            </div>
        @elseif($closedReason === 'pricing_review')
            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-10 text-center">
                <h3 class="text-2xl font-black uppercase tracking-tight text-amber-900 mb-2">Pricing In Review</h3>
                <p class="text-slate-600 text-base">The coach is currently reviewing the finalized pricing. The store will open shortly.</p>
            </div>
        @elseif($closedReason === 'no_items')
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-12 text-center">
                <h3 class="text-2xl font-black uppercase tracking-tight text-slate-900 mb-2">Items Coming Soon</h3>
                <p class="text-slate-600 text-base">The coach hasn't added any items yet. Check back soon once designs are finalized.</p>
            </div>
        @elseif($closedReason === 'deadline_passed')
            <div class="bg-red-50 border border-red-200 rounded-2xl shadow-sm p-10 text-center">
                <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-5 border border-red-200">
                    <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <h3 class="text-2xl font-black uppercase tracking-tight text-slate-900 mb-2">Deadline Passed</h3>
                <p class="text-slate-600 text-base max-w-lg mx-auto">The order deadline has passed. No new orders can be accepted at this time.</p>
            </div>
                @endif

        @if($closedReason !== 'no_items')
            {{-- ═══ NEW ORDER FORM GRID (OR ITEMS VIEW) ═══ --}}
            <form action="{{ route('store.order.submit', $store->slug) }}" method="POST" autocomplete="off"
                  x-ref="storeOrderForm"
                  @submit="handleFormSubmit($event)"
                  class="bg-white border border-slate-200 rounded-xl shadow-sm p-4 md:p-6 relative overflow-hidden"
                  @invalid.capture="if ($event.target.closest('#athlete-info-section')) { athleteInfoOpen = true; setTimeout(() => document.getElementById('athlete-info-section').scrollIntoView({behavior: 'smooth', block: 'start'}), 100); }"
                  x-data="{
                      athleteInfoOpen: {{ $errors->any() ? 'true' : 'false' }},
                      storeInfoOpen: false,
                      activeItemId: null,
                      slideOpen: false,
                      previewOpen: false,
                      previewImgs: [],
                      previewIdx: 0,
                      previewAlt: '',
                      touchStartX: 0,
                      touchEndX: 0,
                      policyAgreed: false,
                      parentEmail: @js(old('parent_email', '')),
                      duplicateOrders: [],
                      duplicateCheckedEmail: '',
                      duplicateChecking: false,
                      duplicateModalOpen: false,
                      duplicateConfirmed: false,
                      isOnline: {{ $store->isOnlinePayment() ? 'true' : 'false' }},
                      isTaxExempt: {{ $store->isTaxExempt() ? 'true' : 'false' }},
                      taxRate: {{ $store->isTaxExempt() ? 0 : 0.075 }},
                      unitGenders: {
                          @foreach($store->items as $item)
                              @php $defaultLockedGender = $item->detectedGenderRestriction() ?? ''; @endphp
                              @for($u = 0; $u < 10; $u++)
                                  '{{ $item->id }}_{{ $u }}': '{{ $defaultLockedGender !== "" ? $defaultLockedGender : old("items.{$item->id}.units.{$u}.gender", "") }}',
                              @endfor
                          @endforeach
                      },
                      unitGenderErrors: {},
                      saveItem(itemId, isSized) {
                          if (isSized) {
                              const qty = parseInt(this.items[itemId].qty) || 1;
                              let hasError = false;
                              let firstErrorUnit = null;
                              for (let u = 0; u < qty; u++) {
                                  const k = itemId + '_' + u;
                                  if (!this.unitGenders[k]) {
                                      this.unitGenderErrors[k] = true;
                                      if (firstErrorUnit === null) firstErrorUnit = u;
                                      hasError = true;
                                  } else {
                                      this.unitGenderErrors[k] = false;
                                  }
                              }
                              if (hasError) {
                                  this.$nextTick(() => {
                                      const el = document.getElementById('item-' + itemId + '-unit-' + firstErrorUnit + '-gender');
                                      if (el) {
                                          el.focus();
                                          el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                      }
                                  });
                                  return false;
                              }
                          }
                          this.items[itemId].selected = true;
                          this.closePanel();
                      },
                      items: {
                          @foreach($store->items as $item)
                          '{{ $item->id }}': { 
                              selected: {{ old('items.' . $item->id . '.selected') ? 'true' : 'false' }}, 
                              qty: {{ (int) old('items.' . $item->id . '.qty', 1) }}, 
                              price: {{ (float) ($item->retail_price ?? 0) }} 
                          },
                          @endforeach
                      },
                      getSubtotal() {
                          let total = 0;
                          for (const [id, item] of Object.entries(this.items)) {
                              if (item.selected) {
                                  total += (item.price || 0) * (parseInt(item.qty) || 1);
                              }
                          }
                          return total;
                      },
                      getTax() {
                          if (this.isTaxExempt) return 0;
                          return Math.round(this.getSubtotal() * this.taxRate * 100) / 100;
                      },
                      getCashTotal() {
                          return Math.round((this.getSubtotal() + this.getTax()) * 100) / 100;
                      },
                      getGrandTotal() {
                          const sub = this.getSubtotal();
                          if (sub <= 0) return 0;
                          const tax = this.getTax();
                          const total = (sub + tax + 0.30) / (1 - 0.029);
                          return Math.round(total * 100) / 100;
                      },
                      getProcessingFee() {
                          const grand = this.getGrandTotal();
                          if (grand <= 0) return 0;
                          const fee = grand - (this.getSubtotal() + this.getTax());
                          return Math.round(fee * 100) / 100;
                      },
                      openPanel(id) {
                          this.activeItemId = id;
                          for (let u = 0; u < 10; u++) {
                              const k = id + '_' + u;
                              if (typeof this.unitGenders[k] === 'undefined' || this.unitGenders[k] === null) {
                                  this.unitGenders[k] = '';
                              }
                          }
                          this.slideOpen = true;
                          document.body.style.overflow = 'hidden';
                      },
                      closePanel() {
                          this.slideOpen = false;
                          document.body.style.overflow = 'auto';
                          setTimeout(() => { this.activeItemId = null; }, 300);
                      },
                      async checkDuplicateEmail() {
                          const normalized = (this.parentEmail || '').trim().toLowerCase();
                          if (!normalized || !normalized.includes('@') || !normalized.includes('.')) {
                              this.duplicateOrders = [];
                              this.duplicateCheckedEmail = '';
                              this.duplicateConfirmed = false;
                              return;
                          }
                          if (normalized === this.duplicateCheckedEmail) {
                              return;
                          }
                          this.duplicateChecking = true;
                          this.duplicateConfirmed = false;
                          try {
                              const res = await fetch('{{ route('store.check-duplicate-email', $store->slug) }}', {
                                  method: 'POST',
                                  headers: {
                                      'Content-Type': 'application/json',
                                      'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                      'Accept': 'application/json'
                                  },
                                  body: JSON.stringify({ email: normalized })
                              });
                              if (res.ok) {
                                  const data = await res.json();
                                  this.duplicateOrders = Array.isArray(data.orders) ? data.orders : [];
                                  this.duplicateCheckedEmail = normalized;
                              }
                          } catch (e) {
                              // Non-blocking fallback
                          } finally {
                              this.duplicateChecking = false;
                          }
                      },
                      openExistingOrderToEdit(orderId) {
                          this.duplicateModalOpen = false;
                          document.body.style.overflow = 'auto';
                          const rosterEl = document.getElementById('placed-orders-section');
                          if (rosterEl) {
                              rosterEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                          }
                          setTimeout(() => {
                              window.dispatchEvent(new CustomEvent('open-order-edit', { detail: { orderId: orderId } }));
                          }, 250);
                      },
                      handleFormSubmit(event) {
                          if (this.duplicateOrders.length > 0 && !this.duplicateConfirmed) {
                              event.preventDefault();
                              this.duplicateModalOpen = true;
                          }
                      },
                      confirmDuplicateAndSubmit() {
                          this.duplicateConfirmed = true;
                          this.duplicateModalOpen = false;
                          this.$nextTick(() => {
                              this.$refs.storeOrderForm.submit();
                          });
                      }
                  }">
                @csrf

                {{-- Store Notes / Production, Payment, and Shipping Accordion --}}
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm mb-4 overflow-hidden" id="store-info-section">
                    <button type="button" @click="storeInfoOpen = !storeInfoOpen" class="w-full flex items-center justify-between p-4 md:p-4 bg-white hover:bg-slate-50 transition-colors focus:outline-none text-left border-b border-transparent" :class="storeInfoOpen ? 'border-slate-100 bg-slate-50/50' : ''">
                        <div>
                            <h2 class="text-xl font-black uppercase tracking-tight text-slate-900">Production, Payment, and Shipping</h2>
                            <p class="text-xs font-bold text-slate-500 mt-1" x-show="!storeInfoOpen"><span class="text-secondary font-black">CLICK HERE</span> <span class="italic">for details on production time, payment methods, and shipping process.</span></p>
                        </div>
                        <div class="flex items-center gap-4 flex-shrink-0 ml-3">
                            <svg class="w-6 h-6 text-slate-400 transition-transform duration-300" :class="storeInfoOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                    </button>

                    <div x-show="storeInfoOpen" x-transition.opacity class="px-6 md:px-8 pb-6 md:pb-8 pt-6">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                            <div class="p-4 bg-slate-50 rounded-xl border border-slate-200 flex flex-col">
                                <div class="flex items-center gap-2 mb-2">
                                    <svg class="w-4 h-4 text-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
                                    <span class="text-xs font-black uppercase tracking-wider text-slate-900">Production</span>
                                </div>
                                <p class="text-xs text-slate-600 leading-relaxed">
                                    A minimum order of 10 units per item is required. Orders that do not meet this minimum will not be processed.
                                </p>
                            </div>

                            <div class="p-4 bg-slate-50 rounded-xl border border-slate-200 flex flex-col">
                                <div class="flex items-center gap-2 mb-2">
                                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                                    <span class="text-xs font-black uppercase tracking-wider text-slate-900">Payment</span>
                                </div>
                                <p class="text-xs text-slate-600 leading-relaxed">
                                    Please contact your store administrator to confirm how payment will be collected. Administrators may choose “Cash Collection,” where all funds are collected directly by the organization and submitted as a single payment, or “Online Credit Card Payment,” where you pay securely online with a credit card at checkout.
                                </p>
                            </div>

                            <div class="p-4 bg-slate-50 rounded-xl border border-slate-200 flex flex-col">
                                <div class="flex items-center gap-2 mb-2">
                                    <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                                    <span class="text-xs font-black uppercase tracking-wider text-slate-900">Shipping</span>
                                </div>
                                <p class="text-xs text-slate-600 leading-relaxed">
                                    All items will be shipped to one centralized location provided by the store administrator. We do not ship orders to individual addresses. Items are typically delivered within 21 days of receiving payment.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                @if(!$isClosed)
                {{-- Athlete Info --}}
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm mb-4 overflow-hidden" id="athlete-info-section">
                    <button type="button" @click="athleteInfoOpen = !athleteInfoOpen" class="w-full flex items-center justify-between p-4 md:p-4 bg-white hover:bg-slate-50 transition-colors focus:outline-none text-left border-b border-transparent" :class="athleteInfoOpen ? 'border-slate-100 bg-slate-50/50' : ''">
                        <div>
                            <h2 class="text-xl font-black uppercase tracking-tight text-slate-900">Ready to Order?</h2>
                            <p class="text-xs font-bold text-slate-500 mt-1" x-show="!athleteInfoOpen"><span class="text-secondary font-black">CLICK HERE</span> to enter Athlete Information</p>
                        </div>
                        <div class="flex items-center gap-4">
                            <span class="hidden sm:inline-block text-[10px] font-bold uppercase tracking-widest text-primary bg-primary/10 px-3 py-1 rounded-full border border-primary/20" x-show="!athleteInfoOpen">Required</span>
                            <svg class="w-6 h-6 text-slate-400 transition-transform duration-300" :class="athleteInfoOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                    </button>

                    <div x-show="athleteInfoOpen" x-transition.opacity class="px-6 md:px-8 pb-6 md:pb-8 pt-6">
                        <div class="mb-6 text-sm text-slate-600 space-y-3 border-l-4 border-secondary pl-4 py-1">
                        <p class="font-bold text-slate-900 uppercase">Athlete Information</p>
                        <p>Please enter your athlete's information below to begin your order. Once completed, you'll be able to select individual items or choose from our available packages.</p>
                        <p class="font-bold text-secondary">If you are ordering for multiple athletes, please note that a separate order must be completed for each athlete.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4">
                        <div>
                            <label class="block text-[11px] font-black uppercase tracking-widest text-slate-600 mb-1">Athlete First Name<span class="text-red-500">*</span></label>
                            <input type="text" name="athlete_first_name" required placeholder="e.g. Jordan" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none placeholder:text-slate-400 font-bold transition-all">
                            @error('athlete_first_name')<p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-[11px] font-black uppercase tracking-widest text-slate-600 mb-1">Athlete Last Name<span class="text-red-500">*</span></label>
                            <input type="text" name="athlete_last_name" required placeholder="e.g. Smith" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none placeholder:text-slate-400 font-bold transition-all">
                            @error('athlete_last_name')<p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                        </div>
                        <div class="md:col-span-1">
                            <label class="block text-[11px] font-black uppercase tracking-widest text-slate-600 mb-1">Parent / Contact Email <span class="text-red-500">*</span></label>
                            <input type="email" name="parent_email" required x-model="parentEmail" @blur="checkDuplicateEmail()" @input.debounce.600ms="checkDuplicateEmail()" placeholder="your.email@example.com" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none placeholder:text-slate-400 font-bold transition-all">
                            <p class="text-[10px] text-slate-500 mt-1 font-medium">We'll use this to send you a copy of your order.</p>
                            @error('parent_email')<p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                        </div>
                        <div class="md:col-span-1">
                            <label class="block text-[11px] font-black uppercase tracking-widest text-slate-600 mb-1">Parent / Contact Phone <span class="text-red-500">*</span></label>
                            <input type="tel" name="parent_phone" required placeholder="e.g. 555-123-4567" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none placeholder:text-slate-400 font-bold transition-all">
                            <p class="text-[10px] text-slate-500 mt-1 font-medium">For text reminders if you haven't ordered.</p>
                            @error('parent_phone')<p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                        </div>

                        {{-- Duplicate Email Detection Banner --}}
                        <div class="md:col-span-2" x-show="duplicateOrders.length > 0" x-cloak x-transition>
                            <div class="p-4 bg-amber-50 border-2 border-amber-300 rounded-2xl shadow-sm">
                                <div class="flex items-start gap-3">
                                    <div class="w-8 h-8 rounded-full bg-amber-100 border border-amber-300 flex items-center justify-center flex-shrink-0 mt-0.5">
                                        <svg class="w-4 h-4 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-xs font-black uppercase tracking-wider text-amber-950">Existing Order Found Under This Email</p>
                                        <p class="text-xs text-amber-900 mt-1 leading-relaxed">
                                            If you are trying to <strong>change sizes or update details</strong> (for example after trying on a sizing kit), please <strong>edit your existing order</strong> using your 4-digit PIN instead of creating a duplicate order.
                                        </p>
                                        <div class="mt-3 space-y-2">
                                            <template x-for="dup in duplicateOrders" :key="dup.id">
                                                <div class="flex flex-wrap items-center justify-between gap-2 bg-white border border-amber-200 rounded-xl px-3 py-2">
                                                    <div class="text-xs">
                                                        <span class="font-black text-slate-900" x-text="dup.athlete_name"></span>
                                                        <span class="text-slate-500 font-semibold ml-1" x-text="'(' + dup.items_count + ' item' + (dup.items_count === 1 ? '' : 's') + (dup.created_at ? ' · ' + dup.created_at : '') + ')'"></span>
                                                        <span x-show="dup.is_paid" class="ml-1.5 inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-black uppercase bg-emerald-100 text-emerald-800 border border-emerald-200">Paid</span>
                                                    </div>
                                                    <button type="button" @click="openExistingOrderToEdit(dup.id)" class="px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-black uppercase tracking-wider rounded-lg shadow-sm transition-colors">
                                                        Edit This Order →
                                                    </button>
                                                </div>
                                            </template>
                                        </div>
                                        <p class="text-[11px] text-amber-800 mt-2.5 font-medium">
                                            Ordering for a <strong>different athlete/sibling</strong> or purchasing <strong>brand-new additional items</strong>? You may continue placing a new order below.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="md:col-span-2 p-4 bg-amber-50/80 border border-amber-200/90 rounded-2xl">
                            <label class="block text-[11px] font-black uppercase tracking-widest text-slate-800 mb-1.5 flex items-center gap-2">
                                <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                                <span>Create 4-Digit Sizing Edit PIN <span class="text-red-500">*</span></span>
                            </label>
                            <div class="max-w-xs">
                                <input type="text" name="edit_pin" required maxlength="4" pattern="[0-9]{4}" inputmode="numeric" placeholder="e.g. 1234" value="{{ old('edit_pin') }}" class="w-full bg-white border border-slate-300 rounded-xl px-4 py-2.5 text-base tracking-[0.3em] font-mono font-black text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none placeholder:tracking-normal placeholder:font-normal placeholder:text-slate-400 shadow-sm transition-all">
                            </div>
                            <p class="text-xs text-amber-900 mt-2 font-medium flex items-start gap-1.5">
                                <svg class="w-4 h-4 text-amber-700 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span><strong>Important:</strong> You can use this 4-digit PIN to edit your order sizing anytime until the team store closes.</span>
                            </p>
                            @error('edit_pin')<p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p>@enderror
                        </div>

                    </div>
                    </div>
                </div>

                {{-- Quick Jump to Existing Orders / Payment --}}
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm mb-6 overflow-hidden" id="edit-or-pay-shortcut">
                    <button type="button"
                            @click="$dispatch('open-placed-orders'); const el = document.getElementById('placed-orders-section'); if (el) { el.scrollIntoView({ behavior: 'smooth', block: 'start' }); }"
                            class="w-full flex items-center justify-between gap-4 p-4 md:p-4 bg-white hover:bg-slate-50 transition-colors focus:outline-none text-left group">
                        <div>
                            <h2 class="text-xl font-black uppercase tracking-tight text-slate-900 group-hover:text-primary transition-colors">Click here to Edit an order or Make a Payment</h2>
                            <p class="text-xs font-bold text-slate-500 mt-1">This will allow you to edit your existing orders or finalize payment prior to store closing.</p>
                        </div>
                        <div class="flex items-center gap-3 flex-shrink-0">
                            <span class="hidden sm:inline-block text-[10px] font-bold uppercase tracking-widest text-secondary bg-secondary/10 px-3 py-1 rounded-full border border-secondary/20">View Orders</span>
                            <svg class="w-6 h-6 text-slate-400 group-hover:text-primary group-hover:translate-y-0.5 transition-all duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>
                        </div>
                    </button>
                </div>
                @endif

                {{-- Store Items Grid --}}
                <div class="mb-8">
                    <h2 class="text-xl font-black uppercase tracking-tight text-slate-900 mb-6 flex items-center justify-between">
                        <span>Available Merchandise</span>
                        @if(!$isClosed)<span class="text-sm font-bold text-slate-500"><span x-text="Object.values(items).filter(i => i.selected).length">0</span> Selected</span>@endif
                    </h2>

                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3 md:gap-4">
                        @foreach($store->items as $item)
                        @php
                            $types = $item->types ?? [$item->type];
                            $isBackpack = in_array('backpack', $types);
                            $sizedTypes = \App\Models\DesignCatalog::sizedTypes();
                            $itemSizedTypes = array_intersect($types, $sizedTypes);
                            $hasNumber  = $item->designCatalog?->has_number_field ?? false;
                            $hasNameField = $item->designCatalog?->has_name_field ?? false;
                            $typeLabel = $item->designCatalog ? $item->designCatalog->type_label : implode(', ', array_map(fn($t) => str_replace('_', ' ', $t), $types));
                        @endphp

                        <div class="flex flex-col group relative transition-all duration-300"
                             :class="items['{{ $item->id }}'].selected ? 'opacity-90' : ''">

                            <!-- Hidden Select -->
                            <input type="checkbox" name="items[{{ $item->id }}][selected]" value="1" x-model="items['{{ $item->id }}'].selected" class="hidden">
                            <input type="hidden" name="items[{{ $item->id }}][name]" value="{{ $item->name }}" :disabled="!items['{{ $item->id }}'].selected">

                            <!-- Selected Badge -->
                            <div x-show="items['{{ $item->id }}'].selected" x-transition class="absolute top-4 right-4 bg-secondary text-white text-[10px] font-black uppercase tracking-wider px-3 py-1.5 rounded-full z-20 flex items-center gap-1 shadow-md">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                <span x-text="(items['{{ $item->id }}'].qty || 1) > 1 ? ((items['{{ $item->id }}'].qty || 1) + ' Selected') : 'Selected'">Selected</span>
                            </div>

                            <!-- Image Hero -->
                            <div class="aspect-[4/5] bg-white rounded-2xl relative overflow-hidden transition-colors flex items-center justify-center"
                                 :class="items['{{ $item->id }}'].selected ? 'ring-2 ring-secondary ring-offset-2' : ''">
                                @if(!empty($item->image_paths))
                                    @if(count($item->image_paths) > 1)
                                        <div class="w-full h-full relative group/slider" x-data="{ imgIdx: 0, imgs: {{ json_encode($item->image_paths) }}, imgInterval: null }" @mouseenter="imgInterval = setInterval(() => { imgIdx = (imgIdx + 1) % imgs.length }, 1500)" @mouseleave="clearInterval(imgInterval); imgIdx = 0">
                                            <button
                                                type="button"
                                                class="w-full h-full block focus:outline-none"
                                                @click.prevent="previewOpen = true; previewImgs = imgs; previewIdx = imgIdx; previewAlt = '{{ addslashes($item->name) }}'; document.body.style.overflow = 'hidden';"
                                            >
                                                <img :src="imgs[imgIdx]" alt="" class="w-full h-full object-cover object-top transition-opacity duration-300 cursor-zoom-in" loading="lazy">
                                            </button>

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
                                        <button
                                            type="button"
                                            class="w-full h-full block focus:outline-none"
                                            @click.prevent="previewOpen = true; previewImgs = ['{{ $item->image_paths[0] }}']; previewIdx = 0; previewAlt = '{{ addslashes($item->name) }}'; document.body.style.overflow = 'hidden';"
                                        >
                                            <img src="{{ $item->image_paths[0] }}" alt="" class="w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-500 cursor-zoom-in" loading="lazy">
                                        </button>
                                    @endif
                                @elseif($item->image_url)
                                    <button
                                        type="button"
                                        class="w-full h-full block focus:outline-none"
                                        @click.prevent="previewOpen = true; previewImgs = ['{{ $item->image_url }}']; previewIdx = 0; previewAlt = '{{ addslashes($item->name) }}'; document.body.style.overflow = 'hidden';"
                                    >
                                        <img src="{{ $item->image_url }}" alt="" class="w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-500 cursor-zoom-in" loading="lazy">
                                    </button>
                                @else
                                    <div class="text-slate-400 font-medium">No Image</div>
                                @endif
                            </div>

                            <!-- Card Content -->
                            <div class="pt-3 flex flex-col text-center items-center flex-1 w-full px-1">
                                <span class="text-xs md:text-sm font-medium text-red-600 mb-0.5 w-full truncate">{{ $typeLabel }}</span>
                                <h3 class="text-sm md:text-base font-bold truncate w-full" style="font-family: 'Arial Narrow', 'Franklin Gothic Medium', sans-serif; color: #0f172a;" title="{{ $item->name }}">{{ $item->name }}</h3>
                                <div class="text-xs md:text-sm text-slate-500 mt-0.5 mb-3 w-full truncate">
                                    Store Price:
                                    <span class="text-slate-900 font-bold">${{ number_format($item->retail_price, 2) }}</span>
                                </div>
                                
                                
                                <div class="w-full flex items-center justify-center gap-3 mb-3">
                                    {{-- Facebook --}}
                                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(route('store.show', $store->slug)) }}" target="_blank" class="text-slate-400 hover:text-blue-600 transition-colors" title="Share on Facebook">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.469h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.469h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                                    </a>
                                    {{-- Twitter --}}
                                    <a href="https://twitter.com/intent/tweet?url={{ urlencode(route('store.show', $store->slug)) }}&text={{ urlencode('Check out ' . $item->name . ' at ' . $store->name) }}" target="_blank" class="text-slate-400 hover:text-sky-500 transition-colors" title="Share on Twitter">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M23.953 4.57a10 10 0 01-2.825.775 4.958 4.958 0 002.163-2.723c-.951.555-2.005.959-3.127 1.184a4.92 4.92 0 00-8.384 4.482C7.69 8.095 4.067 6.13 1.64 3.162a4.822 4.822 0 00-.666 2.475c0 1.71.87 3.213 2.188 4.096a4.904 4.904 0 01-2.228-.616v.06a4.923 4.923 0 003.946 4.827 4.996 4.996 0 01-2.212.085 4.936 4.936 0 004.604 3.417 9.867 9.867 0 01-6.102 2.105c-.39 0-.779-.023-1.17-.067a13.995 13.995 0 007.557 2.209c9.053 0 13.998-7.496 13.998-13.985 0-.21 0-.42-.015-.63A9.935 9.935 0 0024 4.59z"/></svg>
                                    </a>
                                    {{-- WhatsApp --}}
                                    <a href="https://api.whatsapp.com/send?text={{ urlencode('Check out ' . $item->name . ' at ' . $store->name . ' ' . route('store.show', $store->slug)) }}" target="_blank" class="text-slate-400 hover:text-green-500 transition-colors" title="Share on WhatsApp">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12.031 0C5.385 0 0 5.385 0 12.03c0 2.127.555 4.195 1.613 6.012L.266 23.73l5.85-1.536A11.968 11.968 0 0012.03 24c6.646 0 12.03-5.385 12.03-12.03S18.677 0 12.03 0zM12.03 21.98c-1.802 0-3.565-.484-5.111-1.4l-.367-.217-3.799.997.997-3.702-.239-.38A9.96 9.96 0 012.05 12.03C2.05 6.526 6.527 2.05 12.03 2.05c5.503 0 9.98 4.476 9.98 9.98s-4.477 9.98-9.98 9.98zm5.474-7.48c-.3-.15-1.776-.877-2.051-.977-.275-.1-.476-.15-.675.15s-.777.977-.952 1.176c-.175.2-.35.225-.65.075-.3-.15-1.267-.468-2.414-1.492-.892-.797-1.496-1.782-1.671-2.083-.175-.3-.018-.463.131-.613.135-.135.3-.35.45-.525.15-.175.2-.3.3-.5.1-.2.05-.375-.025-.525-.075-.15-.675-1.626-.925-2.226-.242-.581-.487-.502-.675-.512-.175-.01-.375-.01-.575-.01s-.525.075-.8.375c-.275.3-1.051 1.026-1.051 2.502s1.076 2.895 1.226 3.095c.15.2 2.112 3.22 5.112 4.516.714.309 1.272.493 1.706.63.716.228 1.368.196 1.884.119.577-.086 1.776-.726 2.026-1.426.25-.7.25-1.3.175-1.426-.075-.125-.275-.2-.575-.35z"/></svg>
                                    </a>
                                    {{-- Instagram --}}
                                    <a href="#" @click.prevent="navigator.clipboard.writeText('{{ route('store.show', $store->slug) }}'); alert('Link copied for Instagram!')" class="text-slate-400 hover:text-pink-600 transition-colors" title="Copy link for Instagram">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/></svg>
                                    </a>
                                </div>

                                <div class="mt-auto w-full">
                                    <button type="button" @click.prevent="openPanel('{{ $item->id }}')" class="w-full py-2.5 text-[11px] font-black uppercase tracking-widest rounded-xl transition-all"
                                            :class="items['{{ $item->id }}'].selected ? 'bg-slate-50 border-2 border-slate-300 text-slate-600' : 'bg-secondary text-white hover:bg-[#a11825] shadow-sm hover:shadow-md border-2 border-transparent'"
                                            x-text="items['{{ $item->id }}'].selected ? ((items['{{ $item->id }}'].qty || 1) > 1 ? ('EDIT SIZING (' + items['{{ $item->id }}'].qty + ')') : 'EDIT SIZING') : ( '{{ $isClosed ? 1 : 0 }}' == '1' ? 'VIEW DETAILS' : 'ORDER' )">
                                    </button>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>

                                @if(!$isClosed)
                {{-- Special Notes --}}
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 md:p-8">
                    <label class="block text-[11px] font-black uppercase tracking-widest text-slate-600 mb-1">Special Sizing Notes (Optional)</label>
                    <input type="text" name="special_notes" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none placeholder:text-slate-400 transition-all font-medium" placeholder="e.g. Needs extra length on pants...">
                </div>
                @endif

                {{-- SIZING SLIDE-OVER PANEL --}}
                <div x-show="slideOpen" x-cloak class="fixed inset-0 z-50 flex justify-end">
                    <!-- Full-Size Image Preview & Backdrop -->
                    <div x-show="slideOpen" x-transition.opacity @click="closePanel()" class="absolute inset-0 bg-slate-950/80 backdrop-blur-md flex flex-col p-4 md:p-8 md:pr-[480px]">
                        <button type="button" class="absolute top-6 left-6 text-white/50 hover:text-white transition-colors z-10" @click="closePanel()">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>

                        <!-- Image Viewer -->
                        <div class="w-full h-full flex items-center justify-center relative pointer-events-none" @click.stop>
                            @foreach($store->items as $item)
                                <div x-show="activeItemId === '{{ $item->id }}'" class="w-full h-full flex items-center justify-center p-2 md:p-4">
                                    @if(!empty($item->image_paths))
                                        <div class="relative w-full h-full flex items-center justify-center" x-data="{ imgIdx: 0, imgs: {{ json_encode($item->image_paths) }}, touchStartX: 0, touchEndX: 0 }"
                                             @touchstart.window="if(activeItemId === '{{ $item->id }}') touchStartX = $event.changedTouches[0].screenX"
                                             @touchend.window="if(activeItemId === '{{ $item->id }}') { touchEndX = $event.changedTouches[0].screenX; if(touchStartX - touchEndX > 50) { imgIdx = (imgIdx + 1) % imgs.length; } else if(touchEndX - touchStartX > 50) { imgIdx = (imgIdx - 1 + imgs.length) % imgs.length; } }"
                                             @keydown.right.window="if(activeItemId === '{{ $item->id }}' && slideOpen && imgs.length > 1) imgIdx = (imgIdx + 1) % imgs.length"
                                             @keydown.left.window="if(activeItemId === '{{ $item->id }}' && slideOpen && imgs.length > 1) imgIdx = (imgIdx - 1 + imgs.length) % imgs.length">

                                            <template x-if="imgs.length > 1">
                                                <button type="button" @click.stop="imgIdx = (imgIdx - 1 + imgs.length) % imgs.length" class="absolute left-4 z-10 p-2 bg-black/50 text-white rounded-full hover:bg-black/70 transition-colors pointer-events-auto">
                                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                                </button>
                                            </template>

                                            <img :src="imgs[imgIdx]" class="max-w-full max-h-full object-contain drop-shadow-2xl pointer-events-auto rounded-lg select-none">

                                            <template x-if="imgs.length > 1">
                                                <button type="button" @click.stop="imgIdx = (imgIdx + 1) % imgs.length" class="absolute right-4 md:right-12 z-10 p-2 bg-black/50 text-white rounded-full hover:bg-black/70 transition-colors pointer-events-auto">
                                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                                </button>
                                            </template>

                                            @if(count($item->image_paths) > 1)
                                                <div class="absolute bottom-4 left-0 right-0 flex justify-center gap-2 pointer-events-auto">
                                                    <template x-for="(img, idx) in imgs" :key="idx">
                                                        <button type="button" @click.stop="imgIdx = idx" class="w-2.5 h-2.5 rounded-full transition-colors shadow-sm" :class="idx === imgIdx ? 'bg-primary' : 'bg-white/40 hover:bg-white/80'"></button>
                                                    </template>
                                                </div>
                                            @endif
                                        </div>
                                    @elseif($item->image_url)
                                        <img src="{{ $item->image_url }}" class="max-w-full max-h-full object-contain drop-shadow-2xl pointer-events-auto rounded-lg">
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Panel -->
                    <div x-show="slideOpen"
                         @click.stop
                         x-transition:enter="transition ease-out duration-300 transform"
                         x-transition:enter-start="translate-x-full"
                         x-transition:enter-end="translate-x-0"
                         x-transition:leave="transition ease-in duration-200 transform"
                         x-transition:leave-start="translate-x-0"
                         x-transition:leave-end="translate-x-full"
                         class="relative w-full max-w-md bg-white h-full shadow-2xl flex flex-col">

                        <div class="flex items-center justify-between p-6 border-b border-slate-100 bg-slate-50">
                            <h2 class="text-lg font-black uppercase tracking-tight text-slate-900">Select Sizes</h2>
                            <button type="button" @click="closePanel()" class="text-slate-400 hover:text-slate-900 p-2 rounded-lg hover:bg-slate-200 transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <div class="flex-1 overflow-y-auto p-6">
                            @foreach($store->items as $item)
                            @php
                                $types = $item->types ?? [$item->type];
                                $sizedTypes = \App\Models\DesignCatalog::sizedTypes();
                                $itemSizedTypes = array_intersect($types, $sizedTypes);
                                $hasNumber       = (bool) ($item->designCatalog?->has_number_field ?? false);
                                $hasNameField    = (bool) ($item->designCatalog?->has_name_field ?? false);
                                $hasBackpackName = (bool) ($item->designCatalog?->has_backpack_name_field ?? false);
                                if ($item->relationLoaded('components')) {
                                    foreach ($item->components as $comp) {
                                        if ($comp->designCatalog?->has_name_field) $hasNameField = true;
                                        if ($comp->designCatalog?->has_number_field) $hasNumber = true;
                                        if ($comp->designCatalog?->has_backpack_name_field) $hasBackpackName = true;
                                    }
                                }
                                $compDesignIds = is_array($item->component_design_ids) && !empty($item->component_design_ids)
                                    ? $item->component_design_ids
                                    : (is_array($item->designCatalog?->component_design_ids) ? $item->designCatalog->component_design_ids : []);
                                $compDesignIds = array_values(array_filter($compDesignIds, fn($id) => !empty($id) && is_numeric($id)));
                                if (!empty($compDesignIds) && (!$hasNameField || !$hasNumber || !$hasBackpackName)) {
                                    foreach (\App\Models\DesignCatalog::whereIn('id', $compDesignIds)->get() as $cd) {
                                        if ($cd->has_name_field) $hasNameField = true;
                                        if ($cd->has_number_field) $hasNumber = true;
                                        if ($cd->has_backpack_name_field) $hasBackpackName = true;
                                    }
                                }
                            @endphp

                            <div x-show="activeItemId === '{{ $item->id }}'" class="space-y-6">
                                <div>
                                    <h3 class="text-xl font-black text-slate-900 mb-1">{{ $item->name }}</h3>
                                    <p class="text-[10px] font-bold uppercase tracking-widest text-primary">{{ $item->designCatalog ? $item->designCatalog->type_label : implode(', ', array_map(fn($t) => str_replace('_', ' ', $t), $types)) }}</p>
                                    <p class="text-xs font-bold text-green-700 mt-2">Store Price: ${{ number_format($item->retail_price, 2) }}</p>
                                    @if($item->designCatalog?->description)
                                        <div class="mt-4 p-4 bg-slate-50 border border-slate-200 rounded-xl">
                                            <p class="text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">Product Details</p>
                                            <p class="text-sm text-slate-700 font-medium whitespace-pre-wrap">{{ $item->designCatalog->description }}</p>
                                        </div>
                                    @endif
                                </div>

                                <div class="space-y-5">
                                    {{-- Quantity Selector --}}
                                    <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
                                        <div class="flex items-center justify-between mb-2">
                                            <label class="block text-[11px] font-black uppercase tracking-widest text-slate-700">Quantity</label>
                                            <span class="text-xs font-bold text-slate-500" x-show="(items['{{ $item->id }}'].qty || 1) > 1">
                                                Total: $<span x-text="(((items['{{ $item->id }}'].qty || 1) * {{ (float)$item->retail_price }}).toFixed(2))"></span>
                                            </span>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <button type="button" 
                                                    @click="items['{{ $item->id }}'].qty = Math.max(1, (items['{{ $item->id }}'].qty || 1) - 1)" 
                                                    class="w-10 h-10 rounded-xl bg-white border border-slate-300 text-slate-700 font-black text-lg flex items-center justify-center hover:bg-slate-100 hover:border-slate-400 active:scale-95 transition-all shadow-sm">
                                                −
                                            </button>
                                            <input type="number" 
                                                   name="items[{{ $item->id }}][qty]" 
                                                   min="1" 
                                                   max="10" 
                                                   x-model.number="items['{{ $item->id }}'].qty" 
                                                   :disabled="!items['{{ $item->id }}'].selected && activeItemId !== '{{ $item->id }}'"
                                                   class="w-20 text-center bg-white border border-slate-300 rounded-xl py-2 text-base font-black text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none shadow-sm">
                                            <button type="button" 
                                                    @click="items['{{ $item->id }}'].qty = Math.min(10, (items['{{ $item->id }}'].qty || 1) + 1)" 
                                                    class="w-10 h-10 rounded-xl bg-white border border-slate-300 text-slate-700 font-black text-lg flex items-center justify-center hover:bg-slate-100 hover:border-slate-400 active:scale-95 transition-all shadow-sm">
                                                +
                                            </button>
                                        </div>
                                        <p class="text-[10px] text-slate-500 mt-2 font-medium" x-show="(items['{{ $item->id }}'].qty || 1) > 1">
                                            Select the size for each of your <span class="font-bold text-slate-800" x-text="items['{{ $item->id }}'].qty"></span> units below.
                                        </p>
                                    </div>

                                     @if($item->isPackage() && $item->components->isNotEmpty())
                                        {{-- Packages: 1 to 10 sets --}}
                                        <div class="space-y-4">
                                            @for($u = 1; $u <= 10; $u++)
                                            <div x-show="(items['{{ $item->id }}'].qty || 1) >= {{ $u }}" class="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-4">
                                                <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                                                    <span class="text-xs font-black uppercase tracking-wider text-slate-900">
                                                        <span x-show="(items['{{ $item->id }}'].qty || 1) > 1">Package Set {{ $u }} Sizes & Cut</span>
                                                        <span x-show="(items['{{ $item->id }}'].qty || 1) <= 1">Package Sizes & Cut</span>
                                                    </span>
                                                    <span class="text-[10px] font-bold uppercase tracking-wider text-primary bg-primary/10 px-2.5 py-0.5 rounded-full border border-primary/20">Required</span>
                                                </div>

                                                @php $lockedGender = $item->detectedGenderRestriction(); @endphp
                                                <div class="mb-2">
                                                    <div class="flex items-center justify-between mb-1">
                                                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600">Gender / Cut Pattern <span class="text-red-500">*</span></label>
                                                        @if($lockedGender)
                                                            <span class="text-[10px] font-bold uppercase tracking-wider text-blue-700 bg-blue-50 border border-blue-200 px-1.5 py-0.5 rounded">Locked to {{ $lockedGender === 'Womens / Girls' ? "Women's / Girl's" : "Men's / Boy's" }}</span>
                                                        @endif
                                                    </div>
                                                    <select id="item-{{ $item->id }}-unit-{{ $u - 1 }}-gender"
                                                            name="items[{{ $item->id }}][units][{{ $u - 1 }}][gender]"
                                                            x-model="unitGenders['{{ $item->id }}_{{ $u - 1 }}']"
                                                            @change="unitGenderErrors['{{ $item->id }}_{{ $u - 1 }}'] = false"
                                                            :disabled="(!items['{{ $item->id }}'].selected && activeItemId !== '{{ $item->id }}') || (items['{{ $item->id }}'].qty || 1) < {{ $u }}"
                                                            autocomplete="off"
                                                            class="w-full bg-white border rounded-xl px-3 py-2 text-sm text-slate-900 focus:outline-none font-medium shadow-sm transition-colors"
                                                            :class="unitGenderErrors['{{ $item->id }}_{{ $u - 1 }}'] ? 'border-red-500 ring-2 ring-red-500/20 bg-red-50/30' : 'border-slate-300 focus:border-primary'">
                                                        @if($lockedGender === 'Mens / Boys')
                                                            <option value="Mens / Boys" selected>Men's / Boy's Cut</option>
                                                        @elseif($lockedGender === 'Womens / Girls')
                                                            <option value="Womens / Girls" selected>Women's / Girl's Cut</option>
                                                        @else
                                                            <option value="" disabled selected>Select Cut / Pattern...</option>
                                                            <option value="Mens / Boys">Men's / Boy's Cut</option>
                                                            <option value="Womens / Girls">Women's / Girl's Cut</option>
                                                        @endif
                                                    </select>
                                                    <p x-show="unitGenderErrors['{{ $item->id }}_{{ $u - 1 }}']" x-cloak class="text-red-500 text-xs mt-1 font-bold flex items-center gap-1">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                        Please select a cut pattern.
                                                    </p>
                                                </div>

                                                @foreach($item->components as $component)
                                                    @php
                                                        $compTypes = $component->types ?? [$component->type];
                                                        $compSizedTypes = array_intersect($compTypes, \App\Models\DesignCatalog::sizedTypes());
                                                    @endphp
                                                    @if(!empty($compSizedTypes))
                                                    <div class="pt-2 first:pt-0">
                                                        <h4 class="text-[11px] font-black text-slate-800 mb-2 uppercase tracking-wide">{{ $component->name }}</h4>
                                                        @foreach($compSizedTypes as $t)
                                                            <div class="mb-2 last:mb-0">
                                                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ str_replace('_', ' ', $t) }} Size <span class="text-red-500">*</span></label>
                                                                <select name="items[{{ $item->id }}][units][{{ $u - 1 }}][components][{{ $component->id }}][sizes][{{ $t }}]"
                                                                        :disabled="(!items['{{ $item->id }}'].selected && activeItemId !== '{{ $item->id }}') || (items['{{ $item->id }}'].qty || 1) < {{ $u }}"
                                                                        class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-sm text-slate-900 focus:border-primary focus:outline-none font-medium shadow-sm">
                                                                    <optgroup label="Youth Sizes">
                                                                        @foreach(['YXXS', 'YXS', 'YS', 'YM', 'YL', 'YXL'] as $s)
                                                                            <option value="{{ $s }}">{{ $s }}</option>
                                                                        @endforeach
                                                                    </optgroup>
                                                                    <optgroup label="Adult Sizes">
                                                                        @foreach(['AXS', 'AS', 'AM', 'AL', 'AXL', 'A2XL', 'A3XL'] as $s)
                                                                            <option value="{{ $s }}" {{ $s === 'AM' ? 'selected' : '' }}>{{ $s }}</option>
                                                                        @endforeach
                                                                    </optgroup>
                                                                </select>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                    @endif
                                                @endforeach
                                            </div>
                                            @endfor
                                        </div>
                                    @elseif(!empty($itemSizedTypes))
                                        {{-- Sized items: 1 to 10 units --}}
                                        <div class="space-y-3">
                                            @for($u = 1; $u <= 10; $u++)
                                            <div x-show="(items['{{ $item->id }}'].qty || 1) >= {{ $u }}" class="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-3">
                                                <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                                                    <span class="text-xs font-black uppercase tracking-wider text-slate-900">
                                                        <span x-show="(items['{{ $item->id }}'].qty || 1) > 1">Unit {{ $u }} Size & Cut</span>
                                                        <span x-show="(items['{{ $item->id }}'].qty || 1) <= 1">Select Size & Cut</span>
                                                    </span>
                                                    <span class="text-[10px] font-bold uppercase tracking-wider text-primary bg-primary/10 px-2.5 py-0.5 rounded-full border border-primary/20">Required</span>
                                                </div>

                                                @php $lockedGender = $item->detectedGenderRestriction(); @endphp
                                                <div class="mb-2">
                                                    <div class="flex items-center justify-between mb-1">
                                                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600">Gender / Cut Pattern <span class="text-red-500">*</span></label>
                                                        @if($lockedGender)
                                                            <span class="text-[10px] font-bold uppercase tracking-wider text-blue-700 bg-blue-50 border border-blue-200 px-1.5 py-0.5 rounded">Locked to {{ $lockedGender === 'Womens / Girls' ? "Women's / Girl's" : "Men's / Boy's" }}</span>
                                                        @endif
                                                    </div>
                                                    <select id="item-{{ $item->id }}-unit-{{ $u - 1 }}-gender"
                                                            name="items[{{ $item->id }}][units][{{ $u - 1 }}][gender]"
                                                            x-model="unitGenders['{{ $item->id }}_{{ $u - 1 }}']"
                                                            @change="unitGenderErrors['{{ $item->id }}_{{ $u - 1 }}'] = false"
                                                            :disabled="(!items['{{ $item->id }}'].selected && activeItemId !== '{{ $item->id }}') || (items['{{ $item->id }}'].qty || 1) < {{ $u }}"
                                                            autocomplete="off"
                                                            class="w-full bg-white border rounded-xl px-3 py-2 text-sm text-slate-900 focus:outline-none font-medium shadow-sm transition-colors"
                                                            :class="unitGenderErrors['{{ $item->id }}_{{ $u - 1 }}'] ? 'border-red-500 ring-2 ring-red-500/20 bg-red-50/30' : 'border-slate-300 focus:border-primary'">
                                                        @if($lockedGender === 'Mens / Boys')
                                                            <option value="Mens / Boys" selected>Men's / Boy's Cut</option>
                                                        @elseif($lockedGender === 'Womens / Girls')
                                                            <option value="Womens / Girls" selected>Women's / Girl's Cut</option>
                                                        @else
                                                            <option value="" disabled selected>Select Cut / Pattern...</option>
                                                            <option value="Mens / Boys">Men's / Boy's Cut</option>
                                                            <option value="Womens / Girls">Women's / Girl's Cut</option>
                                                        @endif
                                                    </select>
                                                    <p x-show="unitGenderErrors['{{ $item->id }}_{{ $u - 1 }}']" x-cloak class="text-red-500 text-xs mt-1 font-bold flex items-center gap-1">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                        Please select a cut pattern.
                                                    </p>
                                                </div>

                                                @foreach($itemSizedTypes as $t)
                                                <div>
                                                    @if(count($itemSizedTypes) > 1)
                                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">{{ str_replace('_', ' ', $t) }} Size <span class="text-red-500">*</span></label>
                                                    @endif
                                                    <select name="items[{{ $item->id }}][units][{{ $u - 1 }}][sizes][{{ $t }}]"
                                                            :disabled="(!items['{{ $item->id }}'].selected && activeItemId !== '{{ $item->id }}') || (items['{{ $item->id }}'].qty || 1) < {{ $u }}"
                                                            class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-sm text-slate-900 focus:border-primary focus:outline-none font-medium shadow-sm">
                                                        <optgroup label="Youth Sizes">
                                                            @foreach(['YXXS', 'YXS', 'YS', 'YM', 'YL', 'YXL'] as $s)
                                                                <option value="{{ $s }}">{{ $s }}</option>
                                                            @endforeach
                                                        </optgroup>
                                                        <optgroup label="Adult Sizes">
                                                            @foreach(['AXS', 'AS', 'AM', 'AL', 'AXL', 'A2XL', 'A3XL'] as $s)
                                                                <option value="{{ $s }}" {{ $s === 'AM' ? 'selected' : '' }}>{{ $s }}</option>
                                                            @endforeach
                                                        </optgroup>
                                                    </select>
                                                </div>
                                                @endforeach
                                            </div>
                                            @endfor
                                        </div>
                                    @endif

                                    @if($hasNameField || $hasNumber || $hasBackpackName)
                                        <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-3">
                                            <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                                                <span class="text-xs font-black uppercase tracking-wider text-slate-900">Item Personalization</span>
                                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Applies to this item</span>
                                            </div>
                                            @if($hasNameField)
                                                <div>
                                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Name on Item</label>
                                                    <input type="text"
                                                           name="items[{{ $item->id }}][jersey_name]"
                                                           :disabled="!items['{{ $item->id }}'].selected && activeItemId !== '{{ $item->id }}'"
                                                           placeholder="e.g. SMITH"
                                                           class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none placeholder:text-slate-400 font-medium shadow-sm">
                                                </div>
                                            @endif
                                            @if($hasBackpackName)
                                                <div>
                                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Name on Backpack</label>
                                                    <input type="text"
                                                           name="items[{{ $item->id }}][backpack_name]"
                                                           :disabled="!items['{{ $item->id }}'].selected && activeItemId !== '{{ $item->id }}'"
                                                           placeholder="e.g. Jordan Smith"
                                                           class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none placeholder:text-slate-400 font-medium shadow-sm">
                                                </div>
                                            @endif
                                            @if($hasNumber)
                                                <div>
                                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Number on Jersey</label>
                                                    <input type="text"
                                                           name="items[{{ $item->id }}][jersey_number]"
                                                           :disabled="!items['{{ $item->id }}'].selected && activeItemId !== '{{ $item->id }}'"
                                                           placeholder="e.g. 24"
                                                           maxlength="3"
                                                           class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none placeholder:text-slate-400 font-medium shadow-sm">
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                <div class="pt-8 border-t border-slate-100 mt-8">
                                    @if(!$isClosed)
                                        <button type="button" @click="saveItem('{{ $item->id }}', {{ (!empty($itemSizedTypes) || ($item->isPackage() && $item->components->isNotEmpty())) ? 'true' : 'false' }})" class="w-full py-4 bg-slate-900 text-white font-black uppercase tracking-widest text-sm rounded-xl hover:bg-secondary transition-colors shadow-lg shadow-slate-900/20">
                                            <span x-show="(items['{{ $item->id }}'].qty || 1) > 1">Save & Select (<span x-text="items['{{ $item->id }}'].qty"></span> Items)</span>
                                            <span x-show="(items['{{ $item->id }}'].qty || 1) <= 1">Save & Select</span>
                                        </button>
                                        <button type="button" @click="items['{{ $item->id }}'].selected = false; closePanel()" x-show="items['{{ $item->id }}'].selected" class="w-full py-3 mt-3 bg-red-50 text-red-600 font-bold uppercase tracking-widest text-xs rounded-xl hover:bg-red-100 transition-colors">Remove Item</button>
                                    @else
                                        <button type="button" @click="closePanel()" class="w-full py-4 bg-slate-900 text-white font-black uppercase tracking-widest text-sm rounded-xl hover:bg-secondary transition-colors shadow-lg shadow-slate-900/20">Close Details</button>
                                    @endif
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                                @if(!$isClosed)
                {{-- STICKY BOTTOM SUBMIT BAR --}}
                <div class="fixed bottom-0 left-0 right-0 p-3 md:p-4 bg-emerald-800 border-t-2 border-emerald-500 shadow-[0_-10px_35px_rgba(6,78,59,0.35)] z-40 flex justify-center text-white transition-all">
                    <div class="max-w-[1400px] w-full flex flex-col md:flex-row items-center justify-between gap-4 px-4">
                        <div class="flex flex-wrap items-center gap-x-6 gap-y-1 text-xs">
                            <div>
                                <span class="text-emerald-200 font-bold uppercase text-[10px] tracking-wider block">Items</span>
                                <span class="font-black text-white text-sm"><span x-text="Object.values(items).filter(i => i.selected).length">0</span> Selected</span>
                            </div>
                            @if($store->isInHousePayment())
                                <div x-show="getSubtotal() > 0" class="border-l border-emerald-600/70 pl-4 sm:pl-5">
                                    <span class="text-emerald-200 font-bold uppercase text-[10px] tracking-wider block">Subtotal</span>
                                    <span class="font-bold text-white text-sm">$<span x-text="getSubtotal().toFixed(2)">0.00</span></span>
                                </div>
                                <div x-show="getSubtotal() > 0" class="border-l border-emerald-600/70 pl-4 sm:pl-5">
                                    <span class="text-emerald-200 font-bold uppercase text-[10px] tracking-wider block">Sales Tax {{ $store->isTaxExempt() ? '(Exempt)' : '(7.5%)' }}</span>
                                    <span class="font-bold text-white text-sm">$<span x-text="getTax().toFixed(2)">0.00</span></span>
                                </div>
                                <div x-show="getSubtotal() > 0" class="border-l border-emerald-600/70 pl-4 sm:pl-5 bg-emerald-900/70 px-3 py-1 rounded-lg border border-emerald-400/40">
                                    <span class="text-emerald-200 font-black uppercase text-[10px] tracking-wider block">Total to Pay Coach</span>
                                    <span class="font-black text-white text-base">$<span x-text="getCashTotal().toFixed(2)">0.00</span></span>
                                </div>
                                <div class="hidden sm:block border-l border-emerald-600/70 pl-4 sm:pl-5">
                                    <span class="text-emerald-200 font-bold uppercase text-[10px] tracking-wider block">Payment Method</span>
                                    <span class="text-xs font-semibold text-emerald-100">Pay Coach Directly</span>
                                </div>
                            @elseif($store->isCheckPayment())
                                <div x-show="getSubtotal() > 0" class="border-l border-emerald-600/70 pl-5">
                                    <span class="text-emerald-200 font-bold uppercase text-[10px] tracking-wider block">Estimated Subtotal</span>
                                    <span class="font-black text-white text-base">$<span x-text="getSubtotal().toFixed(2)">0.00</span></span>
                                </div>
                                <div class="hidden sm:block border-l border-emerald-600/70 pl-5">
                                    <span class="text-emerald-200 font-bold uppercase text-[10px] tracking-wider block">Payment Method</span>
                                    <span class="text-xs font-semibold text-emerald-100">Pay by Check / PO (Waived)</span>
                                </div>
                            @else
                                <div x-show="getSubtotal() > 0" class="border-l border-emerald-600/70 pl-3 sm:pl-4">
                                    <span class="text-emerald-200 font-bold uppercase text-[10px] tracking-wider block">Subtotal</span>
                                    <span class="font-bold text-white text-xs sm:text-sm">$<span x-text="getSubtotal().toFixed(2)">0.00</span></span>
                                </div>
                                <div x-show="getSubtotal() > 0 && !isTaxExempt" class="border-l border-emerald-600/70 pl-3 sm:pl-4">
                                    <span class="text-emerald-200 font-bold uppercase text-[10px] tracking-wider block">Tax (7.5%)</span>
                                    <span class="font-bold text-white text-xs sm:text-sm">$<span x-text="getTax().toFixed(2)">0.00</span></span>
                                </div>
                                <div x-show="getSubtotal() > 0" class="border-l border-emerald-600/70 pl-3 sm:pl-4">
                                    <span class="text-emerald-200 font-bold uppercase text-[10px] tracking-wider block">Card Fee</span>
                                    <span class="font-bold text-white text-xs sm:text-sm">$<span x-text="getProcessingFee().toFixed(2)">0.00</span></span>
                                </div>
                                <div x-show="getSubtotal() > 0" class="border-l border-emerald-600/70 pl-3 sm:pl-4 bg-emerald-900/70 px-3 py-1 rounded-lg border border-emerald-400/40">
                                    <span class="text-emerald-200 font-black uppercase text-[10px] tracking-wider block">Total Due</span>
                                    <span class="font-black text-white text-sm sm:text-base">$<span x-text="getGrandTotal().toFixed(2)">0.00</span></span>
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-col sm:flex-row items-center gap-4 w-full md:w-auto">
                            <label class="flex items-center gap-2.5 cursor-pointer text-xs md:text-sm text-emerald-50 select-none bg-emerald-900/80 border-2 border-emerald-400 px-4 py-2.5 rounded-xl shadow-sm hover:bg-emerald-900 transition-colors">
                                <input type="checkbox" name="policy_agreed" x-model="policyAgreed" required class="rounded text-emerald-600 focus:ring-white w-4 h-4 md:w-5 md:h-5 accent-emerald-400 cursor-pointer flex-shrink-0">
                                <span>I agree: <strong class="text-white font-black text-sm md:text-base uppercase tracking-tight underline decoration-emerald-300">All sales final</strong> (no refunds/returns).</span>
                            </label>

                            <button type="submit" 
                                    :disabled="!policyAgreed || Object.values(items).filter(i => i.selected).length === 0"
                                    :class="(!policyAgreed || Object.values(items).filter(i => i.selected).length === 0) ? 'opacity-50 cursor-not-allowed bg-emerald-950 text-emerald-300 border border-emerald-700' : 'bg-white text-emerald-900 hover:bg-emerald-50 hover:shadow-xl hover:scale-[1.02] active:scale-95 shadow-lg'"
                                    class="w-full sm:w-auto px-8 py-3.5 text-xs font-black uppercase tracking-widest rounded-xl transition-all flex items-center justify-center gap-2 flex-shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                @if($store->isOnlinePayment())
                                    <span>Pay with Card</span>
                                @else
                                    <span>Submit My Order</span>
                                @endif
                            </button>
                        </div>
                    </div>
                </div>

                @endif

                <!-- Duplicate Order Confirmation Modal -->
                <div x-show="duplicateModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
                    <div @click.away="duplicateModalOpen = false" class="bg-white rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden border border-slate-200">
                        <div class="p-5 bg-amber-50 border-b border-amber-200 flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3">
                                <div class="w-9 h-9 rounded-full bg-amber-100 border border-amber-300 flex items-center justify-center flex-shrink-0">
                                    <svg class="w-5 h-5 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                                </div>
                                <div>
                                    <h3 class="text-base font-black uppercase tracking-tight text-slate-900">Already Placed an Order?</h3>
                                    <p class="text-xs text-amber-900 font-medium mt-0.5">We found an existing order in this store under <strong x-text="parentEmail"></strong>.</p>
                                </div>
                            </div>
                            <button type="button" @click="duplicateModalOpen = false" class="text-slate-400 hover:text-slate-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <div class="p-5 space-y-4">
                            <p class="text-xs text-slate-700 leading-relaxed">
                                If you only need to <strong>change sizes or update details</strong> (for example after trying on a sizing kit), please <strong>edit your existing order</strong> instead of submitting a brand-new order.
                            </p>
                            <div class="space-y-2">
                                <template x-for="dup in duplicateOrders" :key="dup.id">
                                    <div class="flex items-center justify-between gap-2 p-3 bg-slate-50 border border-slate-200 rounded-xl">
                                        <div class="text-xs">
                                            <div class="font-black text-slate-900" x-text="dup.athlete_name"></div>
                                            <div class="text-[11px] text-slate-500" x-text="dup.items_count + ' item' + (dup.items_count === 1 ? '' : 's') + (dup.created_at ? ' · Placed ' + dup.created_at : '')"></div>
                                        </div>
                                        <button type="button" @click="openExistingOrderToEdit(dup.id)" class="px-3.5 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-black uppercase tracking-wider rounded-xl shadow-sm transition-colors">
                                            Edit Existing Order
                                        </button>
                                    </div>
                                </template>
                            </div>
                            <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-2">
                                <button type="button" @click="duplicateModalOpen = false" class="w-full sm:w-auto px-4 py-2 text-xs font-bold text-slate-600 hover:text-slate-900">
                                    Cancel
                                </button>
                                <button type="button" @click="confirmDuplicateAndSubmit()" class="w-full sm:w-auto px-4 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-black uppercase tracking-wider rounded-xl shadow-sm transition-colors">
                                    No, Place a Separate New Order
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Image Preview Modal -->
                <div x-show="previewOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 md:p-8"
                     @touchstart.window="if(previewOpen) touchStartX = $event.changedTouches[0].screenX"
                     @touchend.window="if(previewOpen) { touchEndX = $event.changedTouches[0].screenX; if(touchStartX - touchEndX > 50) { previewIdx = (previewIdx + 1) % previewImgs.length; } else if(touchEndX - touchStartX > 50) { previewIdx = (previewIdx - 1 + previewImgs.length) % previewImgs.length; } }"
                     @keydown.escape.window="previewOpen = false; document.body.style.overflow = 'auto';"
                     @keydown.right.window="if(previewOpen && previewImgs.length > 1) previewIdx = (previewIdx + 1) % previewImgs.length"
                     @keydown.left.window="if(previewOpen && previewImgs.length > 1) previewIdx = (previewIdx - 1 + previewImgs.length) % previewImgs.length">

                    <div class="absolute inset-0 bg-slate-950/80 backdrop-blur-md" @click="previewOpen = false; document.body.style.overflow = 'auto';"></div>

                    <button
                        type="button"
                        class="absolute top-6 left-6 text-white/60 hover:text-white transition-colors z-[60] focus:outline-none"
                        @click="previewOpen = false; document.body.style.overflow = 'auto';"
                    >
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>

                    <template x-if="previewImgs.length > 1">
                        <button type="button" @click.stop="previewIdx = (previewIdx - 1 + previewImgs.length) % previewImgs.length" class="absolute left-4 md:left-8 top-1/2 -translate-y-1/2 z-[60] p-3 bg-black/50 text-white rounded-full hover:bg-black/70 transition-colors focus:outline-none">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        </button>
                    </template>

                    <template x-if="previewImgs.length > 1">
                        <button type="button" @click.stop="previewIdx = (previewIdx + 1) % previewImgs.length" class="absolute right-4 md:right-8 top-1/2 -translate-y-1/2 z-[60] p-3 bg-black/50 text-white rounded-full hover:bg-black/70 transition-colors focus:outline-none">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    </template>

                    <template x-if="previewImgs.length > 1">
                        <div class="absolute bottom-8 left-0 right-0 flex justify-center gap-3 z-[60]">
                            <template x-for="(img, idx) in previewImgs" :key="idx">
                                <button type="button" @click.stop="previewIdx = idx" class="w-3 h-3 rounded-full transition-colors shadow-sm focus:outline-none" :class="idx === previewIdx ? 'bg-primary' : 'bg-white/40 hover:bg-white/80'"></button>
                            </template>
                        </div>
                    </template>

                    <div class="relative max-w-6xl w-full max-h-[90vh] flex items-center justify-center pointer-events-none z-[55]">
                        <img :src="previewImgs[previewIdx]" :alt="previewAlt" class="max-w-full max-h-[90vh] object-contain rounded-lg shadow-2xl border border-white/20 select-none pointer-events-auto">
                    </div>
                </div>
            </form>
        @endif

        {{-- Placed Orders Accordion --}}
        <script>
        function orderItemManager(configOrId) {
            let config = {};
            if (typeof configOrId === 'string') {
                const el = document.getElementById(configOrId);
                if (el) {
                    try {
                        config = JSON.parse(el.textContent);
                    } catch (e) {
                        console.error('Error parsing order JSON:', e);
                    }
                }
            } else if (typeof configOrId === 'object' && configOrId !== null) {
                config = configOrId;
            }

            return {
                viewModal: false,
                name: config.name || '',
                editMode: false,
                pinPrompt: false,
                enteredPin: '',
                pinError: '',
                isVerifying: false,
                isSaving: false,
                saveSuccess: false,
                saveMessage: '',
                editItems: JSON.parse(JSON.stringify(config.items || [])).map(i => {
                    const hasSizes = i.sizes && Object.keys(i.sizes).length > 0;
                    const hasComponents = i.components && i.components.length > 0;
                    return {
                        ...i,
                        gender: (!hasSizes && !hasComponents) ? 'Unisex' : (i.gender || config.orderGender || 'Unisex')
                    };
                }),
                customFields: config.customFields || {},
                async verifyPin() {
                    if (!this.enteredPin || this.enteredPin.trim().length !== 4) {
                        this.pinError = 'Please enter a valid 4-digit PIN.';
                        return;
                    }
                    this.isVerifying = true;
                    this.pinError = '';
                    try {
                        const res = await fetch(config.verifyPinUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({ pin: this.enteredPin.trim() })
                        });
                        const body = await res.json();
                        this.isVerifying = false;
                        if (res.ok && body.success) {
                            this.pinPrompt = false;
                            this.editMode = true;
                            this.pinError = '';
                        } else {
                            this.pinError = body.message || 'Incorrect 4-digit PIN.';
                        }
                    } catch (err) {
                        this.isVerifying = false;
                        this.pinError = 'Verification error. Please try again.';
                    }
                },
                async saveSizes() {
                    this.isSaving = true;
                    this.pinError = '';
                    try {
                        const res = await fetch(config.updateSizesUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({
                                pin: this.enteredPin.trim(),
                                items: this.editItems,
                                jersey_name: this.customFields.jersey_name,
                                jersey_number: this.customFields.jersey_number,
                                backpack_name: this.customFields.backpack_name,
                                special_notes: this.customFields.special_notes
                            })
                        });
                        const body = await res.json();
                        this.isSaving = false;
                        if (res.ok && body.success) {
                            this.saveSuccess = true;
                            this.saveMessage = body.message;
                            this.editMode = false;
                            setTimeout(function() { window.location.reload(); }, 1200);
                        } else {
                            this.pinError = body.message || 'Unable to update sizing.';
                        }
                    } catch (err) {
                        this.isSaving = false;
                        this.pinError = 'Server error while saving sizing. Please try again.';
                    }
                }
            };
        }
        </script>

        <div id="placed-orders-section" x-data="{ rosterOpen: true, search: '' }" @open-order-edit.window="rosterOpen = true; search = ''" @open-placed-orders.window="rosterOpen = true" class="bg-white border border-slate-200 rounded-2xl shadow-sm mb-24 overflow-hidden">
            <button type="button" @click="rosterOpen = !rosterOpen" class="w-full flex items-center justify-between p-4 md:p-6 bg-white hover:bg-slate-50 transition-colors focus:outline-none text-left border-b border-transparent" :class="rosterOpen ? 'border-slate-100 bg-slate-50/50' : ''">
                <div>
                    <h2 class="text-xl font-black uppercase tracking-tight text-slate-900">Placed Orders</h2>
                    <p class="text-xs font-bold text-slate-500 mt-1">Please note all submitted orders below. Click "View Order" to review order details.</p>
                </div>
                <div class="flex items-center gap-4">
                    <span class="hidden sm:inline-block text-[10px] font-bold uppercase tracking-widest text-slate-500 bg-slate-100 px-3 py-1 rounded-full border border-slate-200">{{ $store->parentOrders->count() }} Entries</span>
                    <svg class="w-6 h-6 text-slate-400 transition-transform duration-300" :class="rosterOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>
            </button>

            <div x-show="rosterOpen" x-transition.opacity class="p-6 md:p-8">
                <div class="mb-6 flex justify-between items-center gap-4">
                    <form autocomplete="off" onsubmit="return false;" class="relative flex-1 max-w-md" role="search">
                        <!-- Trap browser autofill heuristics -->
                        <input type="text" style="display:none" aria-hidden="true" tabindex="-1">
                        <input type="password" style="display:none" aria-hidden="true" tabindex="-1">

                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </div>
                        <input type="search"
                               name="search_roster_name"
                               id="search_roster_name"
                               autocomplete="new-password"
                               readonly
                               onfocus="this.removeAttribute('readonly');"
                               onclick="this.removeAttribute('readonly');"
                               ontouchstart="this.removeAttribute('readonly');"
                               autocorrect="off"
                               autocapitalize="off"
                               spellcheck="false"
                               role="searchbox"
                               x-model="search"
                               x-init="search = ''; $el.value = ''; setTimeout(() => { if (!search) $el.value = ''; }, 200); setTimeout(() => { if (!search) $el.value = ''; }, 800);"
                               placeholder="Search by name..."
                               class="w-full bg-slate-50 border border-slate-300 rounded-xl pl-10 pr-4 py-2.5 text-sm text-slate-900 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none placeholder:text-slate-400 font-medium transition-all">
                    </form>
                </div>

                @if($store->parentOrders->isEmpty())
                    <div class="text-center p-12 border-2 border-dashed border-slate-200 rounded-3xl bg-slate-50/50">
                        <svg class="w-12 h-12 text-slate-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <p class="text-slate-500 font-black uppercase tracking-widest text-sm">No Roster Entries Yet</p>
                        <p class="text-slate-400 text-xs mt-2 font-medium">Be the first to submit your sizing.</p>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach($store->parentOrders as $order)
                        <script type="application/json" id="order-data-{{ $order->id }}">
                        {!! json_encode([
                            'name' => strtolower($order->athlete_name),
                            'verifyPinUrl' => route('store.order.verify-pin', ['slug' => $store->slug, 'order' => $order->id]),
                            'updateSizesUrl' => route('store.order.update-sizes', ['slug' => $store->slug, 'order' => $order->id]),
                            'csrfToken' => csrf_token(),
                            'orderGender' => (string)($order->gender ?? 'Mens / Boys'),
                            'items' => is_array($order->items_json) ? $order->items_json : [],
                            'customFields' => [
                                'jersey_name' => (string)($order->jersey_name ?? ''),
                                'jersey_number' => (string)($order->jersey_number ?? ''),
                                'backpack_name' => (string)($order->backpack_name ?? ''),
                                'special_notes' => (string)($order->special_notes ?? ''),
                            ]
                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}
                        </script>
                        <div x-data="orderItemManager('order-data-{{ $order->id }}')"
                             @open-order-edit.window="if ($event.detail && Number($event.detail.orderId) === {{ $order->id }}) { viewModal = true; editMode = false; pinPrompt = {{ !empty($order->edit_pin) && !$isClosed ? 'true' : 'false' }}; pinError = ''; }"
                             x-show="search === '' || name.includes(search.toLowerCase())"
                             class="bg-white border border-slate-200 rounded-xl p-3 flex items-center justify-between shadow-sm hover:border-primary/40 transition-colors">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-slate-50 border border-slate-200 flex items-center justify-center font-black text-primary text-xs flex-shrink-0">{{ substr($order->athlete_name, 0, 1) }}</div>
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-900 text-xs truncate max-w-[120px] sm:max-w-[150px]">{{ $order->athlete_name }}</div>
                                    <div class="flex items-center gap-1.5 mt-0.5">
                                        <span class="text-[9px] text-slate-500 font-black uppercase tracking-widest">{{ collect(is_array($order->items_json) ? $order->items_json : [])->sum(fn($i) => $i['qty'] ?? 1) }} items</span>
                                        @if($order->is_edited)
                                            <span class="text-[8px] font-black uppercase tracking-wider text-orange-600 bg-orange-50 px-1 rounded border border-orange-200">Edited</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 flex-shrink-0">
                                <button type="button" @click.stop="viewModal = true; editMode = false; pinPrompt = false; pinError = ''" class="text-[9px] font-black uppercase tracking-widest text-red-500 hover:text-red-700 px-2 py-1 transition-colors">view order</button>
                                @if($order->isPaid())
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-700 border border-emerald-200">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                        Paid
                                    </span>
                                @elseif($store->isCheckPayment())
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-blue-100 text-blue-700 border border-blue-200">
                                        Check / PO
                                    </span>
                                @elseif($store->isOnlinePayment())
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-100 text-amber-700 border border-amber-200">
                                        Pay Due
                                    </span>
                                @else
                                    <span class="w-5 h-5 flex items-center justify-center bg-green-100 text-green-600 rounded-full border border-green-200 flex-shrink-0">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                    </span>
                                @endif
                            </div>

                            <!-- Modal -->
                            <div x-show="viewModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
                                <div @click.away="viewModal = false" class="bg-white rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden animate-fade-in relative max-h-[90vh] flex flex-col text-left">
                                    <div class="p-5 border-b border-slate-100 bg-slate-50 flex justify-between items-center">
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <h3 class="font-black uppercase tracking-tight text-slate-900">Order Details</h3>
                                                @if($order->is_edited)
                                                    <span class="text-[9px] font-black uppercase px-1.5 py-0.5 bg-orange-100 text-orange-700 rounded border border-orange-200">Updated</span>
                                                @endif
                                            </div>
                                            <p class="text-xs font-bold text-slate-500">{{ $order->athlete_name }}</p>
                                        </div>
                                        <button @click="viewModal = false" class="text-slate-400 hover:text-slate-600 transition-colors">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </div>
                                    <div class="p-5 overflow-y-auto flex-1 bg-white">
                                        {{-- Success message if just updated --}}
                                        <div x-show="saveSuccess" class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-800 text-xs font-bold flex items-center gap-2">
                                            <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                            <span x-text="saveMessage"></span>
                                        </div>

                                        {{-- Normal View Mode --}}
                                        <div x-show="!editMode">
                                            @if(is_array($order->items_json) && count($order->items_json) > 0)
                                                <div class="space-y-4">
                                                    @foreach($order->items_json as $item)
                                                        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50">
                                                            <div class="flex items-start justify-between gap-2">
                                                                <div class="font-bold text-slate-900 text-sm mb-1">{{ $item['name'] ?? 'Unknown Item' }}</div>
                                                                @if(!empty($item['gender']) || !empty($order->gender))
                                                                    <span class="text-[9px] font-black uppercase tracking-wider px-2 py-0.5 rounded bg-slate-200 text-slate-700">
                                                                        {{ $item['gender'] ?? $order->gender }}
                                                                    </span>
                                                                @endif
                                                            </div>
                                                            <div class="text-[10px] font-black uppercase tracking-widest text-primary mb-3">Qty: {{ $item['qty'] ?? 1 }}</div>

                                                            @if(!empty($item['sizes']) && is_array($item['sizes']))
                                                                 <div class="grid grid-cols-2 gap-2 mt-2">
                                                                    @foreach($item['sizes'] as $type => $size)
                                                                        <div class="bg-white border border-slate-200 rounded text-[11px] px-2 py-1.5 flex justify-between items-center shadow-sm">
                                                                            <span class="text-slate-500 font-bold uppercase">{{ str_replace('_', ' ', $type) }}:</span>
                                                                            <span class="text-slate-900 font-black">{{ $size }}</span>
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            @endif

                                                            @if(!empty($item['components']) && is_array($item['components']))
                                                                <div class="space-y-1.5 mt-2">
                                                                    @foreach($item['components'] as $comp)
                                                                        <div class="bg-white border border-slate-200 rounded p-2 text-xs">
                                                                            <div class="font-bold text-slate-800 text-[11px]">{{ $comp['name'] ?? 'Component' }}</div>
                                                                            @if(!empty($comp['sizes']) && is_array($comp['sizes']))
                                                                                <div class="flex gap-2 flex-wrap mt-1">
                                                                                    @foreach($comp['sizes'] as $type => $size)
                                                                                        <span class="text-slate-500 font-bold uppercase text-[10px]">{{ str_replace('_', ' ', $type) }}: <strong class="text-slate-900">{{ $size }}</strong></span>
                                                                                    @endforeach
                                                                                </div>
                                                                            @endif
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif

                                            {{-- Self-Service Size Edit Controls --}}
                                            @if(!$isClosed)
                                                <div x-show="!pinPrompt" class="mt-5 p-4 rounded-xl bg-amber-50/80 border border-amber-200 flex flex-col sm:flex-row items-center justify-between gap-3">
                                                    <div>
                                                        <div class="text-xs font-black uppercase tracking-wider text-slate-900 flex items-center gap-1.5">
                                                            <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                                                            <span>Need to edit your sizes?</span>
                                                        </div>
                                                        <p class="text-[11px] text-amber-900 font-medium mt-0.5">Use your 4-digit PIN to adjust sizes until the store closes.</p>
                                                    </div>
                                                    <button type="button" @click="pinPrompt = true; pinError = ''" class="w-full sm:w-auto px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white font-black uppercase tracking-wider text-xs rounded-xl shadow-sm transition-colors flex items-center justify-center gap-1.5 flex-shrink-0">
                                                        <svg class="w-3.5 h-3.5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                        <span>Edit Sizing</span>
                                                    </button>
                                                </div>

                                                {{-- PIN Unlock Prompt --}}
                                                <div x-show="pinPrompt" x-cloak class="mt-5 p-4 rounded-xl bg-amber-50 border-2 border-amber-300">
                                                    <div class="flex items-center justify-between mb-2">
                                                        <span class="text-xs font-black uppercase tracking-wider text-amber-950 flex items-center gap-1.5">
                                                            <svg class="w-4 h-4 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                                            Enter Your 4-Digit Order PIN
                                                        </span>
                                                        <button type="button" @click="pinPrompt = false; pinError = ''" class="text-xs font-bold text-amber-800 hover:text-amber-950 underline">Cancel</button>
                                                    </div>
                                                    <p class="text-xs text-amber-900 mb-3">Please enter the 4-digit PIN you created at checkout to unlock order sizing edits.</p>
                                                    <div class="flex items-center gap-2">
                                                        <input type="password" maxlength="4" pattern="[0-9]{4}" inputmode="numeric" x-model="enteredPin" @keydown.enter.prevent="verifyPin()" placeholder="••••" class="w-28 bg-white border border-amber-300 rounded-xl px-3 py-2 text-center text-xl font-mono font-black tracking-[0.3em] text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500 shadow-sm">
                                                        <button type="button" @click="verifyPin()" :disabled="isVerifying" class="px-5 py-2.5 bg-amber-600 hover:bg-amber-700 disabled:opacity-50 text-white font-black uppercase tracking-wider text-xs rounded-xl shadow-sm transition-colors flex items-center gap-1.5">
                                                            <span x-show="!isVerifying">Unlock Sizing</span>
                                                            <span x-show="isVerifying">Verifying...</span>
                                                        </button>
                                                    </div>
                                                    <div x-show="pinError" class="text-xs font-bold text-red-600 mt-2" x-text="pinError"></div>
                                                    <p class="text-[10px] text-amber-800/90 mt-2 font-medium">Forgot your PIN? Please contact your coach — they have your order PIN on file in their coach portal.</p>
                                                </div>
                                            @else
                                                <div class="mt-5 p-3 rounded-xl bg-slate-100 border border-slate-200 text-xs text-slate-600 flex items-center gap-2">
                                                    <svg class="w-4 h-4 text-slate-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                                    <span>This team store is now closed for production. Sizing edits are locked.</span>
                                                </div>
                                            @endif
                                        </div>

                                        {{-- Interactive Edit Mode (Unlocked via PIN) --}}
                                        <div x-show="editMode" x-cloak class="space-y-4">
                                            <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center justify-between text-xs text-emerald-800 font-bold">
                                                <span class="flex items-center gap-1.5">
                                                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                                    PIN Verified — Adjust your sizes below:
                                                </span>
                                                <button type="button" @click="editMode = false" class="text-slate-500 hover:text-slate-800 underline font-normal">Cancel</button>
                                            </div>

                                            <template x-for="(item, idx) in editItems" :key="idx">
                                                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50">
                                                    <div class="font-bold text-slate-900 text-sm mb-1" x-text="item.name || 'Custom Item'"></div>
                                                    <div class="text-[10px] font-black uppercase tracking-widest text-primary mb-2">Qty: <span x-text="item.qty || 1"></span></div>

                                                    <template x-if="(item.sizes && Object.keys(item.sizes).length > 0) || (item.components && item.components.length > 0)">
                                                        <div class="mb-3">
                                                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Gender / Cut Pattern</label>
                                                            <select x-model="item.gender" class="w-full bg-white border border-slate-300 rounded text-xs px-2.5 py-1.5 font-bold text-slate-900 focus:outline-none focus:border-primary">
                                                                <option value="Mens / Boys">Men's / Boy's Cut</option>
                                                                <option value="Womens / Girls">Women's / Girl's Cut</option>
                                                            </select>
                                                        </div>
                                                    </template>

                                                    <template x-if="item.sizes && Object.keys(item.sizes).length > 0">
                                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mt-2">
                                                            <template x-for="(size, type) in item.sizes" :key="type">
                                                                <div class="bg-white border border-slate-200 rounded-lg p-2.5 shadow-sm">
                                                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1" x-text="type.replace(/_/g, ' ') + ' Size'"></label>
                                                                    <select x-model="item.sizes[type]" class="w-full bg-slate-50 border border-slate-300 rounded text-xs px-2 py-1.5 font-black text-slate-900 focus:outline-none focus:border-primary">
                                                                        @foreach($sizeChart as $sz)
                                                                            <option value="{{ $sz }}">{{ $sz }}</option>
                                                                        @endforeach
                                                                    </select>
                                                                </div>
                                                            </template>
                                                        </div>
                                                    </template>

                                                    <template x-if="item.components && item.components.length > 0">
                                                        <div class="space-y-2 mt-2">
                                                            <template x-for="(comp, cIdx) in item.components" :key="cIdx">
                                                                <div class="bg-white border border-slate-200 rounded-lg p-2.5">
                                                                    <div class="font-bold text-slate-800 text-xs mb-1.5" x-text="comp.name || 'Component'"></div>
                                                                    <template x-if="comp.sizes && Object.keys(comp.sizes).length > 0">
                                                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                                            <template x-for="(cSize, cType) in comp.sizes" :key="cType">
                                                                                <div>
                                                                                    <label class="block text-[9px] font-bold uppercase text-slate-500 mb-0.5" x-text="cType.replace(/_/g, ' ')"></label>
                                                                                    <select x-model="comp.sizes[cType]" class="w-full bg-slate-50 border border-slate-300 rounded text-xs px-2 py-1 font-bold text-slate-900 focus:outline-none focus:border-primary">
                                                                                        @foreach($sizeChart as $sz)
                                                                                            <option value="{{ $sz }}">{{ $sz }}</option>
                                                                                        @endforeach
                                                                                    </select>
                                                                                </div>
                                                                            </template>
                                                                        </div>
                                                                    </template>
                                                                </div>
                                                            </template>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>

                                            {{-- Optional personalization fields --}}
                                            @if($order->jersey_name || $order->jersey_number || $order->backpack_name)
                                            <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-3">
                                                <div class="text-xs font-black uppercase tracking-wider text-slate-700">Personalization Details</div>
                                                <div class="grid grid-cols-2 gap-3">
                                                    @if($order->jersey_name !== null)
                                                    <div>
                                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Jersey Name</label>
                                                        <input type="text" x-model="customFields.jersey_name" class="w-full bg-white border border-slate-300 rounded px-2.5 py-1.5 text-xs text-slate-900 font-bold focus:outline-none focus:border-primary">
                                                    </div>
                                                    @endif
                                                    @if($order->jersey_number !== null)
                                                    <div>
                                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Jersey Number</label>
                                                        <input type="text" x-model="customFields.jersey_number" maxlength="3" class="w-full bg-white border border-slate-300 rounded px-2.5 py-1.5 text-xs text-slate-900 font-bold focus:outline-none focus:border-primary">
                                                    </div>
                                                    @endif
                                                    @if($order->backpack_name !== null)
                                                    <div class="col-span-2">
                                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Backpack Name</label>
                                                        <input type="text" x-model="customFields.backpack_name" class="w-full bg-white border border-slate-300 rounded px-2.5 py-1.5 text-xs text-slate-900 font-bold focus:outline-none focus:border-primary">
                                                    </div>
                                                    @endif
                                                </div>
                                            </div>
                                            @endif

                                            <div x-show="pinError" class="text-xs font-bold text-red-600" x-text="pinError"></div>

                                            <div class="flex items-center gap-3 pt-2">
                                                <button type="button" @click="saveSizes()" :disabled="isSaving" class="flex-1 py-3 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white font-black uppercase tracking-wider text-xs rounded-xl shadow-md transition-colors flex items-center justify-center gap-2">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                                    <span x-show="!isSaving">Save Size Changes</span>
                                                    <span x-show="isSaving">Saving Changes...</span>
                                                </button>
                                                <button type="button" @click="editMode = false" class="py-3 px-5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold uppercase tracking-wider text-xs rounded-xl transition-colors">
                                                    Cancel
                                                </button>
                                            </div>
                                        </div>

                                            {{-- Payment Section inside Placed Orders Modal --}}
                                            @php
                                                $isTaxExempt = (bool) ($store->isTaxExempt() || $order->user?->is_tax_exempt);
                                                $orderSubtotal = (float) $order->getCalculatedSubtotal($store);
                                                $taxRate = $isTaxExempt ? 0.00 : (float) config('services.stripe.tax_rate', 0.075);

                                                if ($order->isPaid()) {
                                                    $orderTax = (float) ($order->tax_amount ?? 0);
                                                    $orderFee = (float) ($order->fee_amount ?? 0);
                                                    $orderGrandTotal = (float) ($order->total_paid ?? 0);
                                                } else {
                                                    $orderTax = $isTaxExempt ? 0.00 : round($orderSubtotal * $taxRate, 2);
                                                    if ($orderSubtotal > 0) {
                                                        $feePercent = (float) config('services.stripe.fee_percent', 0.029);
                                                        $feeFixed = (float) config('services.stripe.fee_fixed', 0.30);
                                                        $preFeeTotal = $orderSubtotal + $orderTax;
                                                        $orderGrandTotal = round(($preFeeTotal + $feeFixed) / (1 - $feePercent), 2);
                                                        $orderFee = round($orderGrandTotal - $preFeeTotal, 2);
                                                    } else {
                                                        $orderFee = 0.00;
                                                        $orderGrandTotal = 0.00;
                                                    }
                                                }
                                            @endphp

                                            @if($store->isOnlinePayment())
                                                <div class="mt-5 p-4 rounded-xl border {{ $order->isPaid() ? 'bg-emerald-50 border-emerald-200' : 'bg-slate-50 border-slate-200' }}">
                                                    <div class="flex items-center justify-between mb-3">
                                                        <span class="text-xs font-black uppercase tracking-wider text-slate-700">Payment Status</span>
                                                        @if($order->isPaid())
                                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-emerald-600 text-white shadow-sm">
                                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                                                Paid Online
                                                            </span>
                                                        @else
                                                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-amber-500 text-white shadow-sm">
                                                                Pending Payment
                                                            </span>
                                                        @endif
                                                    </div>

                                                    <div class="space-y-1.5 text-xs border-t border-slate-200/80 pt-3">
                                                        <div class="flex justify-between text-slate-600">
                                                            <span>Subtotal:</span>
                                                            <span class="font-bold text-slate-900">${{ number_format($orderSubtotal, 2) }}</span>
                                                        </div>
                                                        @if($isTaxExempt)
                                                        <div class="flex justify-between text-slate-600">
                                                            <span class="flex items-center gap-1.5">
                                                                <span>Sales Tax:</span>
                                                                <span class="text-[9px] font-black uppercase tracking-wider text-blue-700 bg-blue-100/70 border border-blue-200 px-1.5 py-0.5 rounded">501(c)(3) Waived</span>
                                                            </span>
                                                            <span class="font-bold text-slate-900">$0.00</span>
                                                        </div>
                                                        @elseif((float) $orderTax > 0)
                                                        <div class="flex justify-between text-slate-600">
                                                            <span>Sales Tax (7.5%):</span>
                                                            <span class="font-bold text-slate-900">${{ number_format($orderTax, 2) }}</span>
                                                        </div>
                                                        @endif
                                                        <div class="flex justify-between text-slate-600">
                                                            <span>Card Processing Fee:</span>
                                                            <span class="font-bold text-slate-900">${{ number_format($orderFee, 2) }}</span>
                                                        </div>
                                                        <div class="flex justify-between text-sm font-black text-slate-900 border-t border-slate-200 pt-2 mt-2">
                                                            <span>Total Due:</span>
                                                            <span class="text-emerald-700 font-black">${{ number_format($orderGrandTotal, 2) }}</span>
                                                        </div>
                                                    </div>

                                                    @if(!$order->isPaid())
                                                        <form action="{{ route('store.order.pay', ['slug' => $store->slug, 'order' => $order->id]) }}" method="POST" target="_blank" class="mt-4" x-data="{ agreed: false }">
                                                            @csrf
                                                            <label class="flex items-start gap-3 p-3.5 md:p-4 rounded-xl bg-amber-50 border-2 border-amber-300 cursor-pointer select-none mb-3 hover:bg-amber-100/70 transition-colors shadow-sm">
                                                                <input type="checkbox" name="policy_agreed" x-model="agreed" required class="mt-1 rounded text-primary focus:ring-primary w-5 h-5 accent-emerald-600 flex-shrink-0 cursor-pointer">
                                                                <span class="text-xs md:text-sm text-slate-800 leading-relaxed">
                                                                    I understand and agree: <strong class="font-black text-sm md:text-base uppercase tracking-tight text-red-700" style="color: #b91c1c !important;">All sales are final and nonrefundable.</strong> Custom apparel cannot be returned or cancelled once submitted into production.
                                                                </span>
                                                            </label>

                                                            <button type="submit" 
                                                                    :disabled="!agreed"
                                                                    :class="!agreed ? 'opacity-50 cursor-not-allowed bg-slate-400' : 'bg-emerald-600 hover:bg-emerald-700 shadow-md'"
                                                                    class="w-full py-3 px-4 text-white font-black uppercase tracking-wider text-xs rounded-xl transition-all flex items-center justify-center gap-2">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                                                <span>Pay Now with Credit Card</span>
                                                            </button>
                                                        </form>
                                                    @else
                                                        <div class="mt-3 text-[11px] text-emerald-800 font-semibold text-center">
                                                            Payment received on {{ $order->paid_at ? $order->paid_at->format('M d, Y h:i A') : 'file' }}. Thank you!
                                                        </div>
                                                    @endif
                                                </div>
                                            @elseif($store->isCheckPayment())
                                                <div class="mt-5 p-4 rounded-xl bg-blue-50 border border-blue-200 text-xs text-blue-900">
                                                    <span class="font-bold text-blue-900 block mb-1 uppercase tracking-wider text-[11px]">Payment Method: Pay by Check</span>
                                                    Payment requirements have been waived for this school. Your school/program will issue payment by check upon order receipt.
                                                </div>
                                            @else
                                                @php
                                                    $cashOrderSubtotal = (float) ($order->isPaid() && $order->subtotal > 0 ? $order->subtotal : $orderSubtotal);
                                                    $cashOrderTax = $isTaxExempt ? 0.00 : ((float) ($order->isPaid() && $order->tax_amount > 0 ? $order->tax_amount : round($cashOrderSubtotal * $taxRate, 2)));
                                                    $cashOrderTotal = ($order->isPaid() && $order->total_paid > 0) ? (float) $order->total_paid : round($cashOrderSubtotal + $cashOrderTax, 2);
                                                @endphp
                                                <div class="mt-5 p-4 rounded-xl bg-slate-50 border border-slate-200">
                                                    <div class="flex items-center justify-between mb-3">
                                                        <span class="text-xs font-black uppercase tracking-wider text-slate-700">Payment Method</span>
                                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-slate-200 text-slate-800 border border-slate-300">
                                                            Cash Collection
                                                        </span>
                                                    </div>

                                                    <div class="space-y-1.5 text-xs border-t border-slate-200/80 pt-3">
                                                        <div class="flex justify-between text-slate-600">
                                                            <span>Subtotal:</span>
                                                            <span class="font-bold text-slate-900">${{ number_format($cashOrderSubtotal, 2) }}</span>
                                                        </div>
                                                        @if($isTaxExempt)
                                                        <div class="flex justify-between text-slate-600">
                                                            <span class="flex items-center gap-1.5">
                                                                <span>Sales Tax:</span>
                                                                <span class="text-[9px] font-black uppercase tracking-wider text-blue-700 bg-blue-100/70 border border-blue-200 px-1.5 py-0.5 rounded">501(c)(3) Waived</span>
                                                            </span>
                                                            <span class="font-bold text-slate-900">$0.00</span>
                                                        </div>
                                                        @else
                                                        <div class="flex justify-between text-slate-600">
                                                            <span>Sales Tax (7.5%):</span>
                                                            <span class="font-bold text-slate-900">${{ number_format($cashOrderTax, 2) }}</span>
                                                        </div>
                                                        @endif
                                                        <div class="flex justify-between text-sm font-black text-slate-900 border-t border-slate-200 pt-2 mt-2">
                                                            <span>Total Due to Coach:</span>
                                                            <span class="text-emerald-700 font-black text-base">${{ number_format($cashOrderTotal, 2) }}</span>
                                                        </div>
                                                    </div>

                                                    <div class="mt-4 p-3.5 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-900">
                                                        <p class="font-bold text-amber-950 mb-1">
                                                            Total Due to Coach: ${{ number_format($cashOrderTotal, 2) }} {{ $isTaxExempt ? '(Tax-Exempt)' : '(Includes applicable state sales tax)' }}
                                                        </p>
                                                        <p class="text-amber-900 leading-relaxed">
                                                            Please remit this exact amount directly to your coach via cash, check, or team account.
                                                        </p>
                                                    </div>
                                                </div>
                                            @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    <div x-show="search !== '' && !Array.from($el.previousElementSibling.children).some(el => el.style.display !== 'none')" class="text-center p-8 text-slate-500 font-medium text-sm" style="display: none;">
                        No results found matching "<span x-text="search" class="font-bold text-slate-900"></span>"
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
