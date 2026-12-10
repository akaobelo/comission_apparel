<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TeamStore;
use App\Models\ParentOrder;
use App\Models\DesignCatalog;
use App\Models\StoreItem;

class StoreController extends Controller
{
    public function search(Request $request)
    {
        if (!auth()->check() || !auth()->user()->isAdmin()) {
            return redirect('/');
        }

        $query = TeamStore::query()
            ->with('user')
            ->whereIn('status', ['approved', 'submitted_to_admin'])
            ->where('pricing_approved', true)
            ->where('is_archived', false);

        if ($request->filled('q')) {
            $keyword = trim($request->q);
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('sport', 'like', "%{$keyword}%")
                    ->orWhereHas('user', function ($userQuery) use ($keyword) {
                        $userQuery->where('organization', 'like', "%{$keyword}%")
                            ->orWhere('sport', 'like', "%{$keyword}%");
                    });
            });
        }

        $stores = $query->orderBy('sort_order', 'asc')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('store.search', compact('stores'));
    }

    public function show($slug)
    {
        $store = TeamStore::where('slug', $slug)
            ->with(['items' => function($q) {
                $q->orderBy('sort_order', 'asc');
            }, 'items.designCatalog', 'items.components.designCatalog', 'parentOrders' => function($q) {
                $q->whereNull('batch_id')
                  ->where('is_archived', false)
                  ->where('status', '!=', 'Pending Payment');
            }, 'user'])
            ->firstOrFail();

        $sizeChart = DesignCatalog::sizeChart();

        return view('store.show', compact('store', 'sizeChart'));
    }

    public function submitOrder(Request $request, $slug)
    {
        $store = TeamStore::where('slug', $slug)->firstOrFail();

        if ($store->status === 'submitted_to_admin') {
            return back()->with('error', 'This store is no longer accepting orders. The master order has been finalized.');
        }

        if ($store->status !== 'approved') {
            return back()->with('error', 'This store is not yet open for orders.');
        }

        if (!$store->pricing_approved) {
            return back()->with('error', 'Pricing is currently under review by the coach.');
        }

        $request->validate([
            'athlete_first_name'  => 'required|string|max:255',
            'athlete_last_name'   => 'required|string|max:255',
            'parent_email'        => 'required|email|max:255',
            'parent_phone'        => 'required|string|max:50',
            'gender'              => 'nullable|string|max:50',
            'edit_pin'            => 'required|string|digits:4',
            'shipping_address'    => 'nullable|string|max:1000',
            'jersey_name'         => 'nullable|string|max:255',
            'jersey_number'       => 'nullable|string|max:10',
            'backpack_name'       => 'nullable|string|max:255',
            'special_notes'       => 'nullable|string|max:1000',
            'items'               => 'required|array|min:1',
        ]);

        // Build the rich items JSON — supporting per-unit sizing and legacy format
        $itemsJson = [];
        $derivedJerseyName = null;
        $derivedJerseyNumber = null;
        $derivedBackpackName = null;

        foreach ($request->items as $itemId => $details) {
            if (!isset($details['selected']) || $details['selected'] != '1') {
                continue;
            }

            $storeItem = $store->items()->with(['designCatalog', 'components.designCatalog'])->find($itemId);
            if (!$storeItem) continue;

            $itemJerseyName = trim((string) ($details['jersey_name'] ?? ''));
            $itemJerseyNumber = trim((string) ($details['jersey_number'] ?? ''));
            $itemBackpackName = trim((string) ($details['backpack_name'] ?? ''));

            if ($itemJerseyName !== '' && $derivedJerseyName === null) {
                $derivedJerseyName = $itemJerseyName;
            }
            if ($itemJerseyNumber !== '' && $derivedJerseyNumber === null) {
                $derivedJerseyNumber = $itemJerseyNumber;
            }
            if ($itemBackpackName !== '' && $derivedBackpackName === null) {
                $derivedBackpackName = $itemBackpackName;
            }

            $qty = max(1, intval($details['qty'] ?? 1));
            $types = $storeItem->types ?? [$storeItem->type];

            $isSizedItem = false;
            if ($storeItem->isPackage() && $storeItem->components()->count() > 0) {
                $isSizedItem = true;
            } else {
                $sizedTypes = DesignCatalog::sizedTypes();
                if (array_intersect($types, $sizedTypes)) {
                    $isSizedItem = true;
                }
            }

            // Collect per-unit data if submitted
            $units = [];
            if (!empty($details['units']) && is_array($details['units'])) {
                for ($u = 0; $u < $qty; $u++) {
                    if (isset($details['units'][$u])) {
                        $units[] = $details['units'][$u];
                    }
                }
            }

            $lockedGender = $storeItem->detectedGenderRestriction();

            // Fallback for single-size legacy submission or non-sized items
            if (empty($units)) {
                $units[] = [
                    'sizes'      => $details['sizes'] ?? [],
                    'components' => $details['components'] ?? [],
                    'qty'        => $qty,
                    'gender'     => $isSizedItem
                        ? ($details['gender'] ?? $lockedGender)
                        : ($lockedGender ?? 'Unisex'),
                ];
            }

            if ($isSizedItem) {
                foreach ($units as $unit) {
                    if (empty($unit['gender'])) {
                        return back()->with('error', 'Please select a cut pattern (Men\'s / Boy\'s or Women\'s / Girl\'s) for all units of ' . $storeItem->name . '.')->withInput();
                    }
                }
            }

            // Group identical units by their size and gender configuration so they have proper qty
            $groupedUnits = [];
            foreach ($units as $unit) {
                $unitCount = isset($unit['qty']) ? intval($unit['qty']) : 1;
                $unitGender = $isSizedItem
                    ? (!empty($unit['gender']) ? trim($unit['gender']) : ($lockedGender ?? trim($request->gender ?? 'Unisex')))
                    : ($lockedGender ?? 'Unisex');
                $unit['gender'] = $unitGender;

                $unitKey = serialize([
                    'sizes'      => $unit['sizes'] ?? [],
                    'components' => $unit['components'] ?? [],
                    'gender'     => $unitGender,
                ]);

                if (!isset($groupedUnits[$unitKey])) {
                    $groupedUnits[$unitKey] = [
                        'unit' => $unit,
                        'qty'  => 0,
                    ];
                }
                $groupedUnits[$unitKey]['qty'] += $unitCount;
            }

            foreach ($groupedUnits as $group) {
                $unitData = $group['unit'];
                $unitQty  = $group['qty'];

                $unitPrice = (float) ($storeItem->retail_price ?? 0);
                $wholesaleUnitPrice = (float) ($storeItem->wholesale_price ?? 0);
                if ($wholesaleUnitPrice <= 0) {
                    $wholesaleUnitPrice = $unitPrice;
                }
                $entry = [
                    'id'              => $itemId,
                    'name'            => $storeItem->name,
                    'types'           => $types,
                    'qty'             => $unitQty,
                    'gender'          => $lockedGender ?? ($isSizedItem ? ($unitData['gender'] ?? trim($request->gender ?? 'Unisex')) : 'Unisex'),
                    'unit_price'      => $unitPrice,
                    'wholesale_price' => $wholesaleUnitPrice,
                    'line_total'      => round($unitPrice * $unitQty, 2),
                    'sizes'           => [],
                ];

                if ($itemJerseyName !== '') {
                    $entry['jersey_name'] = $itemJerseyName;
                }
                if ($itemJerseyNumber !== '') {
                    $entry['jersey_number'] = $itemJerseyNumber;
                }
                if ($itemBackpackName !== '') {
                    $entry['backpack_name'] = $itemBackpackName;
                }

                if ($storeItem->isPackage() && isset($unitData['components'])) {
                    $componentsData = [];
                    foreach ($storeItem->components as $component) {
                        if (isset($unitData['components'][$component->id]['sizes'])) {
                            $compTypes = $component->types ?? [$component->type];
                            $compSizedTypes = array_intersect($compTypes, DesignCatalog::sizedTypes());

                            $compSizes = [];
                            foreach ($compSizedTypes as $t) {
                                $compSizes[$t] = $unitData['components'][$component->id]['sizes'][$t] ?? null;
                            }

                            $componentsData[] = [
                                'id'    => $component->id,
                                'name'  => $component->name,
                                'sizes' => $compSizes,
                            ];
                        }
                    }
                    $entry['components'] = $componentsData;
                } else {
                    $sizedTypes = DesignCatalog::sizedTypes();
                    foreach ($types as $t) {
                        if (in_array($t, $sizedTypes)) {
                            $entry['sizes'][$t] = $unitData['sizes'][$t] ?? null;
                        }
                    }
                }

                $itemsJson[] = $entry;
            }
        }

        if (empty($itemsJson)) {
            return back()->with('error', 'Please select at least one item before submitting.');
        }

        $subtotal = collect($itemsJson)->sum('line_total');
        $wholesaleCost = round(collect($itemsJson)->sum(function ($item) {
            return (float) ($item['wholesale_price'] ?? 0) * max(1, (int) ($item['qty'] ?? 1));
        }), 2);
        $fullName = trim($request->athlete_first_name . ' ' . $request->athlete_last_name);

        $isTaxExempt = (bool) ($store->isTaxExempt());
        $taxRate = $isTaxExempt ? 0.00 : (float) config('services.stripe.tax_rate', 0.075);
        $taxAmount = round($subtotal * $taxRate, 2);

        if (!$store->isCheckPayment()) {
            $feePercent = (float) config('services.stripe.fee_percent', 0.029);
            $feeFixed = (float) config('services.stripe.fee_fixed', 0.30);
            $preFeeTotal = $subtotal + $taxAmount;
            $grandTotal = round(($preFeeTotal + $feeFixed) / (1 - $feePercent), 2);
            $feeAmount = round($grandTotal - $preFeeTotal, 2);
        } else {
            $feeAmount = 0.00;
            $grandTotal = round($subtotal + $taxAmount, 2);
        }

        $parentOrder = ParentOrder::create([
            'team_store_id'       => $store->id,
            'sales_rep_id'        => $store->sales_rep_id ?? $store->user?->sales_rep_id,
            'athlete_first_name'  => trim($request->athlete_first_name),
            'athlete_last_name'   => trim($request->athlete_last_name),
            'parent_email'        => trim($request->parent_email),
            'parent_phone'        => trim($request->parent_phone),
            'gender'              => $request->filled('gender') ? trim($request->gender) : StoreItem::resolveOrderGenderFromItems($itemsJson),
            'jersey_name'         => $request->filled('jersey_name') ? trim((string) $request->jersey_name) : $derivedJerseyName,
            'jersey_number'       => $request->filled('jersey_number') ? trim((string) $request->jersey_number) : $derivedJerseyNumber,
            'backpack_name'       => $request->filled('backpack_name') ? trim((string) $request->backpack_name) : $derivedBackpackName,
            'shipping_address'    => $request->filled('shipping_address') ? trim($request->shipping_address) : null,
            'special_notes'       => $request->special_notes,
            'edit_pin'            => trim($request->edit_pin),
            'items_json'          => $itemsJson,
            'status'              => $store->isOnlinePayment() ? 'Pending Payment' : 'Submitted',
            'payment_status'      => $store->isOnlinePayment() ? 'pending' : 'not_applicable',
            'submitted_at'        => $store->isOnlinePayment() ? null : now(),
            'subtotal'            => $subtotal,
            'wholesale_cost'      => $wholesaleCost > 0 ? $wholesaleCost : null,
            'tax_amount'          => $taxAmount,
            'fee_amount'          => $feeAmount,
            'shipping_amount'     => 0.00,
            'shipping_method'     => 'coach_batch',
            'total_paid'          => 0.00,
            'total_retail_price'  => $subtotal,
        ]);

        if ($store->isOnlinePayment()) {
            return $this->createStripeCheckoutSession($store, $parentOrder);
        }

        // If parent email or phone exists in roster, mark as ordered
        $store->rosters()->where(function($query) use ($request) {
            $query->where('parent_email', trim($request->parent_email))
                  ->orWhere('parent_phone', preg_replace('/[^0-9]/', '', (string)$request->parent_phone));
        })->update(['has_ordered' => true]);

        $store->user->notify(
            new \App\Notifications\ParentOrderPlaced($fullName, $store->name)
        );

        \App\Services\EmailNotificationService::notifyParentOrderSubmitted($parentOrder);

        if ($store->isInHousePayment()) {
            $dueToCoach = round($subtotal + $taxAmount, 2);
            $formattedTotal = '$' . number_format($dueToCoach, 2);
            $taxNote = $isTaxExempt ? 'Tax-Exempt' : 'includes state sales tax';
            return back()->with('success', "Order successfully submitted for {$fullName}! Total Due to Coach: {$formattedTotal} ({$taxNote}). Please remit this amount directly to your coach.");
        }

        return back()->with('success', 'Order successfully submitted for ' . $fullName . '! Your coach will review all team orders after the store deadline.');
    }

    public function payOrder(Request $request, $slug, $orderId)
    {
        $store = TeamStore::where('slug', $slug)->firstOrFail();
        $order = ParentOrder::where('id', $orderId)->where('team_store_id', $store->id)->firstOrFail();

        if ($order->isPaid()) {
            return back()->with('info', 'This order has already been paid.');
        }

        if ($store->isInHousePayment()) {
            return back()->with('error', 'This store is currently set to Cash Collection. Please pay your coach directly.');
        }

        if ($store->isCheckPayment()) {
            return back()->with('info', 'Payment requirements have been waived for this school (Pay by Check). No online payment is required.');
        }

        $itemsJson = $order->items_json ?? [];
        if (empty($itemsJson)) {
            return back()->with('error', 'No order items found to pay for.');
        }

        $fullName = $order->athlete_name;
        $isTaxExempt = (bool) ($store->isTaxExempt() || $order->user?->is_tax_exempt);
        $taxRate = $isTaxExempt ? 0.00 : (float) config('services.stripe.tax_rate', 0.075);

        // Always refresh item prices from current store pricing for unpaid orders
        $subtotal = 0.0;
        $refreshedItemsJson = [];
        foreach ($itemsJson as $itemEntry) {
            $itemPrices = \App\Models\ParentOrder::getItemPrices($itemEntry, $store);
            $unitPrice = (float) $itemPrices['retail_price'];
            $wholesaleUnitPrice = (float) ($itemPrices['wholesale_price'] > 0 ? $itemPrices['wholesale_price'] : $unitPrice);
            $qty = max(1, intval($itemEntry['qty'] ?? 1));
            $itemEntry['unit_price'] = $unitPrice;
            $itemEntry['wholesale_price'] = $wholesaleUnitPrice;
            $itemEntry['line_total'] = round($unitPrice * $qty, 2);
            $subtotal += $itemEntry['line_total'];
            $refreshedItemsJson[] = $itemEntry;
        }

        $taxAmount = $isTaxExempt ? 0.00 : round($subtotal * $taxRate, 2);

        if ($subtotal > 0) {
            $feePercent = (float) config('services.stripe.fee_percent', 0.029);
            $feeFixed = (float) config('services.stripe.fee_fixed', 0.30);
            $preFeeTotal = $subtotal + $taxAmount;
            $grandTotal = round(($preFeeTotal + $feeFixed) / (1 - $feePercent), 2);
            $feeAmount = round($grandTotal - $preFeeTotal, 2);
            $totalPaid = $grandTotal;
        } else {
            $feeAmount = 0.00;
            $grandTotal = 0.00;
            $totalPaid = 0.00;
        }

        $order->update([
            'items_json' => $refreshedItemsJson,
            'subtotal'   => $subtotal,
            'tax_amount' => $taxAmount,
            'fee_amount' => $feeAmount,
            'total_paid' => $totalPaid,
        ]);

        return $this->createStripeCheckoutSession($store, $order);
    }

    protected function createStripeCheckoutSession(TeamStore $store, ParentOrder $order)
    {
        $fullName = $order->athlete_name;
        $itemsJson = $order->items_json ?? [];
        $taxAmount = (float) ($order->tax_amount ?? 0);
        $feeAmount = (float) ($order->fee_amount ?? 0);

        $stripeSecret = config('services.stripe.secret');

        if ($stripeSecret) {
            try {
                $stripe = new \Stripe\StripeClient($stripeSecret);

                $lineItems = [];
                foreach ($itemsJson as $itemEntry) {
                    $unitPrice = (float) ($itemEntry['unit_price'] ?? 0);
                    $unitCents = max(50, intval(round($unitPrice * 100)));
                    $lineItems[] = [
                        'price_data' => [
                            'currency'     => 'usd',
                            'unit_amount'  => $unitCents,
                            'product_data' => [
                                'name'        => $itemEntry['name'] ?? 'Team Apparel Item',
                                'description' => 'Athlete: ' . $fullName . ' (' . $store->name . ')',
                            ],
                        ],
                        'quantity'   => max(1, intval($itemEntry['qty'] ?? 1)),
                    ];
                }

                if ($taxAmount > 0) {
                    $lineItems[] = [
                        'price_data' => [
                            'currency'     => 'usd',
                            'unit_amount'  => intval(round($taxAmount * 100)),
                            'product_data' => [
                                'name'        => 'Sales Tax (7.5%)',
                                'description' => 'Mandatory sales tax per transaction',
                            ],
                        ],
                        'quantity'   => 1,
                    ];
                }

                if ($feeAmount > 0) {
                    $lineItems[] = [
                        'price_data' => [
                            'currency'     => 'usd',
                            'unit_amount'  => intval(round($feeAmount * 100)),
                            'product_data' => [
                                'name'        => 'Card Processing Fee',
                                'description' => 'Credit card processing fee',
                            ],
                        ],
                        'quantity'   => 1,
                    ];
                }

                $parentEmail = trim((string) $order->parent_email);

                $sessionParams = [
                    'payment_method_types' => ['card'],
                    'line_items'           => $lineItems,
                    'mode'                 => 'payment',
                    'client_reference_id'  => (string) $order->id,
                    'metadata'             => [
                        'order_id'     => $order->id,
                        'store_id'     => $store->id,
                        'athlete_name' => $fullName,
                        'parent_email' => $parentEmail,
                    ],
                    'payment_intent_data'  => [
                        'metadata' => [
                            'order_id'     => $order->id,
                            'store_id'     => $store->id,
                            'athlete_name' => $fullName,
                            'parent_email' => $parentEmail,
                        ],
                    ],
                    'success_url'          => route('store.checkout.success', ['slug' => $store->slug, 'order' => $order->id]) . '?session_id={CHECKOUT_SESSION_ID}',
                    'cancel_url'           => route('store.checkout.cancel', ['slug' => $store->slug, 'order' => $order->id]),
                ];

                // Note: We deliberately do NOT prefill 'customer_email' here.
                // When customer_email is set to the athlete/parent's email, Stripe Link automatically triggers
                // SMS verification to the parent's phone, which locks out third-party payers (like grandparents
                // in another state, coaches, or sponsors) who don't have access to that phone.
                // Omitting it lets the payer enter their own email for authentication and receipt delivery.

                $session = $stripe->checkout->sessions->create($sessionParams);

                $order->update(['stripe_session_id' => $session->id]);

                return redirect($session->url);
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Stripe Checkout creation failed: ' . $e->getMessage());
                return back()->with('error', 'Payment gateway error: ' . $e->getMessage());
            }
        } else {
            // Local dev simulation when Stripe secret key is not populated
            $simulatedTotalPaid = (float) $order->getRawOriginal('total_paid') > 0
                ? (float) $order->getRawOriginal('total_paid')
                : round((float) $order->subtotal + (float) $order->tax_amount + (float) $order->fee_amount, 2);

            $order->update([
                'payment_status' => 'paid',
                'status'         => 'Submitted',
                'total_paid'     => $simulatedTotalPaid,
                'submitted_at'   => $order->submitted_at ?? now(),
                'paid_at'        => now(),
            ]);

            $parentEmail = trim($order->parent_email);
            $parentPhone = preg_replace('/[^0-9]/', '', (string)$order->parent_phone);
            $store->rosters()->where(function($query) use ($parentEmail, $parentPhone) {
                if ($parentEmail) $query->where('parent_email', $parentEmail);
                if ($parentPhone) $query->orWhere('parent_phone', $parentPhone);
            })->update(['has_ordered' => true]);

            $fullName = $order->athlete_name;
            $store->user->notify(new \App\Notifications\ParentOrderPlaced($fullName, $store->name));
            \App\Services\EmailNotificationService::notifyParentOrderSubmitted($order);

            return redirect()->route('store.checkout.success', ['slug' => $store->slug, 'order' => $order->id])
                ->with('success', 'Order payment confirmed (Stripe Test Simulation)!');
        }
    }

    public function checkoutSuccess(Request $request, $slug, $orderId)
    {
        $store = TeamStore::where('slug', $slug)->firstOrFail();
        $order = ParentOrder::where('id', $orderId)->where('team_store_id', $store->id)->firstOrFail();

        $sessionId = $request->query('session_id');
        $stripeSecret = config('services.stripe.secret');

        if ($sessionId && $stripeSecret && (!$order->isPaid() || ((float) $order->getRawOriginal('total_paid') <= 0 && (float) $order->deposit_credit_applied <= 0))) {
            try {
                $stripe = new \Stripe\StripeClient($stripeSecret);
                $session = $stripe->checkout->sessions->retrieve($sessionId);

                if ($session->payment_status === 'paid') {
                    $wasAlreadyPaid = $order->isPaid();
                    $sessionAmountPaid = isset($session->amount_total) && $session->amount_total > 0
                        ? round($session->amount_total / 100, 2)
                        : round((float) $order->subtotal + (float) $order->tax_amount + (float) $order->fee_amount, 2);

                    if ($wasAlreadyPaid) {
                        if ($sessionAmountPaid > 0 && (float) $order->getRawOriginal('total_paid') <= 0) {
                            $order->update(['total_paid' => $sessionAmountPaid]);
                        }
                    } else {
                        $updateFields = [
                            'payment_status'          => 'paid',
                            'status'                  => 'Submitted',
                            'stripe_payment_intent_id'=> $session->payment_intent,
                            'total_paid'              => $sessionAmountPaid,
                            'submitted_at'            => $order->submitted_at ?? now(),
                            'paid_at'                 => now(),
                        ];

                        $checkoutEmail = $session->customer_details->email ?? null;
                        if (empty($order->parent_email) && !empty($checkoutEmail)) {
                            $updateFields['parent_email'] = $checkoutEmail;
                        }

                        $order->update($updateFields);

                        $parentEmail = trim($order->parent_email);
                        $parentPhone = preg_replace('/[^0-9]/', '', (string)$order->parent_phone);
                        $store->rosters()->where(function($query) use ($parentEmail, $parentPhone) {
                            if ($parentEmail) $query->where('parent_email', $parentEmail);
                            if ($parentPhone) $query->orWhere('parent_phone', $parentPhone);
                        })->update(['has_ordered' => true]);

                        $fullName = $order->athlete_name;
                        $store->user->notify(new \App\Notifications\ParentOrderPlaced($fullName, $store->name));
                        \App\Services\EmailNotificationService::notifyParentOrderSubmitted($order);
                    }
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Error verifying Stripe session on return: ' . $e->getMessage());
            }
        }

        return view('store.receipt', compact('store', 'order'));
    }

    public function checkoutCancel(Request $request, $slug, $orderId)
    {
        $store = TeamStore::where('slug', $slug)->firstOrFail();
        $order = ParentOrder::where('id', $orderId)->where('team_store_id', $store->id)->first();

        if ($order && !$order->isPaid() && $order->status === 'Pending Payment' && empty($order->batch_id)) {
            $order->delete();
        }

        return redirect()->route('store.show', $store->slug)
            ->with('error', 'Online payment was not completed. Your order has not been placed. You can return and complete checkout whenever you are ready.');
    }

    public function orderReceipt($slug, $orderId)
    {
        $store = TeamStore::where('slug', $slug)->firstOrFail();
        $order = ParentOrder::where('id', $orderId)->where('team_store_id', $store->id)->firstOrFail();

        return view('store.receipt', compact('store', 'order'));
    }

    public function checkDuplicateEmail(Request $request, $slug)
    {
        $store = TeamStore::where('slug', $slug)->firstOrFail();
        $email = strtolower(trim((string) $request->input('email', '')));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['exists' => false, 'orders' => []]);
        }

        $matchingOrders = $store->parentOrders()
            ->whereNull('batch_id')
            ->where('is_archived', false)
            ->where('status', '!=', 'Pending Payment')
            ->whereRaw('LOWER(TRIM(parent_email)) = ?', [$email])
            ->orderByDesc('created_at')
            ->get()
            ->map(function (ParentOrder $order) {
                $itemsCount = collect(is_array($order->items_json) ? $order->items_json : [])
                    ->sum(fn($i) => max(1, (int) ($i['qty'] ?? 1)));

                return [
                    'id'           => $order->id,
                    'athlete_name' => $order->athlete_name,
                    'items_count'  => $itemsCount,
                    'is_paid'      => $order->isPaid(),
                    'has_pin'      => !empty($order->edit_pin),
                    'created_at'   => $order->created_at ? $order->created_at->format('M d, Y') : '',
                ];
            })
            ->values();

        return response()->json([
            'exists' => $matchingOrders->isNotEmpty(),
            'orders' => $matchingOrders,
        ]);
    }

    public function verifyOrderPin(Request $request, $slug, $orderId)
    {
        $store = TeamStore::where('slug', $slug)->firstOrFail();
        $order = ParentOrder::where('id', $orderId)->where('team_store_id', $store->id)->firstOrFail();

        if ($store->status === 'submitted_to_admin' || $store->isClosed()) {
            return response()->json([
                'success' => false,
                'message' => 'This team store is now closed for production. Order sizing is locked and can no longer be edited.',
            ], 422);
        }

        $pin = trim((string) $request->input('pin', ''));
        if (empty($order->edit_pin) || (string) $order->edit_pin !== $pin) {
            return response()->json([
                'success' => false,
                'message' => 'The 4-digit PIN entered does not match our records. If you forgot your PIN, please contact your coach.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'PIN verified successfully.',
        ]);
    }

    public function updateOrderSizes(Request $request, $slug, $orderId)
    {
        $store = TeamStore::where('slug', $slug)->firstOrFail();
        $order = ParentOrder::where('id', $orderId)->where('team_store_id', $store->id)->firstOrFail();

        if ($store->status === 'submitted_to_admin' || $store->isClosed()) {
            return response()->json([
                'success' => false,
                'message' => 'This team store is now closed for production. Order sizing is locked.',
            ], 422);
        }

        $pin = trim((string) $request->input('pin', ''));
        if (empty($order->edit_pin) || (string) $order->edit_pin !== $pin) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid PIN. Please enter your correct 4-digit PIN to save size changes.',
            ], 403);
        }

        $submittedItems = $request->input('items', []);
        $itemsJson = is_array($order->items_json) ? $order->items_json : [];

        foreach ($itemsJson as $idx => &$item) {
            if (isset($submittedItems[$idx])) {
                $subItem = $submittedItems[$idx];

                // Update gender if submitted (respecting gender-locked items and non-sized items like backpacks)
                $itemTypes = is_array($item['types'] ?? null)
                    ? $item['types']
                    : (!empty($item['type']) ? [(string) $item['type']] : []);
                $itemHasComponents = !empty($item['components']) && is_array($item['components']);
                $isPurelyNonSized = StoreItem::isPurelyNonSizedTypes($itemTypes, $itemHasComponents);
                $lockedGender = StoreItem::detectGenderRestrictionFromName($item['name'] ?? null);

                if ($isPurelyNonSized && !$lockedGender) {
                    $item['gender'] = 'Unisex';
                } elseif (!empty($subItem['gender'])) {
                    $item['gender'] = $lockedGender ?? trim($subItem['gender']);
                }

                // Update standalone item sizes
                if (isset($subItem['sizes']) && is_array($subItem['sizes'])) {
                    if (!isset($item['sizes']) || !is_array($item['sizes'])) {
                        $item['sizes'] = [];
                    }
                    foreach ($subItem['sizes'] as $type => $newSize) {
                        if (!empty($newSize)) {
                            $item['sizes'][$type] = trim($newSize);
                        }
                    }
                }

                // Update package component sizes
                if (isset($subItem['components']) && is_array($subItem['components']) && isset($item['components']) && is_array($item['components'])) {
                    foreach ($item['components'] as $cIdx => &$comp) {
                        if (isset($subItem['components'][$cIdx]['sizes']) && is_array($subItem['components'][$cIdx]['sizes'])) {
                            if (!isset($comp['sizes']) || !is_array($comp['sizes'])) {
                                $comp['sizes'] = [];
                            }
                            foreach ($subItem['components'][$cIdx]['sizes'] as $type => $newSize) {
                                if (!empty($newSize)) {
                                    $comp['sizes'][$type] = trim($newSize);
                                }
                            }
                        }
                    }
                    unset($comp);
                }
            }
        }
        unset($item);

        $order->items_json = $itemsJson;
        $order->gender = StoreItem::resolveOrderGenderFromItems($itemsJson, $order->gender);
        $order->is_edited = true;
        $order->edited_by = 'parent (via PIN)';

        if ($request->has('jersey_name')) {
            $order->jersey_name = trim((string) $request->jersey_name) ?: null;
        }
        if ($request->has('jersey_number')) {
            $order->jersey_number = trim((string) $request->jersey_number) ?: null;
        }
        if ($request->has('backpack_name')) {
            $order->backpack_name = trim((string) $request->backpack_name) ?: null;
        }
        if ($request->has('special_notes')) {
            $order->special_notes = trim((string) $request->special_notes) ?: null;
        }

        $order->save();

        return response()->json([
            'success' => true,
            'message' => 'Your order sizing has been updated successfully!',
            'items'   => $order->items_json,
            'order'   => [
                'jersey_name'   => $order->jersey_name,
                'jersey_number' => $order->jersey_number,
                'backpack_name' => $order->backpack_name,
                'special_notes' => $order->special_notes,
            ]
        ]);
    }
}
