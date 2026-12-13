<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TeamStore;
use App\Models\StoreItem;
use App\Models\ParentOrder;
use App\Models\DesignCatalog;
use App\Services\TwilioService;
use Illuminate\Support\Str;

class CoachController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();

        // Load all stores for this coach
        $stores = $user->teamStores()->orderBy('created_at', 'desc')->get();

        // Determine the active store (via query param, session, or default to latest)
        $activeStoreId = $request->query('store_id') 
            ?? session('active_coach_store_id') 
            ?? $stores->first()?->id;

        $store = $stores->firstWhere('id', $activeStoreId) ?? $stores->first();

        if ($store) {
            session(['active_coach_store_id' => $store->id]);
            $store->load(['items' => function($q) {
                $q->orderBy('sort_order', 'asc');
            }, 'items.designCatalog', 'rosters']);
            // Get unbatched orders for the active store roster
            $store->setRelation('parentOrders', $store->parentOrders()->whereNull('batch_id')->where('status', '!=', 'Pending Payment')->get());
        }

        // Designs assigned to this coach (for item builder)
        $assignedDesigns = $user->designCatalog()->latest()->get();

        // Draft Direct Orders scoped to active store
        $directOrdersQuery = $user->parentOrders()
            ->where(function($q) {
                $q->where('order_type', 'direct')
                  ->orWhereNull('order_type');
            })
            ->where('status', 'Draft')
            ->where('is_archived', false);

        if ($store) {
            $directOrdersQuery->where(function($q) use ($store, $stores) {
                $q->where('team_store_id', $store->id);
                if ($stores->count() <= 1) {
                    $q->orWhereNull('team_store_id');
                }
            });
        }
        $directOrders = $directOrdersQuery->latest()->get();

        // Batched orders scoped to the active store (Direct Orders AND Store Orders)
        $batchedOrdersQuery = ParentOrder::whereNotNull('batch_id')
            ->where('is_archived', false);

        $archivedBatchedOrdersQuery = ParentOrder::whereNotNull('batch_id')
            ->where('is_archived', true);

        if ($store) {
            $batchedOrdersQuery->where(function($q) use ($store, $user, $stores) {
                $q->where('team_store_id', $store->id);
                if ($stores->count() <= 1) {
                    $q->orWhere(function($q2) use ($user) {
                        $q2->where('user_id', $user->id)->whereNull('team_store_id');
                    });
                }
            });

            $archivedBatchedOrdersQuery->where(function($q) use ($store, $user, $stores) {
                $q->where('team_store_id', $store->id);
                if ($stores->count() <= 1) {
                    $q->orWhere(function($q2) use ($user) {
                        $q2->where('user_id', $user->id)->whereNull('team_store_id');
                    });
                }
            });
        } else {
            $batchedOrdersQuery->where('user_id', $user->id);
            $archivedBatchedOrdersQuery->where('user_id', $user->id);
        }

        $batchedOrders = $batchedOrdersQuery->with(['teamStore', 'user'])->latest()->get();
        $archivedBatchedOrders = $archivedBatchedOrdersQuery->with(['teamStore', 'user'])->latest()->get();

        // Group batched orders by batch
        $directOrderBatches = $batchedOrders->groupBy('batch_id')->sortByDesc(function ($orders) {
            $latestTime = $orders->max(function ($o) {
                return $o->submitted_at ?? $o->paid_at ?? $o->created_at;
            });
            return [$latestTime, $orders->max('id')];
        });
        $archivedOrderBatches = $archivedBatchedOrders->groupBy('batch_id')->sortByDesc(function ($orders) {
            $latestTime = $orders->max(function ($o) {
                return $o->submitted_at ?? $o->paid_at ?? $o->created_at;
            });
            return [$latestTime, $orders->max('id')];
        });

        // Organize assigned designs by category for package selection
        $packageDesigns = [
            'package_a' => $assignedDesigns->where('category', 'package_a'),
            'package_b' => $assignedDesigns->where('category', 'package_b'),
            'package_c' => $assignedDesigns->where('category', 'package_c'),
            'individual' => $assignedDesigns->where('category', 'individual'),
        ];

        $salesSummary = [
            'orders_count' => 0,
            'total_sales' => 0,
            'total_wholesale' => 0,
            'net_proceeds' => 0,
            'coach_profit_owed' => 0,
            'total_items_sold' => 0,
            'average_order_value' => 0,
            'order_rows' => [],
        ];

        if ($store) {
            $batchFinancials = \App\Models\ParentOrder::calculateBatchFinancials($store->parentOrders, $store);
            $orderRows = [];

            foreach ($store->parentOrders as $order) {
                $orderTotal = 0;
                $orderItemsCount = 0;
                $items = is_array($order->items_json) ? $order->items_json : [];

                foreach ($items as $orderedItem) {
                    $qty = max(1, (int) ($orderedItem['qty'] ?? 1));
                    $orderItemsCount += $qty;
                }

                if ($order->isPaid() || (float) ($order->subtotal ?? 0) > 0) {
                    $orderTotal = (float) ($order->subtotal ?? 0);
                    if ($orderTotal <= 0) {
                        $orderTotal = (float) ($order->total_retail_price ?? 0);
                    }
                } else {
                    foreach ($items as $orderedItem) {
                        $qty = max(1, (int) ($orderedItem['qty'] ?? 1));
                        $prices = \App\Models\ParentOrder::getItemPrices($orderedItem, $store);
                        $orderTotal += ((float) $prices['retail_price'] * $qty);
                    }
                }

                $orderRows[] = [
                    'athlete_name' => $order->athlete_name,
                    'items_count' => $orderItemsCount,
                    'order_total' => $orderTotal,
                    'submitted_at' => $order->created_at,
                ];
            }

            $salesSummary = [
                'orders_count' => $batchFinancials['orders_count'] ?? count($orderRows),
                'total_sales' => $batchFinancials['total_sales'] ?? 0,
                'total_wholesale' => $batchFinancials['total_wholesale'] ?? 0,
                'net_proceeds' => $batchFinancials['net_proceeds'] ?? 0,
                'coach_profit_owed' => $batchFinancials['coach_profit_owed'] ?? $batchFinancials['net_proceeds'] ?? 0,
                'total_items_sold' => $batchFinancials['total_items_sold'] ?? 0,
                'average_order_value' => $batchFinancials['average_order_value'] ?? 0,
                'order_rows' => $orderRows,
            ];
        }

        return view('coach.dashboard', compact('user', 'stores', 'store', 'assignedDesigns', 'packageDesigns', 'salesSummary', 'directOrders', 'directOrderBatches', 'archivedOrderBatches'));
    }


    public function createStore(Request $request)
    {
        $request->validate([
            'name'         => 'required|string|max:255',
            'phone'        => 'nullable|string|max:30',
            'sport'        => 'nullable|string|max:100',
            'description'  => 'nullable|string|max:1000',
            'package_type' => 'nullable|in:package_a,package_b,package_c,individual',
            'payment_mode' => 'nullable|in:in_house,online',
        ]);

        $user = $request->user();
        if ($request->filled('phone')) {
            $user->update(['phone' => trim($request->phone)]);
        }
        $sport = $request->filled('sport') ? trim($request->sport) : ($user->sport ?: null);

        $store = TeamStore::create([
            'user_id'      => $user->id,
            'sales_rep_id' => $user->sales_rep_id,
            'name'         => $request->name,
            'sport'        => $sport,
            'description'  => $request->description,
            'slug'         => Str::slug($request->name) . '-' . strtolower(Str::random(6)),
            'logo_path'    => $user->logo_path,
            'package_type' => $request->package_type ?? 'individual',
            'payment_mode' => $user->payment_mode ?: 'in_house', // Inherit coach's Super Admin assigned payment mode
            'status'       => 'pending',
        ]);

        session(['active_coach_store_id' => $store->id]);

        \Illuminate\Support\Facades\Notification::send(
            \App\Models\User::where('role', 'admin')->get(),
            new \App\Notifications\StoreCreated($store)
        );

        \App\Services\EmailNotificationService::notifyStoreRequested($store);

        return redirect()->route('coach.dashboard', ['store_id' => $store->id, 'tab' => 'overview'])
            ->with('success', 'Store "' . $store->name . '" created! Awaiting admin approval. You can start setting it up.');
    }

    public function addStoreItem(Request $request, TeamStore $store)
    {
        if ($store->user_id !== $request->user()->id) abort(403);

        $request->validate([
            'design_catalog_id' => ['required', 'exists:design_catalog,id'],
        ]);

        $design = DesignCatalog::findOrFail($request->design_catalog_id);

        // Check if design is assigned to this coach
        if (!$request->user()->designCatalog()->where('design_catalog.id', $design->id)->exists()) {
            return redirect()->route('coach.dashboard')
                ->with('error', 'You do not have permission to add this design. Please contact The Commission Apparel to request permission.');
        }

        // Check it isn't already in the store
        if ($store->items()->where('design_catalog_id', $design->id)->exists()) {
            return redirect()->route('coach.dashboard')
                ->with('error', 'That design is already added to your store.');
        }

        $maxSort = $store->items()->max('sort_order') ?? 0;

        $retailPrice = $request->filled('retail_price') ? max($request->retail_price, $design->wholesale_price) : $design->wholesale_price;

        $store->items()->create([
            'design_catalog_id' => $design->id,
            'name'              => $design->name,
            'type'              => null, // Deprecated
            'types'             => $design->types,
            'image_url'         => null, // Deprecated
            'image_paths'       => $design->image_paths,
            'wholesale_price'   => $design->wholesale_price,
            'retail_price'      => $retailPrice,
            'sort_order'        => $maxSort + 1,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => "{$design->name} added to your store."]);
        }

        return redirect()->route('coach.dashboard')
            ->with('success', "\"{$design->name}\" added to your store.");
    }

    public function removeStoreItem(Request $request, StoreItem $item)
    {
        $store = $item->teamStore;
        if ($store->user_id !== $request->user()->id) abort(403);

        $item->delete();
        
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Item removed from store.']);
        }
        
        return redirect()->route('coach.dashboard')
            ->with('success', 'Item removed from store.');
    }

    public function updateItemMarkup(Request $request, StoreItem $item)
    {
        $store = $item->teamStore;
        if ($store->user_id !== $request->user()->id) abort(403);

        $request->validate([
            'retail_price' => 'required|numeric|min:' . $item->wholesale_price,
            'sort_order'   => 'nullable|integer',
        ]);

        $item->update([
            'retail_price' => $request->retail_price,
            'sort_order'   => $request->sort_order ?? $item->sort_order,
        ]);

        return redirect()->route('coach.dashboard')
            ->with('success', 'Store price updated successfully.');
    }

    public function updateBulkItemMarkup(Request $request, TeamStore $store)
    {
        if ($store->user_id !== $request->user()->id) abort(403);

        $request->validate([
            'items' => 'required|array',
            'items.*.retail_price' => 'required|numeric',
            'items.*.sort_order' => 'nullable|integer',
        ]);

        foreach ($request->items as $itemId => $data) {
            $item = $store->items()->find($itemId);
            if ($item) {
                if ($data['retail_price'] >= $item->wholesale_price) {
                    $item->update([
                        'retail_price' => $data['retail_price'],
                        'sort_order'   => $data['sort_order'] ?? $item->sort_order,
                    ]);
                }
            }
        }

        return redirect()->route('coach.dashboard')
            ->with('success', 'All store prices updated successfully.');
    }

    public function updateDeadline(Request $request, TeamStore $store)
    {
        if ($store->user_id !== $request->user()->id) abort(403);

        $request->validate([
            'deadline' => 'required|date|after_or_equal:today',
            'deadline_time' => 'nullable|string',
        ]);

        $deadlineTime = $request->input('deadline_time', '23:59');
        $hour = ($deadlineTime === '23:59' || $deadlineTime === '23:59:59') ? 23 : 0;
        $min = ($deadlineTime === '23:59' || $deadlineTime === '23:59:59') ? 59 : 0;
        $sec = ($deadlineTime === '23:59' || $deadlineTime === '23:59:59') ? 59 : 0;

        $deadline = \Carbon\Carbon::parse($request->deadline, 'America/New_York')->setTime($hour, $min, $sec);
        if ($deadline->isPast()) {
            return back()->withErrors(['deadline' => 'The deadline must be a time in the future.'])->withInput();
        }

        $updateData = ['order_deadline' => $deadline];

        if ($store->status === 'submitted_to_admin') {
            $hasActiveStoreBatch = ParentOrder::where('team_store_id', $store->id)
                ->whereNotNull('batch_id')
                ->where('is_archived', false)
                ->where(function ($q) {
                    $q->whereNull('order_type')
                      ->orWhere('order_type', '!=', 'direct');
                })
                ->whereNotIn('status', ['Pending', 'Pending Payment', 'Draft'])
                ->exists();

            if (!$hasActiveStoreBatch) {
                $updateData['status'] = 'approved';
            }
        }

        $store->update($updateData);
        return redirect()->route('coach.dashboard')
            ->with('success', isset($updateData['status']) ? 'Order deadline updated and store reopened for new orders.' : 'Order deadline updated.');
    }

    public function submitMasterOrder(Request $request, TeamStore $store)
    {
        if ($store->user_id !== $request->user()->id) abort(403);

        $rules = [
            'shipping_address' => 'required|string|max:1000',
        ];
        if (!$store->isCheckPayment()) {
            $rules['acknowledge_unpaid'] = 'accepted';
        }

        $request->validate($rules, [
            'acknowledge_unpaid.accepted' => $store->isInHousePayment()
                ? 'You must confirm your order review and payment acknowledgment before proceeding to checkout.'
                : 'You must acknowledge that orders with "Pending Payment" will not be processed before submitting.',
        ]);

        // 1. Pay by Check (Super Admin waived payment requirements)
        if ($store->isCheckPayment()) {
            $unbatchedOrders = $store->parentOrders()
                ->whereNull('batch_id')
                ->where('is_archived', false)
                ->where(function ($q) {
                    $q->whereNull('order_type')
                      ->orWhere('order_type', '!=', 'direct');
                })
                ->whereNotIn('status', ['Pending Payment', 'Draft']);

            if ($unbatchedOrders->count() === 0) {
                return redirect()->route('coach.dashboard')
                    ->with('error', 'No orders are available to submit for this store.');
            }

            $batchId = (string) Str::uuid();
            $now = now();

            $unbatchedOrders->update([
                'status'         => 'Submitted to Admin',
                'batch_id'       => $batchId,
                'payment_status' => 'not_applicable',
                'submitted_at'   => $now,
            ]);

            $availableDeposit = $store->getAvailableDepositFor('store');
            if ($availableDeposit > 0) {
                $firstBatchedOrder = $store->parentOrders()->where('batch_id', $batchId)->first();
                if ($firstBatchedOrder) {
                    $firstBatchedOrder->update(['deposit_credit_applied' => $availableDeposit]);
                }
                $request->user()->markDepositApplied($batchId, $store);
            }

            $store->update([
                'status'           => 'submitted_to_admin',
                'shipping_address' => $request->shipping_address,
            ]);

            \Illuminate\Support\Facades\Notification::send(
                \App\Models\User::where('role', 'admin')->get(),
                new \App\Notifications\MasterOrderSubmitted($store)
            );

            \App\Services\EmailNotificationService::notifyMasterOrderSubmitted($store, $batchId);

            return redirect()->route('coach.dashboard')
                ->with('success', 'Master order submitted to The Commission Apparel for production (Pay by Check)!');
        }

        // 2. Online Credit Card Payment (Parents pay via Stripe at individual checkout)
        if ($store->isOnlinePayment()) {
            // Reconcile any Stripe-paid orders whose webhook/redirect was missed before finalizing
            try {
                app(\App\Services\StripePaymentSyncService::class)->syncStorePendingOrders($store);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Pre-submit Stripe sync failed for store #{$store->id}: " . $e->getMessage());
            }

            $unbatchedOrders = $store->parentOrders()
                ->whereNull('batch_id')
                ->where('is_archived', false)
                ->where(function ($q) {
                    $q->whereNull('order_type')
                      ->orWhere('order_type', '!=', 'direct');
                })
                ->whereNotIn('status', ['Pending Payment', 'Draft'])
                ->where('payment_status', 'paid');

            if ($unbatchedOrders->count() === 0) {
                return redirect()->route('coach.dashboard')
                    ->with('error', 'No confirmed paid orders are ready to submit. Please ensure all online orders are paid before finalizing.');
            }

            $batchId = (string) Str::uuid();
            $now = now();

            $unbatchedOrders->update([
                'status'       => 'Submitted to Admin',
                'batch_id'     => $batchId,
                'submitted_at' => $now,
            ]);

            // Do NOT consume the coach's upfront deposit on parent-paid Online (Stripe) stores:
            // parents already paid full price individually, so the deposit stays available for the coach's Direct Order.

            $store->update([
                'status'           => 'submitted_to_admin',
                'shipping_address' => $request->shipping_address,
            ]);

            \Illuminate\Support\Facades\Notification::send(
                \App\Models\User::where('role', 'admin')->get(),
                new \App\Notifications\MasterOrderSubmitted($store)
            );

            \App\Services\EmailNotificationService::notifyMasterOrderSubmitted($store, $batchId);

            return redirect()->route('coach.dashboard')
                ->with('success', 'Master order submitted to The Commission Apparel for production!');
        }

        // 3. Cash Collection ('in_house') — Coach collected funds from parents; coach must pay manufacturing total via Stripe before order is finalized
        $store->update([
            'shipping_address' => $request->shipping_address,
        ]);

        $orders = $store->parentOrders()
            ->whereNull('batch_id')
            ->where('is_archived', false)
            ->where(function ($q) {
                $q->whereNull('order_type')
                  ->orWhere('order_type', '!=', 'direct');
            })
            ->whereNotIn('status', ['Pending Payment', 'Draft'])
            ->get();

        if ($orders->isEmpty()) {
            return redirect()->route('coach.dashboard')
                ->with('error', 'No orders are available to submit for this store.');
        }

        return $this->initiateMasterOrderStripeCheckout($store, $orders);
    }

    public function payMasterOrderBatch(Request $request, TeamStore $store, $batchId)
    {
        if ($store->user_id !== $request->user()->id) abort(403);

        $orders = $store->parentOrders()
            ->where('batch_id', $batchId)
            ->where('is_archived', false)
            ->get();

        if ($orders->isEmpty()) {
            return redirect()->route('coach.dashboard')
                ->with('error', 'Master order batch not found.');
        }

        if ($orders->every(fn($o) => $o->isPaid())) {
            return redirect()->route('coach.dashboard')
                ->with('info', 'This master order batch has already been paid.');
        }

        return $this->initiateMasterOrderStripeCheckout($store, $orders, (string) $batchId);
    }

    protected function initiateMasterOrderStripeCheckout(TeamStore $store, $orders, ?string $existingBatchId = null)
    {
        $user = $store->user ?: request()->user();
        $store->loadMissing('items');

        $unpaidOrders = $orders->reject(fn($o) => $o->isPaid())->values();
        if ($unpaidOrders->isEmpty()) {
            $batchId = $existingBatchId ?: (string) Str::uuid();
            $now = now();
            foreach ($orders as $ord) {
                $ord->update([
                    'status'       => 'Submitted to Admin',
                    'batch_id'     => $batchId,
                    'submitted_at' => $now,
                ]);
            }
            $store->update(['status' => 'submitted_to_admin']);
            return redirect()->route('coach.dashboard')
                ->with('success', 'Master order submitted to The Commission Apparel for production!');
        }

        $wholesaleSubtotal = 0.0;
        $orderWholesaleMap = [];
        $lineItems = [];

        foreach ($unpaidOrders as $order) {
            $orderMfg = 0.0;
            $itemsJson = is_array($order->items_json) ? $order->items_json : [];
            foreach ($itemsJson as $itemEntry) {
                $qty = max(1, intval($itemEntry['qty'] ?? 1));
                $prices = \App\Models\ParentOrder::getItemPrices($itemEntry, $store);
                $mfgUnitPrice = (float) ($prices['wholesale_price'] ?? 0);
                if ($mfgUnitPrice <= 0) {
                    $mfgUnitPrice = (float) ($prices['retail_price'] ?? 0);
                }
                $orderMfg += ($mfgUnitPrice * $qty);

                $unitCents = max(50, intval(round($mfgUnitPrice * 100)));
                $sizesDesc = '';
                if (!empty($itemEntry['sizes']) && is_array($itemEntry['sizes'])) {
                    $sizesDesc = ' (Sizes: ' . implode(', ', array_map(fn($k, $v) => "{$k}: {$v}", array_keys($itemEntry['sizes']), $itemEntry['sizes'])) . ')';
                }
                $genderDesc = isset($itemEntry['gender']) ? ' [' . $itemEntry['gender'] . ']' : '';

                $lineItems[] = [
                    'price_data' => [
                        'currency'     => 'usd',
                        'unit_amount'  => $unitCents,
                        'product_data' => [
                            'name'        => ($itemEntry['name'] ?? 'Team Apparel Item') . $genderDesc,
                            'description' => 'Athlete: ' . ($order->athlete_name ?: 'Team Order') . $sizesDesc,
                        ],
                    ],
                    'quantity'   => $qty,
                ];
            }
            $orderWholesaleMap[$order->id] = round($orderMfg, 2);
            $wholesaleSubtotal += $orderMfg;
        }

        $wholesaleSubtotal = round($wholesaleSubtotal, 2);
        if ($wholesaleSubtotal <= 0) {
            return redirect()->route('coach.dashboard')
                ->with('error', 'The master order manufacturing total must be greater than $0.00 before checkout.');
        }

        $isTaxExempt = (bool) $store->isTaxExempt();
        $taxRate = $isTaxExempt ? 0.00 : (float) config('services.stripe.tax_rate', 0.075);
        $taxAmount = $isTaxExempt ? 0.00 : round($wholesaleSubtotal * $taxRate, 2);

        $existingBatchDeposit = (float) $unpaidOrders->sum(fn($o) => (float) ($o->deposit_credit_applied ?? 0));
        $availableDeposit = $store->getAvailableDepositFor('store');
        $rawDeposit = $availableDeposit > 0 ? $availableDeposit : $existingBatchDeposit;
        $preDepositTotal = round($wholesaleSubtotal + $taxAmount, 2);
        $depositApplied = round(min($rawDeposit, $preDepositTotal), 2);

        $feePercent = (float) config('services.stripe.fee_percent', 0.029);
        $feeFixed = (float) config('services.stripe.fee_fixed', 0.30);
        $preFeeTotal = max(0.00, round($preDepositTotal - $depositApplied, 2));

        $batchId = $existingBatchId ?: (string) Str::uuid();

        if ($preFeeTotal <= 0 && $depositApplied > 0) {
            $now = now();
            $runningTax = 0.0;
            $runningDeposit = 0.0;
            $orderCount = count($unpaidOrders);
            $idx = 0;

            foreach ($unpaidOrders as $order) {
                $idx++;
                $orderMfg = $orderWholesaleMap[$order->id] ?? 0.0;
                $ratio = $wholesaleSubtotal > 0 ? ($orderMfg / $wholesaleSubtotal) : (1 / $orderCount);

                if ($idx === $orderCount) {
                    $orderTax = round($taxAmount - $runningTax, 2);
                    $orderDeposit = round($depositApplied - $runningDeposit, 2);
                } else {
                    $orderTax = $isTaxExempt ? 0.00 : round($wholesaleSubtotal > 0 ? ($taxAmount * $ratio) : 0, 2);
                    $orderDeposit = round($depositApplied * $ratio, 2);
                    $runningTax += $orderTax;
                    $runningDeposit += $orderDeposit;
                }

                $order->update([
                    'batch_id'               => $batchId,
                    'status'                 => 'Submitted to Admin',
                    'payment_status'         => 'paid',
                    'sales_rep_id'           => $order->sales_rep_id ?: ($store->sales_rep_id ?? $store->user?->sales_rep_id),
                    'wholesale_cost'         => $orderMfg > 0 ? $orderMfg : $order->wholesale_cost,
                    'tax_amount'             => $orderTax,
                    'fee_amount'             => 0.00,
                    'deposit_credit_applied' => $orderDeposit,
                    'total_paid'             => 0.00,
                    'submitted_at'           => $now,
                    'paid_at'                => $now,
                ]);
            }

            if ($user) {
                $user->markDepositApplied($batchId, $store);
            } else {
                $store->update([
                    'deposit_applied'          => true,
                    'deposit_applied_at'       => $now,
                    'deposit_applied_batch_id' => $batchId,
                ]);
            }

            $store->update(['status' => 'submitted_to_admin']);

            \Illuminate\Support\Facades\Notification::send(
                \App\Models\User::where('role', 'admin')->get(),
                new \App\Notifications\MasterOrderSubmitted($store)
            );
            \App\Services\EmailNotificationService::notifyMasterOrderSubmitted($store, $batchId);

            return redirect()->route('coach.dashboard')
                ->with('success', 'Master order covered by your Deposit Credit ($' . number_format($depositApplied, 2) . ') and submitted for production!')
                ->with('activeCoachTab', 'order_status');
        }

        $grandTotal = round(($preFeeTotal + $feeFixed) / (1 - $feePercent), 2);
        $feeAmount = round($grandTotal - $preFeeTotal, 2);

        $stripeSecret = config('services.stripe.secret');

        if ($stripeSecret) {
            try {
                $stripe = new \Stripe\StripeClient($stripeSecret);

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

                $sessionParams = [
                    'payment_method_types' => ['card'],
                    'line_items'           => $lineItems,
                    'mode'                 => 'payment',
                    'client_reference_id'  => (string) $batchId,
                    'metadata'             => [
                        'type'            => 'master_order',
                        'batch_id'        => $batchId,
                        'store_id'        => $store->id,
                        'user_id'         => $user?->id,
                        'organization'    => $store->name,
                        'subtotal'        => $wholesaleSubtotal,
                        'tax_amount'      => $taxAmount,
                        'deposit_applied' => $depositApplied,
                        'fee_amount'      => $feeAmount,
                        'grand_total'     => $grandTotal,
                    ],
                    'success_url'          => route('coach.store.checkout.success', $store) . '?session_id={CHECKOUT_SESSION_ID}&batch_id=' . $batchId,
                    'cancel_url'           => route('coach.store.checkout.cancel', $store) . '?batch_id=' . $batchId,
                ];

                if ($depositApplied > 0) {
                    try {
                        $coupon = $stripe->coupons->create([
                            'amount_off' => intval(round($depositApplied * 100)),
                            'currency'   => 'usd',
                            'duration'   => 'once',
                            'name'       => 'Deposit / Account Credit ($' . number_format($depositApplied, 2) . ')',
                        ]);
                        $sessionParams['discounts'] = [['coupon' => $coupon->id]];
                    } catch (\Exception $couponEx) {
                        $sessionParams['line_items'] = [[
                            'price_data' => [
                                'currency'     => 'usd',
                                'unit_amount'  => intval(round($grandTotal * 100)),
                                'product_data' => [
                                    'name'        => $store->name . ' — Master Order Balance (Less $' . number_format($depositApplied, 2) . ' Deposit)',
                                    'description' => 'Wholesale: $' . number_format($wholesaleSubtotal, 2) . ' + Tax: $' . number_format($taxAmount, 2) . ' - Deposit Credit: $' . number_format($depositApplied, 2) . ' + Card Fee: $' . number_format($feeAmount, 2),
                                ],
                            ],
                            'quantity' => 1,
                        ]];
                    }
                }

                if (!empty($user?->email) && filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
                    $sessionParams['customer_email'] = $user->email;
                }

                $session = $stripe->checkout->sessions->create($sessionParams);

                $runningTax = 0.0;
                $runningFee = 0.0;
                $runningDeposit = 0.0;
                $runningTotal = 0.0;
                $orderCount = count($unpaidOrders);
                $idx = 0;

                foreach ($unpaidOrders as $order) {
                    $idx++;
                    $orderMfg = $orderWholesaleMap[$order->id] ?? 0.0;
                    $ratio = $wholesaleSubtotal > 0 ? ($orderMfg / $wholesaleSubtotal) : (1 / $orderCount);

                    if ($idx === $orderCount) {
                        $orderTax = round($taxAmount - $runningTax, 2);
                        $orderFee = round($feeAmount - $runningFee, 2);
                        $orderDeposit = round($depositApplied - $runningDeposit, 2);
                        $orderTotalPaid = round($grandTotal - $runningTotal, 2);
                    } else {
                        $orderTax = $isTaxExempt ? 0.00 : round($wholesaleSubtotal > 0 ? ($taxAmount * $ratio) : 0, 2);
                        $orderFee = round($feeAmount * $ratio, 2);
                        $orderDeposit = round($depositApplied * $ratio, 2);
                        $orderTotalPaid = max(0.00, round($orderMfg + $orderTax - $orderDeposit + $orderFee, 2));
                        $runningTax += $orderTax;
                        $runningFee += $orderFee;
                        $runningDeposit += $orderDeposit;
                        $runningTotal += $orderTotalPaid;
                    }

                    $order->update([
                        'stripe_session_id'      => $session->id,
                        'wholesale_cost'         => $orderMfg > 0 ? $orderMfg : $order->wholesale_cost,
                        'tax_amount'             => $orderTax,
                        'fee_amount'             => $orderFee,
                        'deposit_credit_applied' => $orderDeposit,
                        'total_paid'             => $orderTotalPaid,
                    ]);
                }

                return redirect($session->url);
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Master order Stripe Checkout creation failed: ' . $e->getMessage());
                return redirect()->route('coach.dashboard')
                    ->with('error', 'Payment gateway error: ' . $e->getMessage());
            }
        }

        return redirect()->route('coach.dashboard')
            ->with('error', 'Online payment gateway is required to submit a Cash Collection master order. Please contact Commission Apparel support.');
    }

    public function masterOrderCheckoutSuccess(Request $request, TeamStore $store)
    {
        if ($store->user_id !== $request->user()->id) abort(403);

        $batchId = $request->query('batch_id');
        $sessionId = $request->query('session_id');

        $orders = collect();
        if ($sessionId) {
            $orders = $store->parentOrders()->where('stripe_session_id', $sessionId)->get();
        }
        if ($orders->isEmpty() && $batchId) {
            $orders = $store->parentOrders()->where('batch_id', $batchId)->get();
        }

        if ($orders->isEmpty()) {
            return redirect()->route('coach.dashboard')
                ->with('error', 'Master order batch not found.');
        }

        $stripeSecret = config('services.stripe.secret');

        if ($sessionId && $stripeSecret) {
            try {
                $stripe = new \Stripe\StripeClient($stripeSecret);
                $session = $stripe->checkout->sessions->retrieve($sessionId);

                if ($session->payment_status === 'paid') {
                    $resolvedBatchId = $batchId ?: ($session->metadata->batch_id ?? (string) Str::uuid());
                    $firstOrder = $orders->first();
                    $alreadyNotified = ($firstOrder->status === 'Submitted to Admin' && $firstOrder->isPaid());
                    $now = now();

                    $sessionTotalPaid = round(($session->amount_total ?? 0) / 100, 2);
                    $totalWholesale = (float) $orders->sum(fn($o) => $o->getEffectiveWholesaleCost($store));

                    foreach ($orders as $order) {
                        $orderData = [
                            'batch_id'                 => $order->batch_id ?: $resolvedBatchId,
                            'status'                   => 'Submitted to Admin',
                            'payment_status'           => 'paid',
                            'sales_rep_id'             => $order->sales_rep_id ?: ($store->sales_rep_id ?? $store->user?->sales_rep_id),
                            'stripe_payment_intent_id' => $session->payment_intent,
                            'submitted_at'             => $now,
                            'paid_at'                  => $now,
                        ];

                        if ($sessionTotalPaid > 0) {
                            $orderWholesale = $order->getEffectiveWholesaleCost($store);
                            $ratio = $totalWholesale > 0 ? ($orderWholesale / $totalWholesale) : (1 / count($orders));
                            $orderData['total_paid'] = count($orders) === 1 ? $sessionTotalPaid : round($sessionTotalPaid * $ratio, 2);
                        }

                        $order->update($orderData);
                    }

                    $batchDepositSum = (float) $orders->sum(fn($o) => (float) ($o->deposit_credit_applied ?? 0));
                    $metaDeposit = (float) ($session->metadata->deposit_applied ?? 0);
                    if ($batchDepositSum > 0 || $metaDeposit > 0) {
                        if ($store->user) {
                            $store->user->markDepositApplied($resolvedBatchId, $store);
                        } else {
                            $store->update([
                                'deposit_applied'          => true,
                                'deposit_applied_at'       => $now,
                                'deposit_applied_batch_id' => $resolvedBatchId,
                            ]);
                        }
                    }

                    $store->update(['status' => 'submitted_to_admin']);

                    if (!$alreadyNotified) {
                        \Illuminate\Support\Facades\Notification::send(
                            \App\Models\User::where('role', 'admin')->get(),
                            new \App\Notifications\MasterOrderSubmitted($store)
                        );
                        \App\Services\EmailNotificationService::notifyMasterOrderSubmitted($store, $resolvedBatchId);
                    }

                    return redirect()->route('coach.dashboard')
                        ->with('success', 'Payment successful! Your master order has been submitted to The Commission Apparel for production!')
                        ->with('activeCoachTab', 'order_status');
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Error verifying Stripe session for master order return: ' . $e->getMessage());
            }
        }

        return redirect()->route('coach.dashboard')
            ->with('error', 'Payment could not be verified yet. If you completed payment, your order will update automatically in a moment.');
    }

    public function masterOrderCheckoutCancel(Request $request, TeamStore $store)
    {
        return redirect()->route('coach.dashboard')
            ->with('error', 'Online payment was cancelled. Your store orders are still saved — please complete payment whenever you are ready to submit your master order to production.');
    }

    public function exportOrderCSV(TeamStore $store)
    {
        if ($store->user_id !== request()->user()->id) abort(403);

        $store->load(['items', 'parentOrders' => function($q) {
            $q->where('is_archived', false)->where('status', '!=', 'Pending Payment');
        }]);
        $orders = $store->parentOrders;

        $filename = "{$store->slug}-master-order.csv";
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = [
            'Store Name', 'Order ID', 'Submission Date',
            'Athlete First Name', 'Athlete Last Name', 'Email', 'Phone', 'Shipping Address', 'Gender', 
            'Jersey Name', 'Jersey Number', 'Backpack Name',
            'Item Name', 'Item Type(s)', 'Size(s)', 'Quantity'
        ];

        $callback = function() use ($store, $orders, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($orders as $order) {
                if (is_array($order->items_json)) {
                    foreach ($order->items_json as $item) {
                        $typesStr = isset($item['types']) ? implode(', ', $item['types']) : ($item['type'] ?? 'N/A');
                        
                        $sizesArr = [];
                        if (isset($item['components']) && is_array($item['components'])) {
                            foreach ($item['components'] as $comp) {
                                if (isset($comp['sizes']) && is_array($comp['sizes'])) {
                                    foreach ($comp['sizes'] as $t => $s) {
                                        $sizesArr[] = "{$comp['name']} ($t): $s";
                                    }
                                } elseif (!empty($comp['size'])) {
                                    $sizesArr[] = "{$comp['name']}: {$comp['size']}";
                                }
                            }
                        } elseif (isset($item['sizes']) && is_array($item['sizes'])) {
                            $isMultiSize = count($item['sizes']) > 1;
                            foreach ($item['sizes'] as $t => $s) {
                                if (empty($s)) continue;
                                if ($t === 'default' || is_numeric($t) || !$isMultiSize) {
                                    $sizesArr[] = $s;
                                } else {
                                    $typeLabel = \App\Models\DesignCatalog::formatTypeLabel($t);
                                    $sizesArr[] = "$typeLabel: $s";
                                }
                            }
                        }
                        $sizesStr = !empty($sizesArr) ? implode(' | ', $sizesArr) : ($item['size'] ?? 'N/A');

                        $qty = $item['qty'] ?? 1;

                        fputcsv($file, [
                            $store->name,
                            $order->id,
                            $order->created_at->format('Y-m-d'),
                            $order->athlete_first_name,
                            $order->athlete_last_name,
                            $order->parent_email ?? '',
                            $order->parent_phone ?? '',
                            $order->shipping_address ?? '',
                            $item['gender'] ?? $order->gender ?? 'Not Specified',
                            $order->jersey_name ?? '',
                            $order->jersey_number ?? '',
                            $order->backpack_name ?? '',
                            $item['name'] ?? 'Unknown Item',
                            $typesStr,
                            $sizesStr,
                            $qty,
                        ]);
                    }
                }
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportStoreManufacturerXlsx(TeamStore $store, \App\Services\ManufacturerExcelExportService $excelService)
    {
        if ($store->user_id !== request()->user()->id) abort(403);

        $store->load([
            'items' => function ($q) {
                $q->orderBy('sort_order', 'asc')->orderBy('id', 'asc');
            },
            'items.designCatalog',
            'items.components.designCatalog',
            'parentOrders' => function ($q) {
                $q->where('is_archived', false)->where('status', '!=', 'Pending Payment');
            }
        ]);

        $orders = $store->parentOrders;
        $title = $store->name . ' — Order Sheet';
        $xlsxPath = $excelService->generateXlsx($orders, $store, $title);
        $filename = "{$store->slug}-visual-order-sheet.xlsx";

        return response()->download($xlsxPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function editOrder(Request $request, ParentOrder $order)
    {
        if (!$order->isDirectOrder()) {
            $store = $order->teamStore;
            if ($store->user_id !== $request->user()->id) abort(403);

            $sizeChart = DesignCatalog::sizeChart();
            
            $storeItems = $store->items()->with('designCatalog')->get();
            $availableItems = $storeItems->map(function($item) {
                $types = $item->types ?? [$item->type];
                $sizedTypes = array_intersect($types, \App\Models\DesignCatalog::sizedTypes());
                $imagePath = null;
                $paths = $item->designCatalog->image_paths ?? $item->image_paths ?? null;
                if (!empty($paths)) {
                    $path = $paths[0];
                    $imagePath = \Illuminate\Support\Str::startsWith($path, 'http') || \Illuminate\Support\Str::startsWith($path, '/storage') ? asset($path) : asset('storage/' . $path);
                }
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'types' => $types,
                    'sizedTypes' => array_values($sizedTypes),
                    'image_path' => $imagePath
                ];
            });

            $editableItems = [];
            foreach (is_array($order->items_json) ? $order->items_json : [] as $item) {
                if (!is_array($item)) {
                    continue;
                }
                if (empty($item['components'])) {
                    $itemId = isset($item['id']) && is_numeric($item['id']) ? (int) $item['id'] : null;
                    $itemName = trim((string) ($item['name'] ?? ''));
                    $storeItem = null;
                    if ($itemId) {
                        $storeItem = $storeItems->firstWhere('id', $itemId)
                            ?? $storeItems->firstWhere('design_catalog_id', $itemId);
                    }
                    if (!$storeItem && $itemName !== '') {
                        $storeItem = $storeItems->first(fn($si) => strcasecmp(trim((string) $si->name), $itemName) === 0);
                    }
                    $currentTypes = is_array($storeItem?->types) && !empty($storeItem->types)
                        ? $storeItem->types
                        : (is_array($storeItem?->designCatalog?->types) && !empty($storeItem->designCatalog->types)
                            ? $storeItem->designCatalog->types
                            : []);
                    if (!empty($currentTypes)) {
                        $item['types'] = $currentTypes;
                        $item['sizes'] = \App\Services\ManufacturerExcelExportService::reconcileItemSizesToTypes(
                            is_array($item['sizes'] ?? null) ? $item['sizes'] : [],
                            $currentTypes,
                            !empty($item['size']) ? (string) $item['size'] : null
                        );
                    }
                }
                $editableItems[] = $item;
            }

            return view('coach.order_edit', compact('order', 'store', 'sizeChart', 'availableItems', 'editableItems'));
        } else {
            // Direct Order
            if ($order->user_id !== $request->user()->id) abort(403);

            $sizeChart = DesignCatalog::sizeChart();
            
            $availableItems = $request->user()->designCatalog()->get()->map(function($item) {
                $types = $item->types ?? [$item->type];
                $sizedTypes = array_intersect($types, \App\Models\DesignCatalog::sizedTypes());
                $imagePath = null;
                if (!empty($item->image_paths)) {
                    $path = $item->image_paths[0];
                    $imagePath = \Illuminate\Support\Str::startsWith($path, 'http') || \Illuminate\Support\Str::startsWith($path, '/storage') ? asset($path) : asset('storage/' . $path);
                }
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'types' => $types,
                    'sizedTypes' => array_values($sizedTypes),
                    'image_path' => $imagePath
                ];
            });

            $store = $order->teamStore;
            return view('coach.order_edit', compact('order', 'store', 'sizeChart', 'availableItems'));
        }
    }

    public function updateOrder(Request $request, ParentOrder $order)
    {
        if (!$order->isDirectOrder()) {
            $store = $order->teamStore;
            if ($store->user_id !== $request->user()->id) abort(403);
        } else {
            if ($order->user_id !== $request->user()->id) abort(403);
        }

        $request->validate([
            'athlete_first_name'  => ['required', 'string', 'max:255'],
            'athlete_last_name'   => ['required', 'string', 'max:255'],
            'edit_pin'            => ['nullable', 'string', 'digits:4'],
            'gender'              => ['nullable', 'string', 'max:50'],
            'jersey_name'         => ['nullable', 'string', 'max:255'],
            'jersey_number'       => ['nullable', 'string', 'max:10'],
            'backpack_name'       => ['nullable', 'string', 'max:255'],
            'special_notes'       => ['nullable', 'string'],
            'items'               => ['required', 'array'],
        ]);

        if ($order->isPaid()) {
            // Paid orders are strictly locked to sizing/gender/detail edits only:
            // preserve existing items, quantities, and price snapshots so unpaid items cannot be added post-payment.
            $existingItems = is_array($order->items_json) ? $order->items_json : [];
            $submittedItems = is_array($request->items) ? array_values($request->items) : [];
            $itemsJson = [];

            foreach ($existingItems as $idx => $origItem) {
                $updated = $origItem;
                if (isset($submittedItems[$idx]) && is_array($submittedItems[$idx])) {
                    $sub = $submittedItems[$idx];
                    if (isset($sub['sizes']) && is_array($sub['sizes'])) {
                        $updated['sizes'] = $sub['sizes'];
                    }
                    if (!empty($sub['gender'])) {
                        $lockedGender = \App\Models\StoreItem::detectGenderRestrictionFromName($origItem['name'] ?? null);
                        $updated['gender'] = $lockedGender ?? $sub['gender'];
                    }
                    if (!empty($origItem['components']) && is_array($origItem['components']) && !empty($sub['components']) && is_array($sub['components'])) {
                        foreach ($origItem['components'] as $cIdx => $origComp) {
                            if (isset($sub['components'][$cIdx]['sizes']) && is_array($sub['components'][$cIdx]['sizes'])) {
                                $updated['components'][$cIdx]['sizes'] = $sub['components'][$cIdx]['sizes'];
                            } elseif (!empty($sub['components'][$cIdx]['size'])) {
                                $updated['components'][$cIdx]['size'] = $sub['components'][$cIdx]['size'];
                            }
                        }
                    }
                }
                $itemsJson[] = $updated;
            }
        } else {
            $itemsJson = [];
            foreach ($request->items as $idx => $item) {
                $entry = [
                    'id'           => $item['id'] ?? $idx,
                    'name'         => $item['name'] ?? 'Unknown',
                    'types'        => $item['types'] ?? [],
                    'sizes'        => $item['sizes'] ?? [],
                    'qty'          => $item['qty'] ?? 1,
                    'gender'       => $item['gender'] ?? 'Unisex',
                ];
                if (!empty($item['components']) && is_array($item['components'])) {
                    $entry['components'] = $item['components'];
                }
                $itemsJson[] = $entry;
            }
        }

        $updateData = [
            'athlete_first_name'  => $request->athlete_first_name,
            'athlete_last_name'   => $request->athlete_last_name,
            'edit_pin'            => $request->filled('edit_pin') ? trim($request->edit_pin) : $order->edit_pin,
            'gender'              => $request->gender,
            'jersey_name'         => $request->jersey_name,
            'jersey_number'       => $request->jersey_number,
            'backpack_name'       => $request->backpack_name,
            'special_notes'       => $request->special_notes,
            'items_json'          => $itemsJson,
            'is_edited'           => true,
            'edited_by'           => 'coach',
        ];

        if ($order->team_store_id && !$order->isPaid()) {
            $store = $order->teamStore;
            $newSubtotal = 0;
            foreach ($itemsJson as $it) {
                $qty = (int) ($it['qty'] ?? 1);
                $prices = \App\Models\ParentOrder::getItemPrices($it, $store);
                $newSubtotal += ($prices['retail_price'] * $qty);
            }
            $isTaxExempt = (bool) ($store ? $store->isTaxExempt() : $request->user()->is_tax_exempt);
            $taxRate = $isTaxExempt ? 0.00 : (float) config('services.stripe.tax_rate', 0.075);
            $newTax = round($newSubtotal * $taxRate, 2);

            if ($store && !$store->isCheckPayment()) {
                $feePercent = (float) config('services.stripe.fee_percent', 0.029);
                $feeFixed = (float) config('services.stripe.fee_fixed', 0.30);
                $preFee = $newSubtotal + $newTax;
                $newTotal = round(($preFee + $feeFixed) / (1 - $feePercent), 2);
                $newFee = round($newTotal - $preFee, 2);
            } else {
                $newFee = 0.00;
                $newTotal = round($newSubtotal + $newTax, 2);
            }

            $updateData['subtotal'] = $newSubtotal;
            $updateData['tax_amount'] = $newTax;
            $updateData['fee_amount'] = $newFee;
            $updateData['total_paid'] = $order->isPaid() ? $order->total_paid : 0.00;
            $updateData['total_retail_price'] = $newSubtotal;
        }

        $order->update($updateData);

        $fullName = trim($request->athlete_first_name . ' ' . $request->athlete_last_name);

        if ($order->isDirectOrder()) {
            return redirect()->route('coach.dashboard')
                ->with('success', "Order for {$fullName} has been updated.")
                ->with('activeCoachTab', 'create_order');
        }

        return redirect()->route('coach.dashboard', ['tab' => 'overview'])
            ->with('success', "Order for {$fullName} has been updated.");
    }

    public function deleteOrder(Request $request, ParentOrder $order)
    {
        if (!$order->isDirectOrder()) {
            $store = $order->teamStore;
            if ($store->user_id !== $request->user()->id) abort(403);
            
            $fullName = trim($order->athlete_first_name . ' ' . $order->athlete_last_name);

            if ($order->payment_status === 'paid') {
                return redirect()->route('coach.dashboard', ['tab' => 'overview'])
                    ->with('error', "Cannot delete order for {$fullName} because it has already been paid online. Please contact admin if cancellation is needed.");
            }

            $order->delete();
            return redirect()->route('coach.dashboard', ['tab' => 'overview'])->with('success', "Order for {$fullName} has been deleted.");
        } else {
            if ($order->user_id !== $request->user()->id) abort(403);
            
            $fullName = trim($order->athlete_first_name . ' ' . $order->athlete_last_name);
            $order->delete();
            return redirect()->route('coach.dashboard')->with('success', "Order for {$fullName} has been deleted.")->with('activeCoachTab', 'create_order');
        }
    }

    public function approvePricing(Request $request, TeamStore $store)
    {
        if ($store->user_id !== $request->user()->id) abort(403);

        $store->update(['pricing_approved' => true]);

        return redirect()->route('coach.dashboard')
            ->with('success', 'Pricing approved! The public storefront is now live with the approved pricing.');
    }

    public function reopenStore(Request $request, TeamStore $store)
    {
        if ($store->user_id !== $request->user()->id) abort(403);

        $validated = $request->validate([
            'order_deadline' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $updateData = ['status' => 'approved'];

        if (!empty($validated['order_deadline'])) {
            $updateData['order_deadline'] = \Carbon\Carbon::parse($validated['order_deadline'])->endOfDay();
        } elseif ($store->order_deadline && $store->order_deadline->isPast()) {
            // Clear expired deadline so the storefront actually opens for new orders
            $updateData['order_deadline'] = null;
        }

        // Unlock the store. Previous finalized orders remain safely stored in their batches.
        $store->update($updateData);

        return redirect()->route('coach.dashboard', ['store_id' => $store->id, 'tab' => 'overview'])
            ->with('success', 'Store has been re-opened for new orders! Parents can now place orders again.');
    }
    public function updateCoverImage(Request $request, TeamStore $store)
    {
        if ($store->user_id !== $request->user()->id) abort(403);

        $request->validate([
            'cover_image' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'], // Max 5MB
        ]);

        if ($request->hasFile('cover_image')) {
            // Delete old image if exists
            if ($store->cover_image_path) {
                $pathToRemove = str_replace('/storage/', '', $store->cover_image_path);
                \Illuminate\Support\Facades\Storage::disk('public')->delete($pathToRemove);
            }

            // Store new image
            $path = \App\Services\ImageOptimizer::optimize($request->file('cover_image'), 'covers');
            $store->update(['cover_image_path' => $path]);
        }

        return redirect()->route('coach.dashboard', ['store_id' => $store->id, 'tab' => 'overview'])
            ->with('success', 'Store cover image updated successfully.');
    }

    public function updateDescription(Request $request, TeamStore $store)
    {
        if ($store->user_id !== $request->user()->id) abort(403);

        if ($request->has('description')) {
            $request->validate([
                'description' => 'nullable|string|max:1000',
            ]);
            $store->update(['description' => $request->description]);
            return redirect()->route('coach.dashboard')
                ->with('success', "Store description updated.");
        }

        return redirect()->route('coach.dashboard')
            ->with('info', 'Payment collection method is managed by Commission Apparel Super Admin. Please contact Super Admin to adjust payment options.');
    }

    public function updateProfileLogo(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'logo' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'], // Max 5MB
        ]);

        if ($request->hasFile('logo')) {
            // Delete old logo if exists and not used by any store
            if ($user->logo_path) {
                $pathToRemove = str_replace('/storage/', '', $user->logo_path);
                $isReferencedElsewhere = TeamStore::where('logo_path', $user->logo_path)->exists();
                if (!$isReferencedElsewhere) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($pathToRemove);
                }
            }

            // Store new logo
            $path = \App\Services\ImageOptimizer::optimize($request->file('logo'), 'organization_logos');
            $user->update(['logo_path' => $path]);
        }

        return redirect()->route('coach.dashboard')
            ->with('success', 'Organization profile logo updated successfully.');
    }

    public function updateStoreLogo(Request $request, TeamStore $store)
    {
        $user = $request->user();
        if ($store->user_id !== $user->id && !$user->isAdmin()) {
            abort(403);
        }

        $request->validate([
            'logo' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'], // Max 5MB
        ]);

        if ($request->hasFile('logo')) {
            // Delete old store logo if exists and not used elsewhere
            if ($store->logo_path) {
                $pathToRemove = str_replace('/storage/', '', $store->logo_path);
                $isReferencedElsewhere = TeamStore::where('id', '!=', $store->id)
                    ->where('logo_path', $store->logo_path)
                    ->exists() || ($user->logo_path === $store->logo_path);

                if (!$isReferencedElsewhere) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($pathToRemove);
                }
            }

            // Store new logo
            $path = \App\Services\ImageOptimizer::optimize($request->file('logo'), 'organization_logos');
            $store->update(['logo_path' => $path]);
        }

        return redirect()->route('coach.dashboard', ['store_id' => $store->id, 'tab' => 'overview'])
            ->with('success', 'Store logo updated successfully.');
    }

    public function submitDirectOrder(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'order_type'          => 'required|in:person,item',
            'athlete_first_name'  => 'nullable|string|max:255',
            'athlete_last_name'   => 'nullable|string|max:255',
            'gender'              => 'nullable|string|max:50',
            'jersey_name'         => 'nullable|string|max:255',
            'jersey_number'       => 'nullable|string|max:10',
            'backpack_name'       => 'nullable|string|max:255',
            'items'               => 'required|array|min:1',
        ]);

        $itemsJson = [];

        foreach ($request->items as $designId => $details) {
            if (!isset($details['selected']) || $details['selected'] != '1') {
                continue;
            }

            $design = $user->designCatalog()->find($designId);
            if (!$design) continue;

            $unitPrice = (float) $design->wholesale_price;
            $qty = max(1, intval($details['qty'] ?? 1));

            $types = $design->expanded_types ?? (!empty($design->types) ? $design->types : []);
            $sizedTypes = DesignCatalog::sizedTypes();
            $hasSizes = count(array_intersect($types, $sizedTypes)) > 0;

            if (isset($details['units']) && is_array($details['units'])) {
                $maxUnits = max(1, intval($details['qty'] ?? count($details['units'])));
                $consolidated = [];
                foreach ($details['units'] as $unitIdx => $unitData) {
                    if ($unitIdx >= $maxUnits) {
                        break;
                    }
                    $unitGender = !empty($unitData['gender']) ? $unitData['gender'] : ($details['gender'] ?? 'Unisex');
                    $unitSizes = [];
                    if (isset($unitData['package_sizes']) && is_array($unitData['package_sizes'])) {
                        foreach ($unitData['package_sizes'] as $t => $s) {
                            if (!empty($s)) {
                                $unitSizes[$t] = $s;
                            }
                        }
                    }
                    if (!empty($unitSizes)) {
                        $sigKey = $unitGender . '|' . json_encode($unitSizes);
                        if (isset($consolidated[$sigKey])) {
                            $consolidated[$sigKey]['qty'] += 1;
                        } else {
                            $consolidated[$sigKey] = [
                                'id'         => $designId,
                                'name'       => $design->name,
                                'types'      => $types,
                                'qty'        => 1,
                                'gender'     => $unitGender,
                                'sizes'      => $unitSizes,
                                'unit_price' => $unitPrice,
                            ];
                        }
                    }
                }
                foreach ($consolidated as $entry) {
                    $itemsJson[] = $entry;
                }
            } else if (isset($details['package_sizes']) && is_array($details['package_sizes'])) {
                $qty = max(1, intval($details['qty'] ?? 1));
                $entry = [
                    'id'           => $designId,
                    'name'         => $design->name,
                    'types'        => $types,
                    'qty'          => $qty,
                    'gender'       => $details['gender'] ?? 'Unisex',
                    'sizes'        => [],
                    'unit_price'   => $unitPrice,
                ];
                // Apply the sizes selected
                foreach ($details['package_sizes'] as $t => $size) {
                    if (!empty($size)) {
                        $entry['sizes'][$t] = $size;
                    }
                }
                $itemsJson[] = $entry;
            } else if ($hasSizes && isset($details['sizes']) && is_array($details['sizes'])) {
                foreach ($details['sizes'] as $size => $qty) {
                    $qty = intval($qty);
                    if ($qty > 0) {
                        $entry = [
                            'id'           => $designId,
                            'name'         => $design->name,
                            'types'        => $types,
                            'qty'          => $qty,
                            'gender'       => $details['gender'] ?? 'Unisex',
                            'sizes'        => [],
                            'unit_price'   => $unitPrice,
                        ];
                        // Apply this size to all sized types in the item
                        foreach ($types as $t) {
                            if (in_array($t, $sizedTypes)) {
                                $entry['sizes'][$t] = $size;
                            }
                        }
                        $itemsJson[] = $entry;
                    }
                }
            } else if (!$hasSizes) {
                // Non-sized item
                $qty = max(1, intval($details['qty'] ?? 1));
                $entry = [
                    'id'           => $designId,
                    'name'         => $design->name,
                    'types'        => $types,
                    'qty'          => $qty,
                    'gender'       => $details['gender'] ?? 'Unisex',
                    'sizes'        => [],
                    'unit_price'   => $unitPrice,
                ];
                $itemsJson[] = $entry;
            }
        }

        if (empty($itemsJson)) {
            return back()->with('error', 'Please select at least one item before submitting.');
        }

        // If order by item (bulk), use "Bulk Order" as name
        $firstName = $request->order_type === 'item' ? 'Bulk' : trim($request->athlete_first_name);
        $lastName = $request->order_type === 'item' ? 'Order' : trim($request->athlete_last_name);

        $lineSubtotal = 0.0;
        foreach ($itemsJson as $item) {
            $qty = max(1, intval($item['qty'] ?? 1));
            $unitPrice = (float) ($item['unit_price'] ?? 0);
            $lineSubtotal += ($unitPrice * $qty);
        }

        $activeStoreId = session('active_coach_store_id');
        $activeStore = $activeStoreId ? $user->teamStores()->find($activeStoreId) : $user->teamStores()->first();

        ParentOrder::create([
            'user_id'             => $user->id,
            'team_store_id'       => $activeStore?->id,
            'order_type'          => 'direct',
            'athlete_first_name'  => $firstName ?: 'Direct',
            'athlete_last_name'   => $lastName ?: 'Order',
            'gender'              => $request->filled('gender') ? trim($request->gender) : ($itemsJson[0]['gender'] ?? null),
            'jersey_name'         => $request->jersey_name,
            'jersey_number'       => $request->jersey_number,
            'backpack_name'       => $request->backpack_name,
            'items_json'          => $itemsJson,
            'status'              => 'Draft',
            'payment_status'      => 'pending_payment',
            'sales_rep_id'        => $user->sales_rep_id ?? $activeStore?->sales_rep_id,
            'subtotal'            => $lineSubtotal,
            'total_retail_price'  => $lineSubtotal,
        ]);

        return redirect()->route('coach.dashboard')->with('success', 'Order line added to your draft.')->with('activeCoachTab', 'create_order');
    }

    public function finalizeDirectOrders(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'shipping_address' => 'required|string|max:1000',
        ], [
            'shipping_address.required' => 'Please enter a shipping address before submitting your order.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('coach.dashboard')
                ->withErrors($validator)
                ->withInput()
                ->with('activeCoachTab', 'create_order');
        }

        $shippingAddress = trim($request->shipping_address);

        $user = $request->user();
        $activeStoreId = session('active_coach_store_id');
        $activeStore = $activeStoreId ? $user->teamStores()->find($activeStoreId) : $user->teamStores()->first();
        
        $draftOrdersQuery = $user->parentOrders()
            ->where(function($q) {
                $q->where('order_type', 'direct')
                  ->orWhereNull('order_type');
            })
            ->where('status', 'Draft');

        if ($activeStore) {
            $draftOrdersQuery->where(function($q) use ($activeStore, $user) {
                $q->where('team_store_id', $activeStore->id);
                if ($user->teamStores()->count() <= 1) {
                    $q->orWhereNull('team_store_id');
                }
            });
        }

        $draftOrders = $draftOrdersQuery->get();

        if ($draftOrders->isEmpty()) {
            return redirect()->route('coach.dashboard')
                ->with('error', 'You have no draft orders to submit.')
                ->with('activeCoachTab', 'create_order');
        }

        // Calculate and sync accurate subtotal per draft order
        $subtotal = 0.0;
        foreach ($draftOrders as $order) {
            $orderSubtotal = (float) $order->getCalculatedSubtotal();
            $order->update([
                'subtotal'           => $orderSubtotal,
                'total_retail_price' => $orderSubtotal,
                'shipping_address'   => $shippingAddress,
            ]);
            $subtotal += $orderSubtotal;
        }

        if ($subtotal <= 0) {
            return redirect()->route('coach.dashboard')
                ->with('error', 'The draft orders total must be greater than $0.00.')
                ->with('activeCoachTab', 'create_order');
        }

        $batchId = (string) Str::uuid();

        // 501(c)(3) tax exemption check
        $isTaxExempt = (bool) ($user->is_tax_exempt || ($activeStore && $activeStore->isTaxExempt()));
        $taxRate = $isTaxExempt ? 0.00 : (float) config('services.stripe.tax_rate', 0.075);
        $taxAmount = $isTaxExempt ? 0.00 : round($subtotal * $taxRate, 2);

        // Deposit credit check (Sales Tax is calculated on full order subtotal per business rule)
        $availableDeposit = $user->getAvailableDepositFor('direct', $activeStore);
        $preDepositTotal = round($subtotal + $taxAmount, 2);
        $depositApplied = round(min($availableDeposit, $preDepositTotal), 2);

        // Check if Pay by Check is active for this coach (active store or coach profile payment_mode)
        $effectivePaymentMode = $user->getEffectivePaymentMode($activeStore);
        $isCoachCheckPayment = ($effectivePaymentMode === 'check')
            || (!$activeStore && $user->teamStores()->where('is_archived', false)->where('payment_mode', 'check')->exists());

        if ($isCoachCheckPayment) {
            $runningDeposit = 0.0;
            $orderCount = count($draftOrders);
            $idx = 0;

            foreach ($draftOrders as $order) {
                $idx++;
                $orderSubtotal = (float) $order->getCalculatedSubtotal();
                $orderTax = $isTaxExempt ? 0.00 : round($orderSubtotal * $taxRate, 2);
                $ratio = $subtotal > 0 ? ($orderSubtotal / $subtotal) : (1 / $orderCount);

                if ($idx === $orderCount) {
                    $orderDeposit = round($depositApplied - $runningDeposit, 2);
                } else {
                    $orderDeposit = round($depositApplied * $ratio, 2);
                    $runningDeposit += $orderDeposit;
                }

                $order->update([
                    'batch_id'               => $batchId,
                    'team_store_id'          => $order->team_store_id ?: $activeStore?->id,
                    'order_type'             => 'direct',
                    'sales_rep_id'           => $order->sales_rep_id ?: ($user->sales_rep_id ?? $activeStore?->sales_rep_id),
                    'status'                 => 'Submitted to Admin',
                    'payment_status'         => 'not_applicable',
                    'submitted_at'           => now(),
                    'subtotal'               => $orderSubtotal,
                    'tax_amount'             => $orderTax,
                    'fee_amount'             => 0.00,
                    'deposit_credit_applied' => $orderDeposit,
                    'total_paid'             => max(0.00, round($orderSubtotal + $orderTax - $orderDeposit, 2)),
                ]);
            }

            if ($depositApplied > 0) {
                $user->markDepositApplied($batchId, $activeStore);
            }

            // Notify Admin
            $storeOrgName = $activeStore?->name ?? $user->organization ?: $user->name;
            try {
                \Illuminate\Support\Facades\Notification::send(
                    \App\Models\User::where('role', 'admin')->get(),
                    new \App\Notifications\MasterOrderSubmitted((object) [
                        'name' => $storeOrgName . ' Direct Order (Pay by Check)',
                        'user' => $user
                    ])
                );
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Notification failed on Pay by Check direct order: ' . $e->getMessage());
            }

            return redirect()->route('coach.dashboard')
                ->with('success', 'Direct orders successfully submitted to production (Pay by Check)!')
                ->with('activeCoachTab', 'order_status');
        }

        $feePercent = (float) config('services.stripe.fee_percent', 0.029);
        $feeFixed = (float) config('services.stripe.fee_fixed', 0.30);
        $preFeeTotal = max(0.00, round($preDepositTotal - $depositApplied, 2));

        // If the deposit credit covers the entire order + tax, submit immediately without Stripe payment
        if ($preFeeTotal <= 0 && $depositApplied > 0) {
            $runningTax = 0.0;
            $runningDeposit = 0.0;
            $orderCount = count($draftOrders);
            $idx = 0;
            $now = now();

            foreach ($draftOrders as $order) {
                $idx++;
                $orderSubtotal = (float) ($order->subtotal ?? $order->getCalculatedSubtotal());
                $ratio = $subtotal > 0 ? ($orderSubtotal / $subtotal) : (1 / $orderCount);

                if ($idx === $orderCount) {
                    $orderTax = round($taxAmount - $runningTax, 2);
                    $orderDeposit = round($depositApplied - $runningDeposit, 2);
                } else {
                    $orderTax = $isTaxExempt ? 0.00 : round($subtotal > 0 ? ($taxAmount * $ratio) : 0, 2);
                    $orderDeposit = round($depositApplied * $ratio, 2);
                    $runningTax += $orderTax;
                    $runningDeposit += $orderDeposit;
                }

                $order->update([
                    'batch_id'               => $batchId,
                    'team_store_id'          => $order->team_store_id ?: $activeStore?->id,
                    'order_type'             => 'direct',
                    'sales_rep_id'           => $order->sales_rep_id ?: ($user->sales_rep_id ?? $activeStore?->sales_rep_id),
                    'status'                 => 'Submitted to Admin',
                    'payment_status'         => 'paid',
                    'submitted_at'           => $now,
                    'paid_at'                => $now,
                    'tax_amount'             => $orderTax,
                    'fee_amount'             => 0.00,
                    'deposit_credit_applied' => $orderDeposit,
                    'total_paid'             => 0.00,
                ]);
            }

            $user->markDepositApplied($batchId, $activeStore);

            $storeOrgName = $activeStore?->name ?? $user->organization ?: $user->name;
            \Illuminate\Support\Facades\Notification::send(
                \App\Models\User::where('role', 'admin')->get(),
                new \App\Notifications\MasterOrderSubmitted((object) [
                    'name' => $storeOrgName . ' Direct Order (Paid via Deposit Credit)',
                    'user' => $user
                ])
            );
            \App\Services\EmailNotificationService::notifyDirectOrderSubmitted($draftOrders, $user, $batchId);

            return redirect()->route('coach.dashboard')
                ->with('success', 'Direct orders covered by your Deposit Credit ($' . number_format($depositApplied, 2) . ') and submitted to production!')
                ->with('activeCoachTab', 'order_status');
        }

        $grandTotal = round(($preFeeTotal + $feeFixed) / (1 - $feePercent), 2);
        $feeAmount = round($grandTotal - $preFeeTotal, 2);
        $totalPaid = $grandTotal;

        // Assign batch ID and pending payment state
        foreach ($draftOrders as $order) {
            $order->update([
                'batch_id'       => $batchId,
                'team_store_id'  => $order->team_store_id ?: $activeStore?->id,
                'order_type'     => 'direct',
                'payment_status' => 'pending_payment',
            ]);
        }

        $stripeSecret = config('services.stripe.secret');

        if ($stripeSecret) {
            try {
                $stripe = new \Stripe\StripeClient($stripeSecret);

                $lineItems = [];
                foreach ($draftOrders as $order) {
                    $itemsJson = is_array($order->items_json) ? $order->items_json : [];
                    foreach ($itemsJson as $itemEntry) {
                        $itemPrices = \App\Models\ParentOrder::getItemPrices($itemEntry, null);
                        $unitPrice = isset($itemEntry['unit_price']) && (float)$itemEntry['unit_price'] > 0
                            ? (float) $itemEntry['unit_price']
                            : (float) $itemPrices['retail_price'];
                        $unitCents = max(50, intval(round($unitPrice * 100)));
                        $qty = max(1, intval($itemEntry['qty'] ?? 1));

                        // Build sizes description
                        $sizesDesc = '';
                        if (!empty($itemEntry['sizes']) && is_array($itemEntry['sizes'])) {
                            $sizesDesc = ' (Sizes: ' . implode(', ', array_map(fn($k, $v) => "{$k}: {$v}", array_keys($itemEntry['sizes']), $itemEntry['sizes'])) . ')';
                        }
                        $genderDesc = isset($itemEntry['gender']) ? ' [' . $itemEntry['gender'] . ']' : '';

                        $lineItems[] = [
                            'price_data' => [
                                'currency'     => 'usd',
                                'unit_amount'  => $unitCents,
                                'product_data' => [
                                    'name'        => ($itemEntry['name'] ?? 'Item') . $genderDesc,
                                    'description' => ($order->athlete_name ?: 'Direct Order') . $sizesDesc,
                                ],
                            ],
                            'quantity'   => $qty,
                        ];
                    }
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

                $sessionParams = [
                    'payment_method_types' => ['card'],
                    'line_items'           => $lineItems,
                    'mode'                 => 'payment',
                    'client_reference_id'  => (string) $batchId,
                    'metadata'             => [
                        'type'            => 'direct_order',
                        'batch_id'        => $batchId,
                        'user_id'         => $user->id,
                        'store_id'        => $activeStore?->id,
                        'organization'    => $activeStore?->name ?? $user->organization ?? '',
                        'subtotal'        => $subtotal,
                        'tax_amount'      => $taxAmount,
                        'deposit_applied' => $depositApplied,
                        'fee_amount'      => $feeAmount,
                        'grand_total'     => $grandTotal,
                    ],
                    'success_url'          => route('coach.direct-order.checkout.success') . '?session_id={CHECKOUT_SESSION_ID}&batch_id=' . $batchId,
                    'cancel_url'           => route('coach.direct-order.checkout.cancel') . '?batch_id=' . $batchId,
                ];

                if ($depositApplied > 0) {
                    try {
                        $coupon = $stripe->coupons->create([
                            'amount_off' => intval(round($depositApplied * 100)),
                            'currency'   => 'usd',
                            'duration'   => 'once',
                            'name'       => 'Deposit / Account Credit ($' . number_format($depositApplied, 2) . ')',
                        ]);
                        $sessionParams['discounts'] = [['coupon' => $coupon->id]];
                    } catch (\Exception $couponEx) {
                        $sessionParams['line_items'] = [[
                            'price_data' => [
                                'currency'     => 'usd',
                                'unit_amount'  => intval(round($grandTotal * 100)),
                                'product_data' => [
                                    'name'        => ($activeStore?->name ?? $user->organization ?: 'Direct Order') . ' — Balance (Less $' . number_format($depositApplied, 2) . ' Deposit)',
                                    'description' => 'Subtotal: $' . number_format($subtotal, 2) . ' + Tax: $' . number_format($taxAmount, 2) . ' - Deposit Credit: $' . number_format($depositApplied, 2) . ' + Card Fee: $' . number_format($feeAmount, 2),
                                ],
                            ],
                            'quantity' => 1,
                        ]];
                    }
                }

                if (!empty($user->email) && filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
                    $sessionParams['customer_email'] = $user->email;
                }

                $session = $stripe->checkout->sessions->create($sessionParams);

                $runningTax = 0.0;
                $runningFee = 0.0;
                $runningDeposit = 0.0;
                $runningTotal = 0.0;
                $orderCount = count($draftOrders);
                $idx = 0;

                foreach ($draftOrders as $order) {
                    $idx++;
                    $orderSubtotal = (float) ($order->subtotal ?? $order->getCalculatedSubtotal());
                    $ratio = $subtotal > 0 ? ($orderSubtotal / $subtotal) : (1 / $orderCount);

                    if ($idx === $orderCount) {
                        $orderTax = round($taxAmount - $runningTax, 2);
                        $orderFee = round($feeAmount - $runningFee, 2);
                        $orderDeposit = round($depositApplied - $runningDeposit, 2);
                        $orderTotalPaid = round($grandTotal - $runningTotal, 2);
                    } else {
                        $orderTax = $isTaxExempt ? 0.00 : round($subtotal > 0 ? ($taxAmount * $ratio) : 0, 2);
                        $orderFee = round($feeAmount * $ratio, 2);
                        $orderDeposit = round($depositApplied * $ratio, 2);
                        $orderTotalPaid = max(0.00, round($orderSubtotal + $orderTax - $orderDeposit + $orderFee, 2));
                        $runningTax += $orderTax;
                        $runningFee += $orderFee;
                        $runningDeposit += $orderDeposit;
                        $runningTotal += $orderTotalPaid;
                    }

                    $order->update([
                        'stripe_session_id'      => $session->id,
                        'tax_amount'             => $orderTax,
                        'fee_amount'             => $orderFee,
                        'deposit_credit_applied' => $orderDeposit,
                        'total_paid'             => $orderTotalPaid,
                    ]);
                }

                return redirect($session->url);
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Direct order Stripe Checkout creation failed: ' . $e->getMessage());
                return back()->with('error', 'Payment gateway error: ' . $e->getMessage());
            }
        } else {
            // Local dev simulation when Stripe secret is not configured
            $runningDeposit = 0.0;
            $orderCount = count($draftOrders);
            $idx = 0;
            foreach ($draftOrders as $order) {
                $idx++;
                $orderSubtotal = (float) $order->getCalculatedSubtotal();
                $ratio = $subtotal > 0 ? ($orderSubtotal / $subtotal) : (1 / $orderCount);
                if ($idx === $orderCount) {
                    $orderDeposit = round($depositApplied - $runningDeposit, 2);
                } else {
                    $orderDeposit = round($depositApplied * $ratio, 2);
                    $runningDeposit += $orderDeposit;
                }
                $order->update([
                    'team_store_id'          => $order->team_store_id ?: $activeStore?->id,
                    'order_type'             => 'direct',
                    'sales_rep_id'           => $order->sales_rep_id ?: ($user->sales_rep_id ?? $activeStore?->sales_rep_id),
                    'status'                 => 'Submitted to Admin',
                    'payment_status'         => 'paid',
                    'submitted_at'           => now(),
                    'paid_at'                => now(),
                    'deposit_credit_applied' => $orderDeposit,
                    'total_paid'             => max(0.00, round($orderSubtotal - $orderDeposit, 2)),
                ]);
            }

            if ($depositApplied > 0) {
                $user->markDepositApplied($batchId, $activeStore);
            }

            // Notify Admin
            $storeOrgName = $activeStore?->name ?? $user->organization ?: $user->name;
            \Illuminate\Support\Facades\Notification::send(
                \App\Models\User::where('role', 'admin')->get(),
                new \App\Notifications\MasterOrderSubmitted((object) [
                    'name' => $storeOrgName . ' Direct Order (Paid Online)',
                    'user' => $user
                ])
            );
            \App\Services\EmailNotificationService::notifyDirectOrderSubmitted($draftOrders, $user, $batchId);

            return redirect()->route('coach.dashboard')
                ->with('success', 'Direct orders successfully paid and submitted to production (Test Simulation)!')
                ->with('activeCoachTab', 'order_status');
        }
    }

    public function directOrderCheckoutSuccess(Request $request)
    {
        $user = $request->user();
        $batchId = $request->query('batch_id');
        $sessionId = $request->query('session_id');

        $orders = ParentOrder::with('teamStore')->where('batch_id', $batchId)
            ->where('user_id', $user->id)
            ->get();

        if ($orders->isEmpty()) {
            return redirect()->route('coach.dashboard')
                ->with('error', 'Direct order batch not found.')
                ->with('activeCoachTab', 'create_order');
        }

        $stripeSecret = config('services.stripe.secret');

        if ($sessionId && $stripeSecret) {
            try {
                $stripe = new \Stripe\StripeClient($stripeSecret);
                $session = $stripe->checkout->sessions->retrieve($sessionId);

                if ($session->payment_status === 'paid') {
                    $firstOrder = $orders->first();
                    $alreadyNotified = ($firstOrder->status === 'Submitted to Admin' && $firstOrder->isPaid());

                    foreach ($orders as $order) {
                        $order->update([
                            'status'                   => 'Submitted to Admin',
                            'payment_status'           => 'paid',
                            'order_type'               => 'direct',
                            'sales_rep_id'             => $order->sales_rep_id ?: ($user->sales_rep_id ?? $order->teamStore?->sales_rep_id),
                            'stripe_payment_intent_id' => $session->payment_intent,
                            'submitted_at'             => now(),
                            'paid_at'                  => now(),
                        ]);
                    }

                    $batchDepositSum = (float) $orders->sum(fn($o) => (float) ($o->deposit_credit_applied ?? 0));
                    $metaDeposit = (float) ($session->metadata->deposit_applied ?? 0);
                    if ($batchDepositSum > 0 || $metaDeposit > 0) {
                        $user->markDepositApplied($batchId, $firstOrder->teamStore);
                    }

                    if (!$alreadyNotified) {
                        $storeOrgName = $firstOrder->teamStore?->name ?? $user->organization ?: $user->name;
                        \Illuminate\Support\Facades\Notification::send(
                            \App\Models\User::where('role', 'admin')->get(),
                            new \App\Notifications\MasterOrderSubmitted((object) [
                                'name' => $storeOrgName . ' Direct Order (Paid Online)',
                                'user' => $user
                            ])
                        );
                        \App\Services\EmailNotificationService::notifyDirectOrderSubmitted($orders, $user, $batchId);
                    }
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Error verifying Stripe session for direct order return: ' . $e->getMessage());
            }
        }

        return redirect()->route('coach.dashboard')
            ->with('success', 'Payment successful! Your direct order has been automatically submitted to production.')
            ->with('activeCoachTab', 'order_status');
    }

    public function directOrderCheckoutCancel(Request $request)
    {
        return redirect()->route('coach.dashboard')
            ->with('error', 'Online payment was cancelled. Your draft orders are still saved and ready for checkout whenever you are.')
            ->with('activeCoachTab', 'create_order');
    }

    public function exportDirectOrderBatch(Request $request, $batchId)
    {
        $user = $request->user();
        $storeIds = $user->teamStores()->pluck('id');
        $baseQuery = fn() => \App\Models\ParentOrder::where('batch_id', $batchId)
            ->where('status', '!=', 'Pending Payment')
            ->where(function ($q) use ($user, $storeIds) {
                $q->where('user_id', $user->id)
                  ->orWhereIn('team_store_id', $storeIds);
            });

        $orders = $baseQuery()->where('is_archived', false)->get();
        if ($orders->isEmpty()) {
            $orders = $baseQuery()->where('is_archived', true)->get();
        }

        if ($orders->isEmpty()) abort(404);

        $filename = "direct-order-{$batchId}.csv";
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = [
            'First Name', 'Last Name', 'Email', 'Phone', 'Shipping Address', 'Gender', 
            'Jersey Name', 'Jersey Number', 'Backpack Name',
            'Item', 'Types', 'Sizes', 'Qty'
        ];

        $callback = function() use ($orders, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($orders as $order) {
                if (is_array($order->items_json)) {
                    foreach ($order->items_json as $item) {
                        $typesStr = isset($item['types']) ? implode(', ', $item['types']) : 'N/A';
                        
                        $sizesArr = [];
                        if (isset($item['components']) && is_array($item['components'])) {
                            foreach ($item['components'] as $comp) {
                                if (isset($comp['sizes']) && is_array($comp['sizes'])) {
                                    foreach ($comp['sizes'] as $t => $s) {
                                        $sizesArr[] = "{$comp['name']} ($t): $s";
                                    }
                                } elseif (!empty($comp['size'])) {
                                    $sizesArr[] = "{$comp['name']}: {$comp['size']}";
                                }
                            }
                        } elseif (isset($item['sizes']) && is_array($item['sizes'])) {
                            $isMultiSize = count($item['sizes']) > 1;
                            foreach ($item['sizes'] as $t => $s) {
                                if (empty($s)) continue;
                                if ($t === 'default' || is_numeric($t) || !$isMultiSize) {
                                    $sizesArr[] = $s;
                                } else {
                                    $typeLabel = \App\Models\DesignCatalog::formatTypeLabel($t);
                                    $sizesArr[] = "$typeLabel: $s";
                                }
                            }
                        }
                        $sizesStr = !empty($sizesArr) ? implode(' | ', $sizesArr) : 'N/A';

                        $qty = $item['qty'] ?? 1;

                        fputcsv($file, [
                            $order->athlete_first_name,
                            $order->athlete_last_name,
                            $order->parent_email ?? '',
                            $order->parent_phone ?? '',
                            $order->shipping_address ?? '',
                            $item['gender'] ?? $order->gender ?? 'Not Specified',
                            $order->jersey_name ?? '',
                            $order->jersey_number ?? '',
                            $order->backpack_name ?? '',
                            $item['name'] ?? 'Unknown Item',
                            $typesStr,
                            $sizesStr,
                            $qty,
                        ]);
                    }
                }
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportDirectOrderBatchManufacturerXlsx(Request $request, $batchId, \App\Services\ManufacturerExcelExportService $excelService)
    {
        $user = $request->user();
        $storeIds = $user->teamStores()->pluck('id');
        $baseQuery = fn() => \App\Models\ParentOrder::with([
            'teamStore.items' => function ($q) {
                $q->orderBy('sort_order', 'asc')->orderBy('id', 'asc');
            },
            'teamStore.items.designCatalog',
            'teamStore.items.components.designCatalog',
            'user',
        ])
            ->where('batch_id', $batchId)
            ->where('status', '!=', 'Pending Payment')
            ->where(function ($q) use ($user, $storeIds) {
                $q->where('user_id', $user->id)
                  ->orWhereIn('team_store_id', $storeIds);
            });

        $orders = $baseQuery()->where('is_archived', false)->get();
        if ($orders->isEmpty()) {
            $orders = $baseQuery()->where('is_archived', true)->get();
        }

        if ($orders->isEmpty()) abort(404);

        $store = $orders->first()?->teamStore;
        $label = $store ? $store->name : ($user->organization ?: ($user->name ?: 'Batch ' . substr((string) $batchId, 0, 8)));
        $slug = $store ? $store->slug : \Illuminate\Support\Str::slug($label);

        $title = $label . ' — Order Sheet';
        $xlsxPath = $excelService->generateXlsx($orders, $store, $title);
        $filename = "{$slug}-visual-order-sheet.xlsx";

        return response()->download($xlsxPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function archiveDirectOrderBatch(Request $request, $batchId)
    {
        $user = $request->user();
        if ($user->role !== 'coach') abort(403);

        ParentOrder::where('user_id', $user->id)
            ->where('batch_id', $batchId)
            ->update(['is_archived' => true]);

        return back()->with('success', 'Batch has been archived successfully.');
    }

    public function addRosterPaste(Request $request, TeamStore $store)
    {
        if ($store->user_id !== $request->user()->id) abort(403);

        $request->validate([
            'emails' => 'required|string',
        ]);

        $inputs = explode(',', $request->emails);
        $added = 0;

        foreach ($inputs as $input) {
            $input = trim($input);
            $email = null;
            $phone = null;
            
            if (filter_var($input, FILTER_VALIDATE_EMAIL)) {
                $email = $input;
            } else {
                // Remove non-numeric chars to check if it's a valid phone number (at least 10 digits)
                $numeric = preg_replace('/[^0-9]/', '', $input);
                if (strlen($numeric) >= 10) {
                    $phone = $input;
                }
            }

            if ($email || $phone) {
                // Check if already exists
                $exists = $store->rosters()->where(function ($query) use ($email, $phone) {
                    if ($email) $query->orWhere('parent_email', $email);
                    if ($phone) $query->orWhere('parent_phone', $phone);
                })->exists();

                if (!$exists) {
                    $store->rosters()->create([
                        'parent_email' => $email,
                        'parent_phone' => $phone,
                    ]);
                    $added++;
                }
            }
        }

        return back()->with('success', "{$added} parents added to the roster.");
    }

    public function addRosterUpload(Request $request, TeamStore $store)
    {
        if ($store->user_id !== $request->user()->id) abort(403);

        $request->validate([
            'roster_csv' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $file = $request->file('roster_csv');
        $handle = fopen($file->path(), "r");
        
        $header = fgetcsv($handle);
        if (!$header) {
            return back()->with('error', 'CSV file is empty or invalid.');
        }

        // Find email, phone, and name columns
        $emailIdx = -1;
        $phoneIdx = -1;
        $nameIdx = -1;

        foreach ($header as $idx => $col) {
            $colName = strtolower(trim($col));
            if (str_contains($colName, 'email')) {
                $emailIdx = $idx;
            } elseif (str_contains($colName, 'phone') || str_contains($colName, 'mobile') || str_contains($colName, 'sms')) {
                $phoneIdx = $idx;
            } elseif (str_contains($colName, 'name') || str_contains($colName, 'athlete')) {
                $nameIdx = $idx;
            }
        }

        if ($emailIdx === -1 && $phoneIdx === -1) {
            return back()->with('error', 'Could not find an "Email" or "Phone" column in the CSV.');
        }

        $added = 0;
        while (($row = fgetcsv($handle)) !== false) {
            $email = ($emailIdx !== -1 && isset($row[$emailIdx])) ? trim($row[$emailIdx]) : null;
            $phone = ($phoneIdx !== -1 && isset($row[$phoneIdx])) ? trim($row[$phoneIdx]) : null;
            $name = ($nameIdx !== -1 && isset($row[$nameIdx])) ? trim($row[$nameIdx]) : null;

            if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $email = null;
            }
            if ($phone) {
                $numeric = preg_replace('/[^0-9]/', '', $phone);
                if (strlen($numeric) < 10) {
                    $phone = null;
                }
            }

            if ($email || $phone) {
                $exists = $store->rosters()->where(function ($query) use ($email, $phone) {
                    if ($email) $query->orWhere('parent_email', $email);
                    if ($phone) $query->orWhere('parent_phone', $phone);
                })->exists();

                if (!$exists) {
                    $store->rosters()->create([
                        'parent_email' => $email,
                        'parent_phone' => $phone,
                        'athlete_name' => $name,
                    ]);
                    $added++;
                }
            }
        }

        fclose($handle);

        return back()->with('success', "{$added} parents added to the roster from CSV.");
    }

    public function removeRoster(Request $request, TeamStore $store, $rosterId)
    {
        if ($store->user_id !== $request->user()->id) abort(403);

        $roster = $store->rosters()->findOrFail($rosterId);
        $roster->delete();

        return back()->with('success', 'Contact removed from the roster successfully.');
    }
    public function sendReminderBlast(Request $request, TeamStore $store, TwilioService $twilio)
    {
        if ($store->user_id !== $request->user()->id) abort(403);

        $emailsSent = 0;
        $smsSent = 0;

        $message = $twilio->generateReminderMessage($store);
        
        $orderedPhones = $store->parentOrders()->where('status', '!=', 'Pending Payment')->whereNotNull('parent_phone')->pluck('parent_phone')->toArray();
        $orderedEmails = $store->parentOrders()->where('status', '!=', 'Pending Payment')->whereNotNull('parent_email')->pluck('parent_email')->toArray();

        foreach ($store->rosters as $roster) {
            $hasOrdered = false;
            if ($roster->parent_phone && in_array($roster->parent_phone, $orderedPhones)) {
                $hasOrdered = true;
            }
            if ($roster->parent_email && in_array($roster->parent_email, $orderedEmails)) {
                $hasOrdered = true;
            }

            if (!$hasOrdered) {
                // Send Email
                if ($roster->parent_email) {
                    try {
                        \Illuminate\Support\Facades\Mail::to($roster->parent_email)
                            ->send(new \App\Mail\StoreOrderReminder($store));
                        $emailsSent++;
                    } catch (\Exception $e) {
                        \Illuminate\Support\Facades\Log::error("Failed to send blast email to {$roster->parent_email}: " . $e->getMessage());
                    }
                }

                // Send SMS
                if ($roster->parent_phone) {
                    $twilio->sendSms($roster->parent_phone, $message);
                    $smsSent++;
                }
            }
        }

        return back()->with('success', "Reminder blast sent! {$emailsSent} emails and {$smsSent} text messages were dispatched successfully.");
    }
}

