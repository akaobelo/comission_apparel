<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\TeamStore;
use App\Models\ParentOrder;
use App\Models\DesignCatalog;
use App\Models\DesignCollection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SalesRepController extends Controller
{
    /**
     * Get IDs of clients and stores assigned to this sales representative.
     */
    protected function getRepScope(User $rep)
    {
        $clientIds = User::where('sales_rep_id', $rep->id)->pluck('id')->toArray();
        $storeIds = TeamStore::where('sales_rep_id', $rep->id)
            ->orWhereIn('user_id', $clientIds)
            ->pluck('id')
            ->toArray();

        return [$clientIds, $storeIds];
    }

    /**
     * Sales Representative Portal Dashboard
     */
    public function dashboard(Request $request)
    {
        $user = $request->user();
        [$clientIds, $storeIds] = $this->getRepScope($user);

        // Assigned Clients (Coaches / Schools)
        $clients = User::where('sales_rep_id', $user->id)
            ->with(['teamStores'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Assigned Team Stores
        $stores = TeamStore::where('sales_rep_id', $user->id)
            ->orWhereIn('user_id', $clientIds)
            ->with([
                'user',
                'batchedOrders' => function ($q) {
                    $q->select('id', 'team_store_id', 'batch_id', 'status', 'submitted_at', 'paid_at', 'created_at', 'is_archived');
                },
            ])
            ->withCount(['parentOrders'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Orders strictly attributed to this sales rep's book of business
        // (Enforces: only client orders created on or after sales_rep_assigned_at belong to this rep)
        $orders = ParentOrder::getOrdersForSalesRep($user, $clients);

        // Assign accurate rep orders count per client
        foreach ($clients as $client) {
            $client->rep_orders_count = $orders->where('user_id', $client->id)->count();
        }

        // Automatically compute commission for any unstamped order or missing calculations
        $repRate = $user->getEffectiveCommissionRate();
        foreach ($orders as $ord) {
            $dirty = false;
            if (empty($ord->sales_rep_id)) {
                $ord->sales_rep_id = $user->id;
                $dirty = true;
            }
            if ($ord->applied_rep_commission_rate === null || (float)$ord->subtotal == 0) {
                $ord->calculateAndApplyCommission($repRate);
                $dirty = true;
            }
            if ($dirty) {
                $ord->save();
            }
        }

        // Date Filtering
        $dateFilter = $request->query('date_filter', 'all');
        $now = \Carbon\Carbon::now();
        $startDate = match ($dateFilter) {
            'today'           => $now->copy()->startOfDay(),
            'this_week'       => $now->copy()->startOfWeek(),
            'this_month'      => $now->copy()->startOfMonth(),
            'this_quarter'    => $now->copy()->firstOfQuarter()->startOfDay(),
            'last_six_months' => $now->copy()->subMonths(6)->startOfDay(),
            'this_year'       => $now->copy()->startOfYear(),
            default           => null,
        };

        if ($startDate) {
            // Filter finalized batches by their batch submission date so a batch is never sliced in half
            // when individual parent orders were placed across different weeks/months.
            $batchDates = $orders->whereNotNull('batch_id')
                ->groupBy('batch_id')
                ->map(fn($group) => $group->max(fn($o) => $o->submitted_at ?? $o->paid_at ?? $o->created_at));

            $orders = $orders->filter(function($o) use ($startDate, $batchDates) {
                $effectiveDate = !empty($o->batch_id)
                    ? ($batchDates[$o->batch_id] ?? $o->submitted_at ?? $o->paid_at ?? $o->created_at)
                    : ($o->created_at ?: $o->paid_at);
                return $effectiveDate && $effectiveDate->gte($startDate);
            });
        }

        // Active vs Archived split:
        // An order is archived if it is explicitly archived, its team store is archived,
        // or its coach/client is no longer assigned to this sales rep.
        $isOrderArchived = function($o) use ($clientIds, $storeIds, $user) {
            if (!empty($o->is_archived)) {
                return true;
            }
            if ($o->teamStore && !empty($o->teamStore->is_archived)) {
                return true;
            }
            $hasAssignedCoach = $o->user_id && in_array($o->user_id, $clientIds);
            $hasAssignedStore = $o->team_store_id && in_array($o->team_store_id, $storeIds);
            $isExplicitRepOrder = ($o->sales_rep_id == $user->id);
            if (!$hasAssignedCoach && !$hasAssignedStore && !$isExplicitRepOrder) {
                return true;
            }
            return false;
        };

        $activeOrders = $orders->filter(fn($o) => !$isOrderArchived($o))->values();
        $archivedOrders = $orders->filter(fn($o) => $isOrderArchived($o))->values();

        // Financial Metrics (Pending & Cleared payout strictly reflect active book of business)
        $totalQualifyingSales = $activeOrders->sum(fn($o) => (float)$o->getEffectiveQualifyingSales());
        $totalManufacturingCost = $activeOrders->sum(fn($o) => (float)$o->getEffectiveManufacturingCost());
        $totalTariffs = $activeOrders->sum(fn($o) => (float)$o->tariff_amount);
        $totalFees = $activeOrders->sum(fn($o) => (float)$o->fee_deduction);
        $totalNetMargin = $activeOrders->sum(fn($o) => (float)$o->net_margin);

        $pendingCommission = $activeOrders->where('commission_status', 'pending')->sum(fn($o) => (float)$o->rep_commission_earned);
        $clearedCommission = $activeOrders->where('commission_status', 'cleared')->sum(fn($o) => (float)$o->rep_commission_earned);
        $paidCommission = $orders->where('commission_status', 'paid')->sum(fn($o) => (float)$o->rep_commission_earned);
        $lifetimeCommissionEarned = $orders->sum(fn($o) => (float)$o->rep_commission_earned);

        $referralUrl = $user->referral_url;

        $orderBatches = \App\Models\ParentOrder::groupOrdersIntoBatches($activeOrders, $user);
        $archivedOrderBatches = \App\Models\ParentOrder::groupOrdersIntoBatches($archivedOrders, $user);
        $orders = $activeOrders;

        $fullName = trim("{$user->first_name} {$user->last_name}");
        $assignedInquiries = \App\Models\QuoteRequest::with(['comments.user'])
            ->where(function ($q) use ($user, $fullName) {
                $q->where('sales_rep_id', $user->id);
                if (!empty($fullName)) {
                    $q->orWhere('sales_rep', $fullName);
                }
            })
            ->latest()
            ->get();

        // ─── Design Catalog & Collections Support ─────────────────────────────
        $availableSports = config('sports.categories') ?? [];

        $collectionSearch = $request->input('collection_search');
        $collectionsQuery = DesignCollection::with(['designs' => function($q) {
            $q->with(['coaches:id,first_name,last_name,organization'])->orderBy('sort_order', 'asc')->orderBy('created_at', 'desc');
        }]);

        if (!empty($collectionSearch)) {
            $collectionsQuery->where(function($q) use ($collectionSearch) {
                $q->where('name', 'like', "%{$collectionSearch}%")
                  ->orWhere('sports', 'like', "%{$collectionSearch}%")
                  ->orWhereHas('designs', function($dq) use ($collectionSearch) {
                      $dq->where('name', 'like', "%{$collectionSearch}%");
                  });
            });
        }

        $designCollections = $collectionsQuery->orderBy('sort_order', 'asc')
            ->orderBy('created_at', 'desc')
            ->paginate(10, ['*'], 'collection_page')
            ->withQueryString();

        $allCoaches = $clients;

        // AJAX pagination / search for existing collections
        if ($request->ajax() && $request->input('ajax_section') === 'collections') {
            $allCollections = DesignCollection::select('id', 'name')->orderBy('name', 'asc')->get();

            return view('admin.partials.existing_collections_list', compact(
                'designCollections',
                'availableSports',
                'allCollections',
                'allCoaches'
            ));
        }

        // Complete list of collections for selection dropdowns
        $allCollections = DesignCollection::select('id', 'name')
            ->with(['designs' => function($q) {
                $q->select('id', 'design_collection_id', 'name', 'types', 'type', 'sort_order')
                  ->orderBy('sort_order', 'asc')
                  ->orderBy('id', 'asc');
            }])
            ->orderBy('name', 'asc')
            ->get();

        $unassignedSearch = $request->input('unassigned_search');
        $unassignedQuery = DesignCatalog::whereNull('design_collection_id')
            ->with(['designCollection:id,name', 'coaches:id,first_name,last_name,organization']);

        if (!empty($unassignedSearch)) {
            $unassignedQuery->where(function($q) use ($unassignedSearch) {
                $q->where('name', 'like', "%{$unassignedSearch}%")
                  ->orWhere('sport', 'like', "%{$unassignedSearch}%")
                  ->orWhereHas('coaches', function($q2) use ($unassignedSearch) {
                      $q2->where('first_name', 'like', "%{$unassignedSearch}%")
                         ->orWhere('last_name', 'like', "%{$unassignedSearch}%")
                         ->orWhere('organization', 'like', "%{$unassignedSearch}%");
                  });
            });
        }

        $unassignedDesigns = $unassignedQuery->orderBy('sort_order', 'asc')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'unassigned_page')
            ->withQueryString();

        $typeOptions = [
            'accessory' => 'Accessories',
            'arm_sleeve' => 'Arm Sleeves',
            'arm_sleeve_2' => 'Arm Sleeves #2',
            'arm_sleeve_3' => 'Arm Sleeves #3',
            'arm_sleeve_4' => 'Arm Sleeves #4',
            'backpack' => 'Backpacks',
            'headwear' => 'Headwear',
            'hoodie' => 'Hoodies & Pullovers',
            'jacket' => 'Jackets',
            'leggings' => 'Leggings/Tights',
            'pants' => 'Pants',
            'polo' => 'Polos',
            'shirt_short' => 'Shirts (short sleeve)',
            'shirt_long' => 'Shirts (long sleeve)',
            'shorts' => 'Shorts',
            'socks' => 'Socks',
            'uniform_top' => 'Uniform (top)',
            'uniform_bottom' => 'Uniform (bottom)',
            'uniform_set' => 'Uniform Set (top/bottom)',
            'uniform_singlet' => 'Uniform (Singlet)',
            'uniform_2_top' => 'Uniform #2 (top)',
            'uniform_2_bottom' => 'Uniform #2 (bottom)',
            'uniform_set_2' => 'Uniform #2 (Set)',
            'uniform_3_top' => 'Uniform #3 (top)',
            'uniform_3_bottom' => 'Uniform #3 (bottom)',
            'uniform_set_3' => 'Uniform #3 (Set)',
            'uniform_4_top' => 'Uniform #4 (top)',
            'uniform_4_bottom' => 'Uniform #4 (bottom)',
            'uniform_set_4' => 'Uniform #4 (Set)',
            'warmup_top' => 'Warm-up (top)',
            'warmup_bottom' => 'Warm-up (bottom)',
            'warmup_set' => 'Warm-up (top/bottom)',
            'warmup_2_top' => 'Warm-up #2 (top)',
            'warmup_2_bottom' => 'Warm-up #2 (bottom)',
            'warmup_set_2' => 'Warm-up #2 (set)',
            'uniform_package_gold' => 'Uniform Package (Gold)',
            'uniform_package_silver' => 'Uniform Package (Silver)',
            'uniform_package_bronze' => 'Uniform Package (Bronze)',
            'uniform_package_custom' => 'Uniform Package (Custom)',
        ];

        return view('rep.dashboard', compact(
            'user',
            'clients',
            'stores',
            'orders',
            'archivedOrders',
            'orderBatches',
            'archivedOrderBatches',
            'dateFilter',
            'totalQualifyingSales',
            'totalManufacturingCost',
            'totalTariffs',
            'totalFees',
            'totalNetMargin',
            'pendingCommission',
            'clearedCommission',
            'paidCommission',
            'lifetimeCommissionEarned',
            'referralUrl',
            'assignedInquiries',
            'availableSports',
            'designCollections',
            'allCollections',
            'unassignedDesigns',
            'allCoaches',
            'typeOptions'
        ));
    }

    /**
     * Store a new Client / Coach created directly by this Rep.
     */
    public function createClient(Request $request)
    {
        $rep = $request->user();

        $validated = $request->validate([
            'first_name'   => ['required', 'string', 'max:255'],
            'last_name'    => ['required', 'string', 'max:255'],
            'organization' => ['required', 'string', 'max:255'],
            'phone'        => ['required', 'string', 'max:20'],
            'sport'        => ['required', 'string', 'max:100'],
            'email'        => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password'     => ['required', 'string', 'min:8'],
            'logo'         => ['nullable', 'image', 'max:10240'],
        ]);

        $logoPath = null;
        if ($request->hasFile('logo')) {
            $logoPath = \App\Services\ImageOptimizer::optimize($request->file('logo'), 'organization_logos');
        }

        $client = User::create([
            'first_name'   => $validated['first_name'],
            'last_name'    => $validated['last_name'],
            'email'        => strtolower($validated['email']),
            'password'     => Hash::make($validated['password']),
            'organization' => $validated['organization'],
            'phone'        => $validated['phone'],
            'sport'        => $validated['sport'],
            'logo_path'    => $logoPath,
            'role'         => 'coach',
            'status'       => 'active',
            'sales_rep'    => $rep->name,
            'sales_rep_id' => $rep->id,
            'sales_rep_assigned_at' => now(),
        ]);

        return redirect()->route('rep.dashboard')
            ->with('success', "Client account for {$client->name} ({$client->organization}) successfully created and assigned to your book of business.");
    }

    /**
     * Export Roster / Order CSV for a store belonging to this rep.
     */
    public function exportStoreCSV(Request $request, TeamStore $store)
    {
        $rep = $request->user();
        [$clientIds, $storeIds] = $this->getRepScope($rep);

        if (!in_array($store->id, $storeIds) && !$rep->isAdmin()) {
            abort(403, 'Unauthorized access to store.');
        }

        $orders = $store->parentOrders()->where('status', '!=', 'Draft')->get();
        $filename = 'Store_Roster_' . Str::slug($store->name) . '_' . date('Y-m-d') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($orders) {
            $file = fopen('php://output', 'w');
            fputcsv($file, [
                'Order ID', 'Athlete First Name', 'Athlete Last Name', 'Gender',
                'Jersey Name', 'Jersey Number', 'Backpack Name', 'Item Name',
                'Cut / Type', 'Size', 'Qty', 'Parent Email', 'Parent Phone', 'Status', 'Date'
            ]);

            foreach ($orders as $order) {
                $items = is_array($order->items_json) ? $order->items_json : [];
                foreach ($items as $item) {
                    $sizes = $item['sizes'] ?? [];
                    $sizeStr = !empty($sizes) ? implode(', ', array_map(fn($k, $v) => "{$k}: {$v}", array_keys($sizes), $sizes)) : ($item['size'] ?? '');
                    
                    fputcsv($file, [
                        $order->id,
                        $order->athlete_first_name,
                        $order->athlete_last_name,
                        $order->gender,
                        $order->jersey_name,
                        $order->jersey_number,
                        $order->backpack_name,
                        $item['name'] ?? 'Item',
                        $item['gender'] ?? $order->gender,
                        $sizeStr,
                        $item['qty'] ?? 1,
                        $order->parent_email,
                        $order->parent_phone,
                        $order->status,
                        $order->created_at->format('Y-m-d H:i')
                    ]);
                }
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export full Financial Ledger Statement CSV for this Rep.
     */
    public function exportLedgerCSV(Request $request)
    {
        $rep = $request->user();
        $orders = ParentOrder::getOrdersForSalesRep($rep);

        $filename = 'Commission_Statement_' . Str::slug($rep->name) . '_' . date('Y-m-d') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($orders, $rep) {
            $file = fopen('php://output', 'w');
            fputcsv($file, [
                'Order ID', 'Date', 'Organization / Client', 'Store Name',
                'Retail Gross ($)', 'Manufacturing Base ($)', 'Tariffs ($)',
                'Fees & Deductions ($)', 'Net Margin ($)', 'Rep Tier Rate (%)',
                'Commission Earned ($)', 'Payout Status', 'Notes'
            ]);

            foreach ($orders as $order) {
                $gross = (float)($order->subtotal > 0 ? $order->subtotal : $order->total_retail_price);
                fputcsv($file, [
                    $order->id,
                    $order->created_at->format('Y-m-d'),
                    $order->user?->organization ?? $order->user?->name ?? '—',
                    $order->teamStore?->name ?? 'Direct Order',
                    number_format($gross, 2),
                    number_format((float)$order->manufacturing_cost, 2),
                    number_format((float)$order->tariff_amount, 2),
                    number_format((float)($order->fee_deduction + $order->fundraising_amount), 2),
                    number_format((float)$order->net_margin, 2),
                    number_format((float)($order->applied_rep_commission_rate ?? $rep->getEffectiveCommissionRate()), 1) . '%',
                    number_format((float)$order->rep_commission_earned, 2),
                    strtoupper($order->commission_status ?? 'pending'),
                    $order->financial_notes ?? ''
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    protected function authorizeInquiryAccess(User $user, \App\Models\QuoteRequest $quoteRequest): void
    {
        if ($user->isAdmin()) {
            return;
        }

        $fullName = trim("{$user->first_name} {$user->last_name}");
        if ($quoteRequest->sales_rep_id !== $user->id && ($fullName === '' || $quoteRequest->sales_rep !== $fullName)) {
            abort(403, 'Unauthorized inquiry.');
        }
    }

    /**
     * Create a new manual lead entered by the sales rep.
     */
    public function storeInquiry(Request $request)
    {
        $user = $request->user();
        $fullRepName = trim("{$user->first_name} {$user->last_name}");

        $validated = $request->validate([
            'name'                 => ['required', 'string', 'max:255'],
            'organization_name'    => ['nullable', 'string', 'max:255'],
            'position_title'       => ['nullable', 'string', 'max:255'],
            'email'                => ['nullable', 'email', 'max:255'],
            'phone'                => ['nullable', 'string', 'max:30'],
            'apparel_category'     => ['required', 'string', 'max:100'],
            'lead_entry_date'      => ['nullable', 'date'],
            'lead_source'          => ['required', 'in:Social Media,SEO,Referral'],
            'estimated_quantity'   => ['nullable', 'string', 'max:100'],
            'package_type'         => ['nullable', 'string', 'max:100'],
            'target_delivery_date' => ['nullable', 'date'],
            'design_vision'        => ['nullable', 'string', 'max:5000'],
        ]);

        $nameParts = preg_split('/\s+/', trim($validated['name']), 2);
        $firstName = $nameParts[0] ?? trim($validated['name']);
        $lastName = $nameParts[1] ?? '';

        $rawQty = trim((string) ($validated['estimated_quantity'] ?? ''));
        $numericQty = 0;
        if ($rawQty !== '' && preg_match('/\d+/', $rawQty, $m)) {
            $numericQty = (int) $m[0];
        }

        \App\Models\QuoteRequest::create([
            'first_name'           => $firstName,
            'last_name'            => $lastName,
            'organization_name'    => trim((string) ($validated['organization_name'] ?? '')) ?: trim($validated['name']),
            'position_title'       => trim((string) ($validated['position_title'] ?? '')),
            'email'                => trim((string) ($validated['email'] ?? '')),
            'phone'                => trim((string) ($validated['phone'] ?? '')),
            'apparel_category'     => trim($validated['apparel_category']),
            'estimated_quantity'   => $numericQty,
            'raw_quantity'         => $rawQty !== '' ? $rawQty : null,
            'package_type'         => trim((string) ($validated['package_type'] ?? '')) ?: 'full_program_bundle',
            'target_delivery_date' => $validated['target_delivery_date'] ?? null,
            'design_vision'        => $validated['design_vision'] ?? null,
            'lead_source'          => $validated['lead_source'],
            'lead_entry_date'      => $validated['lead_entry_date'] ?? now()->toDateString(),
            'lead_status'          => 'New Inquiry',
            'status'               => 'new',
            'sales_rep_id'         => $user->id,
            'sales_rep'            => $fullRepName ?: $user->email,
        ]);

        return redirect()->route('rep.dashboard', ['tab' => 'inquiries'])
            ->with('success', 'New lead added to your Assigned Leads & Quotes.');
    }

    /**
     * Update a lead's pipeline status (AJAX or form submit).
     */
    public function updateInquiryLeadStatus(Request $request, \App\Models\QuoteRequest $quoteRequest)
    {
        $user = $request->user();
        $this->authorizeInquiryAccess($user, $quoteRequest);

        $validated = $request->validate([
            'lead_status' => ['required', \Illuminate\Validation\Rule::in(\App\Models\QuoteRequest::LEAD_STATUSES)],
        ]);

        $newStatus = $validated['lead_status'];
        $updateData = ['lead_status' => $newStatus];

        $fullRepName = trim("{$user->first_name} {$user->last_name}");
        if ($newStatus !== 'New Inquiry' && ($quoteRequest->status === 'new' || !$quoteRequest->status)) {
            $updateData['status'] = 'addressed';
            $updateData['addressed_by'] = $fullRepName ?: $user->email;
            $updateData['addressed_at'] = now();
        }

        $quoteRequest->update($updateData);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'       => true,
                'lead_status'   => $newStatus,
                'status_order'  => \App\Models\QuoteRequest::leadStatusOrder($newStatus),
                'badge_classes' => \App\Models\QuoteRequest::leadStatusBadgeClasses($newStatus),
                'message'       => "Lead status updated to {$newStatus}.",
            ]);
        }

        return back()->with('success', "Lead status updated to {$newStatus}.");
    }

    /**
     * Add a follow-up comment/note to a lead.
     */
    public function addInquiryComment(Request $request, \App\Models\QuoteRequest $quoteRequest)
    {
        $user = $request->user();
        $this->authorizeInquiryAccess($user, $quoteRequest);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:3000'],
        ]);

        $comment = $quoteRequest->comments()->create([
            'user_id' => $user->id,
            'body'    => trim($validated['body']),
        ]);

        $comment->load('user');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'comment' => [
                    'id'         => $comment->id,
                    'body'       => $comment->body,
                    'author'     => $comment->user ? trim("{$comment->user->first_name} {$comment->user->last_name}") ?: $comment->user->email : 'Agent',
                    'created_at' => $comment->created_at->format('M d, Y g:i A'),
                    'diff'       => $comment->created_at->diffForHumans(),
                ],
            ]);
        }

        return back()->with('success', 'Note added to lead.');
    }

    /**
     * Dedicated "Expand Lead" full-page view & editor.
     */
    public function showInquiry(Request $request, \App\Models\QuoteRequest $quoteRequest)
    {
        $this->authorizeInquiryAccess($request->user(), $quoteRequest);

        $quoteRequest->load(['comments.user', 'salesRepUser']);

        $lead = $quoteRequest;
        $leadStatuses = \App\Models\QuoteRequest::LEAD_STATUSES;
        $leadTypes = \App\Models\QuoteRequest::LEAD_TYPES;
        $availableSports = config('sports.categories') ?? [];

        return view('rep.lead_show', compact('lead', 'leadStatuses', 'leadTypes', 'availableSports'));
    }

    /**
     * Save edits made on the "Expand Lead" page.
     */
    public function updateInquiry(Request $request, \App\Models\QuoteRequest $quoteRequest)
    {
        $user = $request->user();
        $this->authorizeInquiryAccess($user, $quoteRequest);

        $validated = $request->validate([
            'name'                 => ['required', 'string', 'max:255'],
            'organization_name'    => ['nullable', 'string', 'max:255'],
            'position_title'       => ['nullable', 'string', 'max:255'],
            'email'                => ['nullable', 'email', 'max:255'],
            'phone'                => ['nullable', 'string', 'max:30'],
            'apparel_category'     => ['required', 'string', 'max:100'],
            'lead_entry_date'      => ['nullable', 'date'],
            'lead_source'          => ['nullable', 'string', 'max:100'],
            'lead_status'          => ['required', \Illuminate\Validation\Rule::in(\App\Models\QuoteRequest::LEAD_STATUSES)],
            'estimated_quantity'   => ['nullable', 'string', 'max:100'],
            'package_type'         => ['nullable', 'string', 'max:100'],
            'target_delivery_date' => ['nullable', 'date'],
            'design_vision'        => ['nullable', 'string', 'max:5000'],
        ]);

        $nameParts = preg_split('/\s+/', trim($validated['name']), 2);
        $firstName = $nameParts[0] ?? trim($validated['name']);
        $lastName = $nameParts[1] ?? '';

        $rawQty = trim((string) ($validated['estimated_quantity'] ?? ''));
        $numericQty = 0;
        if ($rawQty !== '' && preg_match('/\d+/', $rawQty, $m)) {
            $numericQty = (int) $m[0];
        }

        $updateData = [
            'first_name'           => $firstName,
            'last_name'            => $lastName,
            'organization_name'    => trim((string) ($validated['organization_name'] ?? '')) ?: trim($validated['name']),
            'position_title'       => trim((string) ($validated['position_title'] ?? '')),
            'email'                => trim((string) ($validated['email'] ?? '')),
            'phone'                => trim((string) ($validated['phone'] ?? '')),
            'apparel_category'     => trim($validated['apparel_category']),
            'lead_entry_date'      => $validated['lead_entry_date'] ?? $quoteRequest->lead_entry_date,
            'lead_source'          => trim((string) ($validated['lead_source'] ?? '')) ?: $quoteRequest->lead_source,
            'lead_status'          => $validated['lead_status'],
            'estimated_quantity'   => $numericQty,
            'raw_quantity'         => $rawQty !== '' ? $rawQty : null,
            'package_type'         => trim((string) ($validated['package_type'] ?? '')) ?: 'full_program_bundle',
            'target_delivery_date' => $validated['target_delivery_date'] ?? null,
            'design_vision'        => $validated['design_vision'] ?? null,
        ];

        $fullRepName = trim("{$user->first_name} {$user->last_name}");
        if ($validated['lead_status'] !== 'New Inquiry' && ($quoteRequest->status === 'new' || !$quoteRequest->status)) {
            $updateData['status'] = 'addressed';
            $updateData['addressed_by'] = $fullRepName ?: $user->email;
            $updateData['addressed_at'] = now();
        }

        $quoteRequest->update($updateData);

        return redirect()->route('rep.inquiries.show', $quoteRequest)
            ->with('success', 'Lead details saved successfully.');
    }

    /**
     * Mark an assigned quote inquiry as addressed.
     */
    public function markInquiryAddressed(Request $request, \App\Models\QuoteRequest $quoteRequest)
    {
        $user = $request->user();
        $this->authorizeInquiryAccess($user, $quoteRequest);
        $fullName = trim("{$user->first_name} {$user->last_name}");

        $quoteRequest->update([
            'status'       => 'addressed',
            'addressed_by' => $fullName ?: $user->email,
            'addressed_at' => now(),
        ]);

        return back()->with('success', 'Lead inquiry marked as addressed.');
    }

    /**
     * Revert an assigned quote inquiry back to new.
     */
    public function unmarkInquiryAddressed(Request $request, \App\Models\QuoteRequest $quoteRequest)
    {
        $user = $request->user();
        $this->authorizeInquiryAccess($user, $quoteRequest);

        $quoteRequest->update([
            'status'       => 'new',
            'addressed_by' => null,
            'addressed_at' => null,
        ]);

        return back()->with('success', 'Lead inquiry reverted to New.');
    }

    /**
     * Base query for all leads assigned to this rep.
     */
    protected function assignedLeadsQuery(User $user)
    {
        $fullName = trim("{$user->first_name} {$user->last_name}");
        return \App\Models\QuoteRequest::where(function ($q) use ($user, $fullName) {
            $q->where('sales_rep_id', $user->id);
            if (!empty($fullName)) {
                $q->orWhere('sales_rep', $fullName);
            }
        });
    }

    /**
     * Permanently delete a lead assigned to this rep (AJAX or form submit).
     */
    public function deleteInquiry(Request $request, \App\Models\QuoteRequest $quoteRequest)
    {
        $this->authorizeInquiryAccess($request->user(), $quoteRequest);

        \Illuminate\Support\Facades\DB::transaction(function () use ($quoteRequest) {
            if (method_exists($quoteRequest, 'comments')) {
                $quoteRequest->comments()->delete();
            }
            $quoteRequest->delete();
        });

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Lead deleted.']);
        }

        return redirect()->route('rep.dashboard', ['tab' => 'inquiries'])
            ->with('success', 'Lead deleted successfully.');
    }

    /**
     * Export this rep's leads to an Excel (.xlsx) file.
     * Optional `ids` (comma-separated) limits export to the currently filtered leads.
     */
    public function exportInquiriesXlsx(Request $request)
    {
        $user = $request->user();
        $query = $this->assignedLeadsQuery($user)->with(['comments.user']);

        $ids = array_filter(array_map('intval', explode(',', (string) $request->query('ids', ''))));
        if (!empty($ids)) {
            $query->whereIn('id', $ids);
        }

        $leads = $query->latest()->get();

        $headers = [
            'Lead ID', 'Lead Entry Date', 'Team / Organization', 'Contact Name', 'Position / Title',
            'Organization Type', 'Email', 'Phone', 'Sport / Category', 'Lead Source', 'Lead Status',
            'Estimated Qty', 'Package', 'Target Delivery Date', 'Design Vision & Notes',
            'Comments Count', 'Latest Comment', 'All Comments', 'Created At',
        ];

        $rows = [];
        foreach ($leads as $lead) {
            $entryDate = $lead->lead_entry_date ?: $lead->created_at;
            $comments = $lead->comments ?? collect();
            $allComments = $comments->map(function ($c) {
                $author = $c->user ? (trim("{$c->user->first_name} {$c->user->last_name}") ?: $c->user->email) : 'Agent';
                return '[' . $c->created_at->format('Y-m-d H:i') . "] {$author}: {$c->body}";
            })->implode("\n");

            $rows[] = [
                $lead->id,
                $entryDate ? \Carbon\Carbon::parse($entryDate)->format('Y-m-d') : '',
                $lead->organization_name ?: trim("{$lead->first_name} {$lead->last_name}"),
                trim("{$lead->first_name} {$lead->last_name}"),
                $lead->position_title ?? '',
                $lead->organization_type ?? '',
                $lead->email ?? '',
                $lead->phone ?? '',
                $lead->apparel_category ?? '',
                $lead->lead_source ?? '',
                $lead->effectiveLeadStatus(),
                (string) ($lead->raw_quantity ?: $lead->estimated_quantity ?: ''),
                str_replace('_', ' ', (string) ($lead->package_type ?? '')),
                $lead->target_delivery_date ? \Carbon\Carbon::parse($lead->target_delivery_date)->format('Y-m-d') : '',
                $lead->design_vision ?? '',
                $comments->count(),
                $comments->sortByDesc('created_at')->first()?->body ?? '',
                $allComments,
                $lead->created_at ? $lead->created_at->format('Y-m-d H:i') : '',
            ];
        }

        $path = $this->buildSimpleXlsx('Leads', $headers, $rows);
        $filename = 'Leads_' . Str::slug($user->name ?: 'rep') . '_' . date('Y-m-d') . '.xlsx';

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Minimal dependency-free single-sheet XLSX writer (bold, frozen header row, auto filter).
     */
    protected function buildSimpleXlsx(string $sheetName, array $headers, array $rows): string
    {
        $esc = fn ($v) => htmlspecialchars(
            preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $v),
            ENT_XML1 | ENT_QUOTES,
            'UTF-8'
        );
        $col = function (int $i) {
            $s = '';
            for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
                $s = chr(65 + (($i - 1) % 26)) . $s;
            }
            return $s;
        };

        $cell = function ($ref, $value, $style = 0) use ($esc) {
            if (is_int($value) || is_float($value)) {
                return "<c r=\"{$ref}\" s=\"{$style}\"><v>{$value}</v></c>";
            }
            return "<c r=\"{$ref}\" t=\"inlineStr\" s=\"{$style}\"><is><t xml:space=\"preserve\">" . $esc($value) . '</t></is></c>';
        };

        $lastCol = $col(count($headers) - 1);
        $lastRow = count($rows) + 1;

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<cols>';
        foreach ($headers as $i => $h) {
            $width = in_array($h, ['Design Vision & Notes', 'All Comments', 'Latest Comment']) ? 50 : max(14, strlen($h) + 4);
            $n = $i + 1;
            $sheet .= "<col min=\"{$n}\" max=\"{$n}\" width=\"{$width}\" customWidth=\"1\"/>";
        }
        $sheet .= '</cols><sheetData><row r="1">';
        foreach ($headers as $i => $h) {
            $sheet .= $cell($col($i) . '1', $h, 1);
        }
        $sheet .= '</row>';
        foreach ($rows as $r => $row) {
            $rn = $r + 2;
            $sheet .= "<row r=\"{$rn}\">";
            foreach (array_values($row) as $i => $v) {
                $sheet .= $cell($col($i) . $rn, $v, 2);
            }
            $sheet .= '</row>';
        }
        $sheet .= "</sheetData><autoFilter ref=\"A1:{$lastCol}{$lastRow}\"/></worksheet>";

        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0F172A"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf></cellXfs>'
            . '</styleSheet>';

        $safeSheet = $esc(mb_substr($sheetName, 0, 31));

        $path = tempnam(sys_get_temp_dir(), 'leads_') . '.xlsx';
        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Unable to create XLSX file.');
        }
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . "<sheets><sheet name=\"{$safeSheet}\" sheetId=\"1\" r:id=\"rId1\"/></sheets>"
            . "<definedNames><definedName name=\"_xlnm._FilterDatabase\" localSheetId=\"0\" hidden=\"1\">'{$safeSheet}'!\$A\$1:\${$lastCol}\${$lastRow}</definedName></definedNames>"
            . '</workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/styles.xml', $styles);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();

        return $path;
    }
}
