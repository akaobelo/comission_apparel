<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\TeamStore;
use App\Models\ParentOrder;
use App\Models\DesignCatalog;
use App\Models\LandingCollection;
use App\Models\QuoteRequest;
use App\Models\StoreItem;
use App\Models\PasswordResetLog;
use App\Models\Testimonial;
use App\Models\SizingChart;
use App\Models\SalesAgent;
use App\Models\NewsArticle;
use App\Models\SiteSetting;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;

class AdminController extends Controller
{
    // ─── DASHBOARD ───────────────────────────────────────────────────────────────

    public function dashboard(Request $request)
    {
        @ini_set('memory_limit', '512M');

        // Fast partial response for collections accordion AJAX
        if ($request->input('ajax_section') === 'collections' || $request->header('X-Ajax-Section') === 'collections') {
            $collectionSearch = $request->input('collection_search');
            $collectionsQuery = \App\Models\DesignCollection::with(['designs' => function($q) {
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

            $availableSports = config('sports.categories') ?? [];
            $allCollections = \App\Models\DesignCollection::select('id', 'name')->orderBy('name', 'asc')->get();
            $allCoaches = User::where('role', 'coach')
                ->select('id', 'first_name', 'last_name', 'organization')
                ->with('teamStore:id,user_id,name')
                ->get()
                ->sortBy(function($user) {
                    $club = $user->teamStore?->name ?? $user->organization ?? trim($user->first_name . ' ' . $user->last_name);
                    return strtolower(trim($club ?: 'zzz'));
                }, SORT_NATURAL | SORT_FLAG_CASE)->values();

            return view('admin.partials.existing_collections_list', compact(
                'designCollections',
                'availableSports',
                'allCollections',
                'allCoaches'
            ));
        }

        $query = User::where('role', 'coach')->with('teamStore');

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('organization', 'like', "%{$search}%")
                  ->orWhereHas('teamStores', function($q2) use ($search) {
                      $q2->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $coaches = $query->latest()->paginate(20, ['*'], 'coach_page')->withQueryString();

        // Stores pending admin approval
        $pendingStoresQuery = TeamStore::where('status', 'pending')
            ->with('user');

        if ($request->filled('pending_store_search')) {
            $search = $request->pending_store_search;
            $pendingStoresQuery->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhereHas('user', function($q2) use ($search) {
                      $q2->where('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%")
                         ->orWhere('organization', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        $pendingStores = $pendingStoresQuery->latest()->get();

        // Finalized store batches paginated by batch_id
        $finalizedStoreBatchQuery = ParentOrder::whereNotNull('team_store_id')
            ->where(function ($q) {
                $q->whereNull('order_type')
                  ->orWhere('order_type', '!=', 'direct');
            })
            ->whereNotNull('batch_id')
            ->whereNotIn('status', ['Pending', 'Pending Payment', 'Draft'])
            ->where('is_archived', false);

        if ($request->filled('finalized_master_search')) {
            $search = trim((string) $request->finalized_master_search);
            $finalizedStoreBatchQuery->where(function ($q) use ($search) {
                $q->where('batch_id', 'like', "%{$search}%")
                  ->orWhere('status', 'like', "%{$search}%")
                  ->orWhere('athlete_first_name', 'like', "%{$search}%")
                  ->orWhere('athlete_last_name', 'like', "%{$search}%")
                  ->orWhereHas('teamStore', function ($sq) use ($search) {
                      $sq->where('name', 'like', "%{$search}%")
                         ->orWhere('slug', 'like', "%{$search}%")
                         ->orWhereHas('user', function ($uq) use ($search) {
                             $uq->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhere('organization', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                         });
                  })
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%")
                         ->orWhere('organization', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        $finalizedStoreBatchQuery
            ->select('batch_id', \Illuminate\Support\Facades\DB::raw('MAX(COALESCE(submitted_at, paid_at, created_at)) as latest_batch_date'), \Illuminate\Support\Facades\DB::raw('MAX(id) as latest_order_id'))
            ->groupBy('batch_id');

        $finalizedStorePerPage = (int) $request->input('finalized_store_per_page', 50);
        if ($finalizedStorePerPage <= 0 || $finalizedStorePerPage > 200) {
            $finalizedStorePerPage = 50;
        }

        $finalizedStoreBatchIds = $finalizedStoreBatchQuery->orderByDesc('latest_batch_date')
            ->orderByDesc('latest_order_id')
            ->paginate($finalizedStorePerPage, ['*'], 'finalized_store_page')
            ->withQueryString();

        $finalizedStoreBatches = ParentOrder::whereIn('batch_id', $finalizedStoreBatchIds->pluck('batch_id'))
            ->where('is_archived', false)
            ->whereNotIn('status', ['Pending', 'Pending Payment', 'Draft'])
            ->with(['user', 'teamStore', 'teamStore.items'])
            ->get()
            ->groupBy('batch_id');

        $storeBatchIdOrder = array_flip($finalizedStoreBatchIds->pluck('batch_id')->toArray());
        $finalizedStoreBatches = $finalizedStoreBatches->sortBy(function ($orders, $batchId) use ($storeBatchIdOrder) {
                return $storeBatchIdOrder[$batchId] ?? 999999;
            })
            ->map(function ($orders) {
                $store = $orders->first()->teamStore;
                $financials = \App\Models\ParentOrder::calculateBatchFinancials($orders, $store);
                return [
                    'orders' => $orders,
                    'financials' => $financials,
                ];
            });

        $finalizedStoreBatchesPaginator = $finalizedStoreBatchIds;

        // Unassigned designs paginated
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

        // Production orders (in production status)
        $activeStoresQuery = TeamStore::whereIn('status', ['approved', 'submitted_to_admin'])
            ->where('is_archived', false)
            ->with(['user'])
            ->withCount(['parentOrders as unbatched_orders_count' => function($q) {
                $q->whereNull('batch_id')
                  ->where('is_archived', false)
                  ->where('status', '!=', 'Pending Payment');
            }]);

        if ($request->filled('active_store_search')) {
            $search = $request->active_store_search;
            $activeStoresQuery->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhereHas('user', function($q2) use ($search) {
                      $q2->where('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%")
                         ->orWhere('organization', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }
        $productionStores = $activeStoresQuery->orderBy('sort_order', 'asc')->orderByDesc('created_at')->orderByDesc('id')->get();

        // Finalized direct orders paginated by batch_id (strictly excluding batches that belong to Master Store Orders)
        $finalizedDirectBatchQuery = ParentOrder::where(function($q) {
                $q->where('order_type', 'direct')
                  ->orWhereNull('team_store_id');
            })
            ->whereNotNull('batch_id')
            ->whereNotIn('status', ['Pending', 'Pending Payment', 'Draft'])
            ->where('is_archived', false)
            ->whereNotIn('batch_id', function ($sub) {
                $sub->select('batch_id')
                    ->from('parent_orders')
                    ->whereNotNull('team_store_id')
                    ->whereNotNull('batch_id')
                    ->where('is_archived', false)
                    ->where(function ($oq) {
                        $oq->whereNull('order_type')
                           ->orWhere('order_type', '!=', 'direct');
                    })
                    ->whereNotIn('status', ['Pending', 'Pending Payment', 'Draft']);
            });

        if ($request->filled('finalized_direct_search')) {
            $search = trim((string) $request->finalized_direct_search);
            $finalizedDirectBatchQuery->where(function ($q) use ($search) {
                $q->where('batch_id', 'like', "%{$search}%")
                  ->orWhere('status', 'like', "%{$search}%")
                  ->orWhere('athlete_first_name', 'like', "%{$search}%")
                  ->orWhere('athlete_last_name', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%")
                         ->orWhere('organization', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  })
                  ->orWhereHas('teamStore', function ($sq) use ($search) {
                      $sq->where('name', 'like', "%{$search}%")
                         ->orWhere('slug', 'like', "%{$search}%");
                  });
            });
        }

        $finalizedDirectBatchQuery
            ->select('batch_id', \Illuminate\Support\Facades\DB::raw('MAX(COALESCE(submitted_at, paid_at, created_at)) as latest_batch_date'), \Illuminate\Support\Facades\DB::raw('MAX(id) as latest_order_id'))
            ->groupBy('batch_id');

        $finalizedDirectPerPage = (int) $request->input('finalized_direct_per_page', 50);
        if ($finalizedDirectPerPage <= 0 || $finalizedDirectPerPage > 200) {
            $finalizedDirectPerPage = 50;
        }

        $finalizedDirectBatchIds = $finalizedDirectBatchQuery->orderByDesc('latest_batch_date')
            ->orderByDesc('latest_order_id')
            ->paginate($finalizedDirectPerPage, ['*'], 'finalized_direct_page')
            ->withQueryString();

        $finalizedDirectOrderBatches = ParentOrder::whereIn('batch_id', $finalizedDirectBatchIds->pluck('batch_id'))
            ->where('is_archived', false)
            ->whereNotIn('status', ['Pending', 'Pending Payment', 'Draft'])
            ->with(['user', 'teamStore', 'teamStore.items'])
            ->get()
            ->groupBy('batch_id');

        $directBatchIdOrder = array_flip($finalizedDirectBatchIds->pluck('batch_id')->toArray());
        $finalizedDirectOrderBatches = $finalizedDirectOrderBatches->sortBy(function ($orders, $batchId) use ($directBatchIdOrder) {
                return $directBatchIdOrder[$batchId] ?? 999999;
            })
            ->map(function ($orders) {
                $store = $orders->first()?->teamStore;
                $financials = \App\Models\ParentOrder::calculateBatchFinancials($orders, $store);
                return [
                    'orders' => $orders,
                    'financials' => $financials,
                ];
            });

        $finalizedDirectBatchesPaginator = $finalizedDirectBatchIds;

        // Archived stores
        $archivedStoresQuery = TeamStore::where('is_archived', true)
            ->with(['user'])
            ->withCount('parentOrders');

        if ($request->filled('archive_search')) {
            $search = $request->archive_search;
            $archivedStoresQuery->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhereHas('user', function($q2) use ($search) {
                      $q2->where('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%")
                         ->orWhere('organization', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }
        $archivedStores = $archivedStoresQuery->latest('updated_at')->paginate(10, ['*'], 'archive_store_page')->withQueryString();

        // Archived batches
        $archivedBatchQuery = ParentOrder::where('is_archived', true)
            ->whereNotNull('batch_id')
            ->select('batch_id', \Illuminate\Support\Facades\DB::raw('MAX(updated_at) as latest_archive_date'))
            ->groupBy('batch_id');

        if ($request->filled('archive_search')) {
            $search = $request->archive_search;
            // Since we're selecting distinct batch_id, we need to join or whereHas carefully.
            // ParentOrder has user_id and team_store_id
            $archivedBatchQuery->where(function($q) use ($search) {
                $q->where('batch_id', 'like', "%{$search}%")
                  ->orWhereHas('user', function($q2) use ($search) {
                      $q2->where('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%")
                         ->orWhere('organization', 'like', "%{$search}%");
                  })
                  ->orWhereHas('teamStore', function($q2) use ($search) {
                      $q2->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $archivedBatchIds = $archivedBatchQuery->orderByDesc('latest_archive_date')->paginate(10, ['*'], 'archive_batch_page')->withQueryString();

        $archivedOrderBatches = ParentOrder::whereIn('batch_id', $archivedBatchIds->pluck('batch_id'))
            ->where('is_archived', true)
            ->with(['user', 'teamStore', 'teamStore.items'])
            ->latest('updated_at')
            ->get()
            ->groupBy('batch_id')
            ->sortByDesc(function ($orders) {
                return $orders->max('updated_at');
            })
            ->map(function ($orders) {
                $store = $orders->first()->teamStore;
                $financials = \App\Models\ParentOrder::calculateBatchFinancials($orders, $store);
                return [
                    'orders' => $orders,
                    'financials' => $financials,
                ];
            });

        // Pass the paginator to the view so we can render links
        $archivedBatchesPaginator = $archivedBatchIds;

        $quoteRequestsQuery = \App\Models\QuoteRequest::query();

        $allowedCampaignFilters = [
            'all',
            QuoteRequest::CAMPAIGN_WEBSITE,
            QuoteRequest::CAMPAIGN_FREE_MOCKUP,
            QuoteRequest::CAMPAIGN_CANADIAN,
            QuoteRequest::CAMPAIGN_CARIBBEAN,
        ];
        $quoteCampaignFilter = in_array($request->input('quote_campaign'), $allowedCampaignFilters, true)
            ? $request->input('quote_campaign')
            : 'all';

        if ($quoteCampaignFilter !== 'all') {
            $quoteRequestsQuery->campaignFilter($quoteCampaignFilter);
        }

        if ($request->filled('quote_search')) {
            $qs = $request->input('quote_search');
            $quoteRequestsQuery->where(function ($q) use ($qs) {
                $q->where('organization_name', 'like', "%{$qs}%")
                  ->orWhere('first_name', 'like', "%{$qs}%")
                  ->orWhere('last_name', 'like', "%{$qs}%")
                  ->orWhere('email', 'like', "%{$qs}%")
                  ->orWhere('utm_campaign', 'like', "%{$qs}%");
            });
        }

        try {
            $quoteRequests = $quoteRequestsQuery->latest()->paginate(50, ['*'], 'quote_page')->withQueryString();
            $quoteCampaignCounts = \App\Models\QuoteRequest::campaignCounts();
            $quoteRequestsTotal = $quoteCampaignCounts['all'];
            $newQuoteRequestsCount = \App\Models\QuoteRequest::where('status', 'new')->count();
        } catch (\Throwable $e) {
            $quoteRequests = collect();
            $quoteCampaignCounts = [
                'all'                              => 0,
                QuoteRequest::CAMPAIGN_WEBSITE     => 0,
                QuoteRequest::CAMPAIGN_FREE_MOCKUP => 0,
                QuoteRequest::CAMPAIGN_CANADIAN    => 0,
                QuoteRequest::CAMPAIGN_CARIBBEAN   => 0,
            ];
            $quoteRequestsTotal = 0;
            $newQuoteRequestsCount = 0;
        }

        $landingCollections = LandingCollection::orderBy('sort_order', 'asc')->orderBy('created_at', 'desc')->get();

        // Optimize dropdown payloads: select only necessary columns to avoid loading heavy object trees
        $allStores = TeamStore::select('id', 'name', 'user_id')->with(['user' => function($q) {
            $q->select('id', 'first_name', 'last_name', 'organization');
        }])->orderBy('name', 'asc')->get();

        $allCoaches = User::where('role', 'coach')
            ->select('id', 'first_name', 'last_name', 'organization')
            ->with('teamStore:id,user_id,name')
            ->get()
            ->sortBy(function($user) {
                $club = $user->teamStore?->name ?? $user->organization ?? trim($user->first_name . ' ' . $user->last_name);
                return strtolower(trim($club ?: 'zzz'));
            }, SORT_NATURAL | SORT_FLAG_CASE)->values();

        $availableSports = config('sports.categories');

        // Paginate collections (10 per page) and eager load designs & coaches for those collections only
        $collectionSearch = $request->input('collection_search');
        $collectionsQuery = \App\Models\DesignCollection::with(['designs' => function($q) {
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

        // Complete list of collections for selection dropdowns (with lightweight design list for package piece mapping)
        $allCollections = \App\Models\DesignCollection::select('id', 'name')
            ->with(['designs' => function($q) {
                $q->select('id', 'design_collection_id', 'name', 'types', 'type', 'sort_order')
                  ->orderBy('sort_order', 'asc')
                  ->orderBy('id', 'asc');
            }])
            ->orderBy('name', 'asc')
            ->get();

        // Paginate password reset logs
        $passwordResetLogs = PasswordResetLog::with(['user' => function($q) {
            $q->select('id', 'first_name', 'last_name', 'email');
        }])->latest()->paginate(10, ['*'], 'password_log_page')->withQueryString();

        $testimonials = Testimonial::orderBy('sort_order', 'asc')->get();

        $sizingCharts = SizingChart::orderBy('sort_order', 'asc')->get();

        $salesAgents = SalesAgent::orderBy('sort_order', 'asc')->get();

        $landingSettings = SiteSetting::all()->pluck('value', 'key');

        $heroSettings = [
            'subtitle'   => $landingSettings->get('hero_subtitle') ?? 'Premium armor tailored for programs that demand greatness. Built for the modern athlete, delivered with lightning speed.',
            'media_path' => $landingSettings->get('hero_media_path'),
            'media_type' => $landingSettings->get('hero_media_type') ?? 'image',
        ];

        $campaignStores = TeamStore::whereHas('user', function($q) {
            $q->where('role', 'admin');
        })->withCount('items')->latest()->get();

        $globalSalesSummary = \Illuminate\Support\Facades\Cache::remember('admin_global_sales_summary', 1800, function() {
            // Optimize memory by plucking store IDs via distinct SQL query only when computing cache
            $storeIds = \App\Models\ParentOrder::whereIn('status', ['In Production', 'Shipped', 'Delivered', 'Processing', 'Completed'])
                ->whereNotNull('team_store_id')
                ->distinct()
                ->pluck('team_store_id');

            $storesMap = TeamStore::whereIn('id', $storeIds)->with('items')->get()->keyBy('id');

            $summary = [
                'orders_count' => 0,
                'total_sales' => 0,
                'total_wholesale' => 0,
                'net_proceeds' => 0,
                'total_items_sold' => 0,
            ];
            
            // Chunk orders to process them in smaller memory batches, selecting only needed columns
            \App\Models\ParentOrder::whereIn('status', ['In Production', 'Shipped', 'Delivered', 'Processing', 'Completed'])
                ->select('id', 'items_json', 'team_store_id')
                ->chunk(150, function($orders) use (&$summary, $storesMap) {
                    foreach ($orders as $order) {
                        $store = $order->team_store_id ? $storesMap->get($order->team_store_id) : null;
                        
                        $orderTotal = 0;
                        $orderWholesaleTotal = 0;
                        $orderItemsCount = 0;
                        $items = is_array($order->items_json) ? $order->items_json : [];

                        foreach ($items as $orderedItem) {
                            $qty = max(1, (int) ($orderedItem['qty'] ?? 1));
                            $orderItemsCount += $qty;

                            $prices = \App\Models\ParentOrder::getItemPrices($orderedItem, $store);
                            $retailPrice = $prices['retail_price'];
                            $wholesalePrice = $prices['wholesale_price'];
                            
                            $orderTotal += ($retailPrice * $qty);
                            $orderWholesaleTotal += ($wholesalePrice * $qty);
                        }
                        
                        $summary['total_sales'] += $orderTotal;
                        $summary['total_wholesale'] += $orderWholesaleTotal;
                        $summary['total_items_sold'] += $orderItemsCount;
                        $summary['orders_count']++;
                    }
                });
            
            $summary['net_proceeds'] = $summary['total_sales'] - $summary['total_wholesale'];
            return $summary;
        });

        $newsArticles = NewsArticle::orderBy('sort_order', 'asc')->orderBy('published_at', 'desc')->get();

        $salesReps = User::whereIn('role', ['sales_rep', 'partner', 'agent'])
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'archived');
            })
            ->withCount(['assignedClients', 'salesRepTeamStores', 'salesRepOrders'])
            ->withSum('salesRepOrders as total_commission_earned', 'rep_commission_earned')
            ->withSum(['salesRepOrders as pending_commission_earned' => function($q) {
                $q->where('commission_status', 'pending');
            }], 'rep_commission_earned')
            ->get();

        $archivedSalesReps = User::whereIn('role', ['sales_rep', 'partner', 'agent'])
            ->where('status', 'archived')
            ->withCount(['assignedClients', 'salesRepTeamStores', 'salesRepOrders'])
            ->withSum('salesRepOrders as total_commission_earned', 'rep_commission_earned')
            ->withSum(['salesRepOrders as pending_commission_earned' => function($q) {
                $q->where('commission_status', 'pending');
            }], 'rep_commission_earned')
            ->get();

        return view('admin.dashboard', compact(
            'coaches', 'pendingStores', 'finalizedStoreBatches', 'finalizedStoreBatchesPaginator',
            'unassignedDesigns', 'allCollections', 'productionStores', 'quoteRequests', 'quoteRequestsTotal', 'newQuoteRequestsCount', 'quoteCampaignFilter', 'quoteCampaignCounts', 'landingCollections', 'allStores', 'allCoaches',
            'availableSports', 'designCollections', 'passwordResetLogs', 'testimonials', 'sizingCharts', 'heroSettings', 'campaignStores', 'archivedStores', 'finalizedDirectOrderBatches', 'finalizedDirectBatchesPaginator', 'archivedOrderBatches', 'globalSalesSummary', 'archivedBatchesPaginator',
            'salesAgents', 'newsArticles', 'landingSettings', 'salesReps', 'archivedSalesReps'
        ));
    }

    // ─── COACH & STORE AUTHORIZATION ─────────────────────────────────────────────

    /**
     * Authorize that the current authenticated user has permission to manage the given coach.
     * Super admins have full access; sales partners / reps can only access coaches assigned to them.
     */
    protected function authorizeCoachAccess(User $user): void
    {
        if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isSalesRep() && !\Illuminate\Support\Facades\Auth::user()->isAdmin()) {
            $repId = (int) \Illuminate\Support\Facades\Auth::id();
            if ((int) $user->sales_rep_id !== $repId) {
                abort(403, 'Unauthorized. This coach is not assigned to your account.');
            }
        }
    }

    /**
     * Authorize that the current authenticated user has permission to manage the given store.
     * Super admins have full access; sales partners / reps can only access stores associated with their coaches.
     */
    protected function authorizeStoreAccess(TeamStore $store): void
    {
        if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isSalesRep() && !\Illuminate\Support\Facades\Auth::user()->isAdmin()) {
            $repId = (int) \Illuminate\Support\Facades\Auth::id();
            $coach = $store->user;
            $isAssigned = ((int) $store->sales_rep_id === $repId) || ($coach && (int) $coach->sales_rep_id === $repId);
            if (!$isAssigned) {
                abort(403, 'Unauthorized. This store is not associated with your coaches.');
            }
        }
    }

    /**
     * Authorize that the current authenticated user has permission to manage the given order.
     * Super admins have full access; sales partners / reps can only access orders associated with their account, stores, or coaches.
     */
    protected function authorizeOrderAccess(ParentOrder $order): void
    {
        if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isSalesRep() && !\Illuminate\Support\Facades\Auth::user()->isAdmin()) {
            $repId = (int) \Illuminate\Support\Facades\Auth::id();
            $order->loadMissing(['teamStore.user', 'user']);
            $store = $order->teamStore;
            $coach = $order->user ?: $store?->user;
            $isAssigned = ((int) $order->sales_rep_id === $repId)
                || ($store && (int) $store->sales_rep_id === $repId)
                || ($coach && (int) $coach->sales_rep_id === $repId);
            if (!$isAssigned) {
                abort(403, 'Unauthorized. This order is not associated with your account.');
            }
        }
    }

    // ─── COACH MANAGEMENT ────────────────────────────────────────────────────────

    public function editCoach(User $user)
    {
        if ($user->role !== 'coach') abort(404);
        $this->authorizeCoachAccess($user);

        $designCatalog = DesignCatalog::orderBy('sort_order', 'asc')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
        $assignedDesignIds = $user->designCatalog()->pluck('design_catalog_id')->toArray();
        $salesReps = User::whereIn('role', ['sales_rep', 'partner', 'agent'])->get();
        return view('admin.coach_edit', compact('user', 'designCatalog', 'assignedDesignIds', 'salesReps'));
    }

    public function updateCoach(Request $request, User $user)
    {
        if ($user->role !== 'coach') abort(404);
        $this->authorizeCoachAccess($user);

        $validated = $request->validate([
            'first_name'   => ['required', 'string', 'max:255'],
            'last_name'    => ['required', 'string', 'max:255'],
            'email'        => ['required', 'email', 'unique:users,email,' . $user->id],
            'organization' => ['required', 'string', 'max:255'],
            'phone'        => ['required', 'string', 'max:20'],
            'sport'        => ['required', 'string', 'max:100'],
            'status'       => ['required', 'in:active,declined'],
            'sales_rep'        => ['nullable', 'string', 'max:255'],
            'sales_rep_id'     => ['nullable', 'exists:users,id'],
            'is_tax_exempt'    => ['nullable', 'boolean'],
            'payment_mode'     => ['nullable', 'in:in_house,online,check'],
            'deposit_amount'   => ['nullable', 'numeric', 'min:0'],
            'deposit_apply_to' => ['nullable', 'in:both,direct,store'],
            'deposit_applied'  => ['nullable', 'boolean'],
            'deposit_notes'    => ['nullable', 'string', 'max:500'],
        ]);

        $validated['is_tax_exempt'] = $request->boolean('is_tax_exempt');

        $isSuperAdmin = \Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isAdmin();
        if ($isSuperAdmin && $request->filled('payment_mode')) {
            $validated['payment_mode'] = $request->input('payment_mode');
        } else {
            unset($validated['payment_mode']);
        }

        if ($request->has('deposit_amount')) {
            $validated['deposit_amount'] = round((float) ($request->input('deposit_amount') ?: 0), 2);
            $validated['deposit_apply_to'] = $request->input('deposit_apply_to', 'both');
            $validated['deposit_applied'] = $request->boolean('deposit_applied');
            $validated['deposit_notes'] = $request->input('deposit_notes');
            if (!$validated['deposit_applied']) {
                $validated['deposit_applied_at'] = null;
                $validated['deposit_applied_batch_id'] = null;
            } elseif (!$user->deposit_applied) {
                $validated['deposit_applied_at'] = now();
            }
        }

        if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isSalesRep() && !\Illuminate\Support\Facades\Auth::user()->isAdmin()) {
            $validated['sales_rep_id'] = $user->sales_rep_id;
            $validated['sales_rep'] = $user->sales_rep;
        }

        $oldRepId = $user->sales_rep_id;

        if ($request->filled('sales_rep_id')) {
            $rep = User::find($request->sales_rep_id);
            if ($rep) {
                $validated['sales_rep_id'] = $rep->id;
                $validated['sales_rep'] = $rep->name;
            }
        } elseif ($request->filled('sales_rep')) {
            $repName = trim($request->sales_rep);
            $rep = User::where('referral_slug', $repName)
                ->orWhere('id', $repName)
                ->orWhere(function($sub) use ($repName) {
                    $parts = explode(' ', $repName, 2);
                    if (count($parts) === 2) {
                        $sub->where('first_name', $parts[0])->where('last_name', $parts[1]);
                    } else {
                        $sub->where('first_name', $repName)->orWhere('last_name', $repName);
                    }
                })->first();
            $validated['sales_rep_id'] = $rep?->id;
        } else {
            $validated['sales_rep_id'] = null;
            $validated['sales_rep'] = null;
        }

        $newRepId = $validated['sales_rep_id'] ?? null;
        if ($newRepId != $oldRepId) {
            $validated['sales_rep_assigned_at'] = $newRepId ? now() : null;

            $coachStoreIds = TeamStore::where('user_id', $user->id)->pluck('id')->toArray();

            // Update team stores to new rep so future orders flow to the new rep
            TeamStore::where('user_id', $user->id)->update(['sales_rep_id' => $newRepId]);

            if ($newRepId) {
                $newRep = User::find($newRepId);
                $newRate = $newRep ? $newRep->getEffectiveCommissionRate() : 50.0;

                // Reassign active / in-progress orders and batches for this coach to the new rep.
                // Orders already paid out (commission_status == 'paid') remain locked to their historical payout record.
                // Historical / archived orders belong to the historical archive and are not transferred.
                $activeOrders = ParentOrder::where(function($q) use ($user, $coachStoreIds) {
                        $q->where('user_id', $user->id)
                          ->orWhereIn('team_store_id', $coachStoreIds);
                    })
                    ->where('commission_status', '!=', 'paid')
                    ->where('is_archived', false)
                    ->where(function($q) {
                        $q->whereNull('status')
                          ->orWhereNotIn('status', ['Cancelled', 'Draft', 'Archived', 'Refunded']);
                    })
                    ->where(function($q) {
                        $q->whereNull('team_store_id')
                          ->orWhereHas('teamStore', fn($sq) => $sq->where('is_archived', false));
                    })
                    ->get();

                foreach ($activeOrders as $ord) {
                    $ord->sales_rep_id = $newRepId;
                    $ord->calculateAndApplyCommission($newRate);
                    $ord->save();
                }
            } else {
                // Coach is unassigned: clear sales_rep_id on pending/unpaid orders
                ParentOrder::where(function($q) use ($user, $coachStoreIds) {
                        $q->where('user_id', $user->id)
                          ->orWhereIn('team_store_id', $coachStoreIds);
                    })
                    ->where('commission_status', '!=', 'paid')
                    ->update([
                        'sales_rep_id' => null,
                        'applied_rep_commission_rate' => null,
                        'rep_commission_earned' => 0.00,
                    ]);
            }
        }

        $user->update($validated);

        if ($request->has('deposit_amount')) {
            $latestStore = $user->teamStores()->where('is_archived', false)->latest()->first()
                ?? $user->teamStores()->latest()->first();
            if ($latestStore) {
                $latestStore->update([
                    'deposit_amount'           => $user->deposit_amount,
                    'deposit_apply_to'         => $user->deposit_apply_to,
                    'deposit_applied'          => $user->deposit_applied,
                    'deposit_applied_at'       => $user->deposit_applied_at,
                    'deposit_applied_batch_id' => $user->deposit_applied_batch_id,
                    'deposit_notes'            => $user->deposit_notes,
                ]);
            }
        }

        if ($isSuperAdmin && $request->filled('payment_mode')) {
            $activeStore = $user->teamStores()->where('is_archived', false)->latest()->first();
            if ($activeStore) {
                $activeStore->update(['payment_mode' => $user->payment_mode]);
            }
        }

        if ($request->filled('return_to')) {
            return redirect($request->input('return_to'))
                ->with('success', "Coach {$user->name}'s profile has been updated.");
        }

        if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isSalesRep() && !\Illuminate\Support\Facades\Auth::user()->isAdmin()) {
            return redirect()->route('rep.dashboard', ['tab' => 'clients'])
                ->with('success', "Coach {$user->name}'s profile has been updated.");
        }

        return redirect()->route('admin.dashboard', ['tab' => 'coaches'])
            ->with('success', "Coach {$user->name}'s profile has been updated.");
    }

    public function updateCoachPaymentMode(Request $request, User $user)
    {
        if (!\Illuminate\Support\Facades\Auth::check() || !\Illuminate\Support\Facades\Auth::user()->isAdmin()) {
            abort(403, 'Only Super Admin can update coach payment methods.');
        }
        if ($user->role !== 'coach') {
            abort(404);
        }

        $validated = $request->validate([
            'payment_mode' => ['required', 'in:in_house,online,check'],
        ]);

        $user->update(['payment_mode' => $validated['payment_mode']]);

        $activeStore = $user->teamStores()->where('is_archived', false)->latest()->first();
        if ($activeStore) {
            $activeStore->update(['payment_mode' => $validated['payment_mode']]);
        }

        $label = match($validated['payment_mode']) {
            'online' => 'Online Credit Card Payment (Stripe)',
            'check'  => 'Pay by Check (Waived)',
            default  => 'Cash Collection (In-House)',
        };

        if ($request->wantsJson() || $request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success'      => true,
                'message'      => "Coach \"{$user->name}\" payment mode updated to: {$label}.",
                'payment_mode' => $validated['payment_mode'],
                'label'        => $label,
            ]);
        }

        return back()->with('success', "Coach \"{$user->name}\" payment mode updated to: {$label}.");
    }

    public function resetCoachPassword(Request $request, User $user)
    {
        if ($user->role !== 'coach') abort(404);
        $this->authorizeCoachAccess($user);

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update([
            'password' => $validated['password'],
        ]);

        $redirectParams = ['user' => $user];
        if ($request->filled('return_to')) {
            $redirectParams['return_to'] = $request->input('return_to');
        }

        return redirect()->route('admin.coach.edit', $redirectParams)
            ->with('success', "Password reset successfully for Coach {$user->name}.");
    }

    public function deleteCoach(User $user)
    {
        if ($user->role !== 'coach') abort(404);
        $name = $user->name;
        $user->delete();
        return redirect()->route('admin.dashboard')
            ->with('success', "Coach {$name} has been removed from the system.");
    }

    public function exportCoaches()
    {
        $coaches = User::where('role', 'coach')->get();
        $filename = "coaches_export_" . date('Y-m-d_H-i') . ".csv";
        $handle = fopen('php://output', 'w');
        
        ob_start();
        fputcsv($handle, ['ID', 'First Name', 'Last Name', 'Email', 'Organization', 'Sport', 'Status', 'Phone', 'Created At']);
        
        foreach ($coaches as $coach) {
            fputcsv($handle, [
                $coach->id,
                $coach->first_name,
                $coach->last_name,
                $coach->email,
                $coach->organization,
                $coach->sport,
                $coach->status,
                $coach->phone,
                $coach->created_at->format('Y-m-d H:i:s')
            ]);
        }
        fclose($handle);
        
        $csv = ob_get_clean();
        
        return response($csv)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    // ─── SALES REP & PARTNER MANAGEMENT ──────────────────────────────────────────

    public function createSalesRepUser(Request $request)
    {
        $validated = $request->validate([
            'first_name'       => ['required', 'string', 'max:255'],
            'last_name'        => ['required', 'string', 'max:255'],
            'email'            => ['required', 'email', 'max:255', 'unique:users'],
            'password'         => ['required', 'string', 'min:8', 'confirmed'],
            'phone'            => ['nullable', 'string', 'max:20'],
            'partner_category' => ['required', 'string', 'in:independent_sales,authorized_business,established_business'],
            'commission_rate'  => ['required', 'numeric', 'min:0', 'max:100'],
            'referral_slug'    => ['nullable', 'string', 'alpha_dash', 'max:50', 'unique:users,referral_slug'],
            'profile_image'    => ['nullable', 'image', 'max:10240'],
        ]);

        $logoPath = null;
        if ($request->hasFile('profile_image')) {
            $logoPath = \App\Services\ImageOptimizer::optimize($request->file('profile_image'), 'partner_avatars');
        }

        $slug = $validated['referral_slug'] ?: \Illuminate\Support\Str::slug($validated['first_name'] . '-' . $validated['last_name']);
        // Ensure uniqueness if auto-generated
        $originalSlug = $slug;
        $counter = 1;
        while (User::where('referral_slug', $slug)->exists()) {
            $slug = "{$originalSlug}-{$counter}";
            $counter++;
        }

        $rep = User::create([
            'first_name'       => $validated['first_name'],
            'last_name'        => $validated['last_name'],
            'email'            => strtolower($validated['email']),
            'password'         => \Illuminate\Support\Facades\Hash::make($validated['password']),
            'phone'            => $validated['phone'] ?? '',
            'organization'     => 'Sales Partner',
            'sport'            => 'General',
            'role'             => 'sales_rep',
            'status'           => 'active',
            'partner_category' => $validated['partner_category'],
            'commission_rate'  => $validated['commission_rate'],
            'referral_slug'    => $slug,
            'logo_path'        => $logoPath,
        ]);

        return redirect()->back()->with('success', "Sales Partner {$rep->name} successfully registered at {$rep->commission_rate}% commission rate.");
    }

    public function showSalesRepUser(Request $request, User $user)
    {
        if ($user->role === 'coach') {
            return redirect()->route('admin.dashboard', ['tab' => 'coaches'])
                ->with('info', "User {$user->name} is a coach.");
        }

        if (!$user->isSalesRep()) {
            return redirect()->route('admin.dashboard', ['tab' => 'coaches'])
                ->with('error', "User {$user->name} is not registered as a sales partner.");
        }

        $clients = User::where('sales_rep_id', $user->id)
            ->with(['teamStores'])
            ->latest()
            ->get();

        $clientIds = $clients->pluck('id')->toArray();
        $storeIds = TeamStore::where('sales_rep_id', $user->id)
            ->orWhereIn('user_id', $clientIds)
            ->pluck('id')
            ->toArray();

        $stores = TeamStore::where('sales_rep_id', $user->id)
            ->orWhereIn('user_id', $clientIds)
            ->with([
                'user',
                'batchedOrders' => function ($q) {
                    $q->select('id', 'team_store_id', 'batch_id', 'status', 'submitted_at', 'paid_at', 'created_at', 'is_archived');
                },
            ])
            ->withCount('parentOrders')
            ->latest()
            ->get();

        // Orders strictly attributed to this sales rep's book of business
        // (Enforces: only client orders created on or after sales_rep_assigned_at belong to this rep)
        $orders = ParentOrder::getOrdersForSalesRep($user, $clients);

        // Assign accurate rep orders count per client (only counting orders belonging to this rep)
        foreach ($clients as $client) {
            $client->rep_orders_count = $orders->where('user_id', $client->id)->count();
        }

        // Separate active vs archived orders
        // An order is archived if:
        // 1. $o->is_archived is true
        // 2. OR its team store is archived
        // 3. OR the coach/store has been unassigned from this sales rep
        $isOrderArchived = function ($o) use ($clientIds, $storeIds, $user) {
            if ($o->is_archived) {
                return true;
            }
            if ($o->teamStore && $o->teamStore->is_archived) {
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

        // Automatically stamp rep attribution and sync financials ONLY for active qualifying orders
        $repRate = $user->getEffectiveCommissionRate();
        foreach ($orders as $ord) {
            if ($isOrderArchived($ord)) {
                continue; // Never auto-stamp rep attribution onto archived historical orders
            }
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

        $archivedOrders = $orders->filter($isOrderArchived)->values();
        $activeOrders = $orders->reject($isOrderArchived)->values();

        // Metrics for active production (Pending & Cleared payout strictly reflect active book of business)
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

        return view('admin.sales_rep_show', compact(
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
            'referralUrl'
        ));
    }

    protected function reopenStoreIfNoActiveBatches(int $storeId): bool
    {
        $store = TeamStore::find($storeId);
        if (!$store || $store->status !== 'submitted_to_admin') {
            return false;
        }

        $hasRemainingActiveBatch = ParentOrder::where('team_store_id', $store->id)
            ->whereNotNull('batch_id')
            ->where('is_archived', false)
            ->where(function ($q) {
                $q->whereNull('order_type')
                  ->orWhere('order_type', '!=', 'direct');
            })
            ->whereNotIn('status', ['Pending', 'Pending Payment', 'Draft'])
            ->exists();

        if (!$hasRemainingActiveBatch) {
            $store->update(['status' => 'approved']);
            return true;
        }

        return false;
    }

    public function archiveOrder(ParentOrder $order)
    {
        $order->update(['is_archived' => true]);

        if ($order->team_store_id && $order->batch_id) {
            $this->reopenStoreIfNoActiveBatches((int) $order->team_store_id);
        }

        return back()->with('success', "Order #{$order->id} archived successfully.");
    }

    public function unarchiveOrder(ParentOrder $order)
    {
        $order->update(['is_archived' => false]);
        return back()->with('success', "Order #{$order->id} restored successfully.");
    }

    public function archiveOrderBatch($batchId)
    {
        $affectedStoreIds = ParentOrder::where('batch_id', $batchId)
            ->whereNotNull('team_store_id')
            ->distinct()
            ->pluck('team_store_id');

        ParentOrder::where('batch_id', $batchId)->update(['is_archived' => true]);

        $reopenedAny = false;
        foreach ($affectedStoreIds as $storeId) {
            if ($this->reopenStoreIfNoActiveBatches((int) $storeId)) {
                $reopenedAny = true;
            }
        }

        $message = $reopenedAny
            ? 'Order batch archived successfully and the store has been reopened for new orders.'
            : 'Order batch archived successfully.';

        return back()->with('success', $message);
    }

    public function unarchiveOrderBatch($batchId)
    {
        if (str_starts_with((string) $batchId, 'store_')) {
            $storeId = (int) substr((string) $batchId, 6);
            ParentOrder::where('team_store_id', $storeId)
                ->where('is_archived', true)
                ->update(['is_archived' => false]);
        } else {
            $cleanBatchId = str_starts_with((string) $batchId, 'batch_')
                ? substr((string) $batchId, 6)
                : $batchId;
            ParentOrder::where('batch_id', $cleanBatchId)->update(['is_archived' => false]);
        }

        return back()->with('success', 'Order batch restored successfully.');
    }

    public function updateSalesRepUser(Request $request, User $user)
    {
        if (!$user->isSalesRep()) abort(404);

        $validated = $request->validate([
            'first_name'       => ['required', 'string', 'max:255'],
            'last_name'        => ['required', 'string', 'max:255'],
            'email'            => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'phone'            => ['nullable', 'string', 'max:20'],
            'partner_category' => ['required', 'string', 'in:independent_sales,authorized_business,established_business'],
            'commission_rate'  => ['required', 'numeric', 'min:0', 'max:100'],
            'referral_slug'    => ['nullable', 'string', 'alpha_dash', 'max:50', 'unique:users,referral_slug,' . $user->id],
            'status'           => ['required', 'in:active,declined,archived'],
            'password'         => ['nullable', 'string', 'min:8', 'confirmed'],
            'profile_image'    => ['nullable', 'image', 'max:10240'],
        ]);

        if ($request->hasFile('profile_image')) {
            $path = \App\Services\ImageOptimizer::optimize($request->file('profile_image'), 'partner_avatars');
            $validated['logo_path'] = $path;
        }

        if (!empty($validated['password'])) {
            $validated['password'] = \Illuminate\Support\Facades\Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()->back()->with('success', "Sales Partner {$user->name} updated successfully.");
    }

    public function archiveSalesRepUser(User $user)
    {
        if (!$user->isSalesRep()) abort(404);
        $user->update(['status' => 'archived']);
        return redirect()->back()->with('success', "Sales Partner {$user->name} has been archived.");
    }

    public function unarchiveSalesRepUser(User $user)
    {
        if (!$user->isSalesRep()) abort(404);
        $user->update(['status' => 'active']);
        return redirect()->back()->with('success', "Sales Partner {$user->name} has been restored to active status.");
    }

    public function updateSalesRepAvatar(Request $request, User $user)
    {
        if (!$user->isSalesRep()) abort(404);

        $request->validate([
            'profile_image' => ['required', 'image', 'max:15360'],
        ]);

        $path = \App\Services\ImageOptimizer::optimize($request->file('profile_image'), 'partner_avatars');
        $user->update(['logo_path' => $path]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'avatar_url' => $user->profile_image_url,
                'message' => 'Profile photo cropped and updated successfully.',
            ]);
        }

        return redirect()->back()->with('success', 'Profile photo updated successfully.');
    }

    public function unassignCoachFromSalesRep(Request $request, User $user, User $coach)
    {
        if (!$user->isSalesRep()) {
            abort(404);
        }
        if ($coach->role !== 'coach') {
            abort(404);
        }

        // 1. Ensure all legitimate orders placed under this sales rep are permanently preserved
        $repRate = $user->getEffectiveCommissionRate();
        $coachStoreIds = TeamStore::where('user_id', $coach->id)->pluck('id')->toArray();

        $ordersToPreserve = ParentOrder::where(function($q) use ($coach, $coachStoreIds) {
                $q->where('user_id', $coach->id)
                  ->orWhereIn('team_store_id', $coachStoreIds);
            })
            ->where('sales_rep_id', $user->id)
            ->get();

        foreach ($ordersToPreserve as $ord) {
            $dirty = false;
            if ($ord->applied_rep_commission_rate === null || (float)$ord->subtotal == 0) {
                $ord->calculateAndApplyCommission($repRate);
                $dirty = true;
            }
            if ($dirty) {
                $ord->save();
            }
        }

        // 2. Unassign the coach from this sales rep
        $coach->sales_rep_id = null;
        $coach->sales_rep = null;
        $coach->sales_rep_assigned_at = null;
        $coach->save();

        // 3. Clear sales_rep_id on the coach's team stores so future orders do not auto-attribute
        TeamStore::where('user_id', $coach->id)
            ->where('sales_rep_id', $user->id)
            ->update(['sales_rep_id' => null]);

        return redirect()->route('admin.sales-rep.show', ['user' => $user, 'tab' => 'clients'])
            ->with('success', "Coach {$coach->name} ({$coach->organization}) has been unassigned. All historical orders and commission statements remain permanently preserved for {$user->name}.");
    }

    public function updateOrderFinancials(Request $request, ParentOrder $order)
    {
        $validated = $request->validate([
            'manufacturing_cost'          => ['nullable', 'numeric', 'min:0'],
            'tariff_amount'               => ['nullable', 'numeric', 'min:0'],
            'fee_deduction'               => ['nullable', 'numeric', 'min:0'],
            'fundraising_amount'          => ['nullable', 'numeric', 'min:0'],
            'sales_rep_id'                => ['nullable', 'exists:users,id'],
            'applied_rep_commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'commission_status'           => ['required', 'in:pending,cleared,paid'],
            'financial_notes'             => ['nullable', 'string'],
        ]);

        $order->manufacturing_cost = (float) ($validated['manufacturing_cost'] ?? 0);
        $order->tariff_amount = (float) ($validated['tariff_amount'] ?? 0);
        $order->fee_deduction = (float) ($validated['fee_deduction'] ?? 0);
        $order->fundraising_amount = (float) ($validated['fundraising_amount'] ?? 0);
        $order->commission_status = $validated['commission_status'];
        $order->financial_notes = $validated['financial_notes'] ?? null;

        $newRepId = $request->input('sales_rep_id') ?: null;
        $oldRepId = $order->sales_rep_id;
        $order->sales_rep_id = $newRepId;

        if ($order->commission_status === 'paid' && !$order->paid_to_rep_at) {
            $order->paid_to_rep_at = now();
        }

        $newRep = $newRepId ? User::find($newRepId) : null;
        $rateInput = $validated['applied_rep_commission_rate'] ?? null;
        if ($newRep && ($rateInput === null || ($oldRepId && $oldRepId != $newRepId))) {
            $rateOverride = $newRep->getEffectiveCommissionRate();
        } elseif ($rateInput !== null) {
            $rateOverride = (float)$rateInput;
        } else {
            $rateOverride = $newRep ? $newRep->getEffectiveCommissionRate() : null;
        }

        $order->calculateAndApplyCommission($rateOverride, true);
        $order->save();

        return redirect()->back()->with('success', "Order #{$order->id} financials, tariffs, and rep commission updated.");
    }

    public function updateBatchFinancials(Request $request, $batchId)
    {
        $validated = $request->validate([
            'manufacturing_cost'          => ['nullable', 'numeric', 'min:0'],
            'tariff_amount'               => ['nullable', 'numeric', 'min:0'],
            'fee_deduction'               => ['nullable', 'numeric', 'min:0'],
            'sales_rep_id'                => ['nullable', 'exists:users,id'],
            'applied_rep_commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'commission_status'           => ['required', 'in:pending,cleared,paid'],
            'financial_notes'             => ['nullable', 'string'],
        ]);

        $orders = ParentOrder::where('batch_id', $batchId)
            ->where('is_archived', false)
            ->where('status', '!=', 'Draft')
            ->get();
        if ($orders->isEmpty()) {
            return redirect()->back()->with('error', 'No orders found in this batch.');
        }

        $count = $orders->count();
        $totalGross = (float) $orders->sum(fn($o) => ($w = $o->getEffectiveWholesaleCost()) > 0 ? $w : (float)$o->getEffectiveQualifyingSales());
        $totalMfg = (float) ($validated['manufacturing_cost'] ?? 0);
        $totalTariff = (float) ($validated['tariff_amount'] ?? 0);
        $totalFee = (float) ($validated['fee_deduction'] ?? 0);

        $newRepId = $request->input('sales_rep_id') ?: null;
        $newRep = $newRepId ? User::find($newRepId) : null;
        $currentBatchRepId = $orders->first()?->sales_rep_id;

        // If sales rep was changed, or if applied_rep_commission_rate was left blank,
        // use the selected rep's effective commission rate.
        $rateInput = $validated['applied_rep_commission_rate'] ?? null;
        if ($newRep && ($rateInput === null || ($currentBatchRepId && $currentBatchRepId != $newRepId))) {
            $rateOverride = $newRep->getEffectiveCommissionRate();
        } elseif ($rateInput !== null) {
            $rateOverride = (float)$rateInput;
        } else {
            $rateOverride = $newRep ? $newRep->getEffectiveCommissionRate() : null;
        }

        $allocatedMfg = 0.0;
        $allocatedTariff = 0.0;
        $allocatedFee = 0.0;
        $idx = 0;

        foreach ($orders as $order) {
            $idx++;
            $isLast = ($idx === $count);

            if ($totalGross > 0) {
                $orderBase = ($w = $order->getEffectiveWholesaleCost()) > 0 ? $w : (float) $order->getEffectiveQualifyingSales();
                $grossRatio = $orderBase / $totalGross;
            } else {
                $grossRatio = 1.0 / $count;
            }

            if ($isLast) {
                $mfgForOrder = round($totalMfg - $allocatedMfg, 2);
                $tariffForOrder = round($totalTariff - $allocatedTariff, 2);
                $feeForOrder = round($totalFee - $allocatedFee, 2);
            } else {
                $mfgForOrder = round($totalMfg * $grossRatio, 2);
                $tariffForOrder = round($totalTariff * $grossRatio, 2);
                $feeForOrder = round($totalFee * $grossRatio, 2);
                $allocatedMfg += $mfgForOrder;
                $allocatedTariff += $tariffForOrder;
                $allocatedFee += $feeForOrder;
            }

            $order->manufacturing_cost = max(0.0, $mfgForOrder);
            $order->tariff_amount = max(0.0, $tariffForOrder);
            $order->fee_deduction = max(0.0, $feeForOrder);
            $order->commission_status = $validated['commission_status'];
            $order->financial_notes = $validated['financial_notes'] ?? null;
            $order->sales_rep_id = $newRepId;
            if ($order->commission_status === 'paid' && !$order->paid_to_rep_at) {
                $order->paid_to_rep_at = now();
            }
            $order->calculateAndApplyCommission($rateOverride, true);
            $order->save();
        }

        return redirect()->back()->with('success', "Batch {$batchId} updated with tariffs and recalculated rep commissions across {$count} orders.");
    }

    // ─── DESIGN CATALOG MANAGEMENT ───────────────────────────────────────────────

    public function createDesign(Request $request)
    {
        @ini_set('memory_limit', '512M');

        $validated = $request->validate([
            'name'                 => ['required', 'string', 'max:255'],
            'design_collection_id' => ['nullable', 'exists:design_collections,id'],
            'sport'            => ['nullable', 'string', 'max:100'],
            'types'            => ['required', 'array', 'min:1'],
            'types.*'          => ['string', 'in:accessory,arm_sleeve,arm_sleeve_2,arm_sleeve_3,arm_sleeve_4,backpack,headwear,hoodie,jacket,leggings,pants,polo,shirt_short,shirt_long,shorts,socks,uniform_top,uniform_bottom,uniform_set,uniform_singlet,uniform_2_top,uniform_2_bottom,uniform_set_2,uniform_3_top,uniform_3_bottom,uniform_set_3,uniform_4_top,uniform_4_bottom,uniform_set_4,warmup_top,warmup_bottom,warmup_set,warmup_2_top,warmup_2_bottom,warmup_set_2,uniform_package_gold,uniform_package_silver,uniform_package_bronze,uniform_package_custom'],
            'component_design_ids'   => ['nullable', 'array'],
            'component_design_ids.*' => ['nullable', 'integer', 'exists:design_catalog,id'],
            'category'         => ['required', 'string', 'max:255'],
            'images'           => ['nullable', 'array', 'max:100'],
            'images.*'         => ['image', 'max:10240'], // max 10MB per image
            'has_name_field'          => ['boolean'],
            'has_number_field'        => ['boolean'],
            'has_backpack_name_field' => ['boolean'],
            'notes'                   => ['nullable', 'string'],
            'description'             => ['nullable', 'string'],
            'wholesale_price'         => ['nullable', 'numeric', 'min:0'],
            'sort_order'              => ['nullable', 'integer'],
        ]);

        $validated['has_name_field']          = $request->boolean('has_name_field');
        $validated['has_number_field']        = $request->boolean('has_number_field');
        $validated['has_backpack_name_field'] = $request->boolean('has_backpack_name_field');

        $cleanComponentIds = [];
        if (is_array($request->input('component_design_ids'))) {
            foreach ($request->input('component_design_ids') as $tKey => $compId) {
                if (in_array($tKey, $validated['types'], true) && !empty($compId)) {
                    $cleanComponentIds[$tKey] = (int) $compId;
                }
            }
        }
        $validated['component_design_ids'] = !empty($cleanComponentIds) ? $cleanComponentIds : null;

        $imagePaths = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = \App\Services\ImageOptimizer::optimize($image, 'designs');
                $imagePaths[] = '/storage/' . $path;
            }
        }
        $validated['image_paths'] = $imagePaths;

        // Make sure type and image_url are set to null since we are migrating to JSON
        $validated['type'] = null;
        $validated['image_url'] = null;
        
        if (!isset($validated['sort_order'])) {
            if (isset($validated['design_collection_id']) && $validated['design_collection_id']) {
                $validated['sort_order'] = (DesignCatalog::where('design_collection_id', $validated['design_collection_id'])->max('sort_order') ?? 0) + 1;
            } else {
                $validated['sort_order'] = (DesignCatalog::whereNull('design_collection_id')->max('sort_order') ?? 0) + 1;
            }
        }

        DesignCatalog::create($validated);

        if ($request->filled('return_to')) {
            return redirect($request->input('return_to'))
                ->with('success', "Design \"{$validated['name']}\" added to catalog.");
        }

        if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isSalesRep() && !\Illuminate\Support\Facades\Auth::user()->isAdmin()) {
            return redirect()->route('rep.dashboard', ['tab' => 'catalog'])
                ->with('success', "Design \"{$validated['name']}\" added to catalog.");
        }

        return redirect()->back()
            ->with('success', "Design \"{$validated['name']}\" added to catalog.");
    }

    public function deleteDesign(Request $request, DesignCatalog $design)
    {
        $name = $design->name;

        // Delete associated images
        if (!empty($design->image_paths)) {
            foreach ($design->image_paths as $path) {
                $pathToRemove = str_replace('/storage/', '', $path);
                \Illuminate\Support\Facades\Storage::disk('public')->delete($pathToRemove);
            }
        } elseif (!empty($design->image_url)) {
            $pathToRemove = str_replace('/storage/', '', $design->image_url);
            \Illuminate\Support\Facades\Storage::disk('public')->delete($pathToRemove);
        }
        // Delete associated store items so they are removed from all coach stores
        \App\Models\StoreItem::where('design_catalog_id', $design->id)->delete();

        $design->delete();

        if ($request->filled('return_to')) {
            return redirect($request->input('return_to'))
                ->with('success', "Design \"{$name}\" removed from catalog.");
        }

        if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isSalesRep() && !\Illuminate\Support\Facades\Auth::user()->isAdmin()) {
            return redirect()->route('rep.dashboard', ['tab' => 'catalog'])
                ->with('success', "Design \"{$name}\" removed from catalog.");
        }

        return redirect()->back()
            ->with('success', "Design \"{$name}\" removed from catalog.");
    }

    public function updateDesign(Request $request, DesignCatalog $design)
    {
        @ini_set('memory_limit', '512M');

        $oldDesignName = $design->name;
        $oldDesignTypes = is_array($design->types) ? $design->types : (!empty($design->type) ? [$design->type] : []);

        $validated = $request->validate([
            'name'                 => ['required', 'string', 'max:255'],
            'design_collection_id' => ['nullable', 'exists:design_collections,id'],
            'sport'            => ['nullable', 'string', 'max:100'],
            'types'            => ['required', 'array', 'min:1'],
            'types.*'          => ['string', 'in:accessory,arm_sleeve,arm_sleeve_2,arm_sleeve_3,arm_sleeve_4,backpack,headwear,hoodie,jacket,leggings,pants,polo,shirt_short,shirt_long,shorts,socks,uniform_top,uniform_bottom,uniform_set,uniform_singlet,uniform_2_top,uniform_2_bottom,uniform_set_2,uniform_3_top,uniform_3_bottom,uniform_set_3,uniform_4_top,uniform_4_bottom,uniform_set_4,warmup_top,warmup_bottom,warmup_set,warmup_2_top,warmup_2_bottom,warmup_set_2,uniform_package_gold,uniform_package_silver,uniform_package_bronze,uniform_package_custom'],
            'component_design_ids'   => ['nullable', 'array'],
            'component_design_ids.*' => ['nullable', 'integer', 'exists:design_catalog,id'],
            'category'         => ['required', 'string', 'max:255'],
            'images'           => ['nullable', 'array', 'max:100'],
            'images.*'         => ['image', 'max:10240'],
            'has_name_field'          => ['boolean'],
            'has_number_field'        => ['boolean'],
            'has_backpack_name_field' => ['boolean'],
            'notes'                   => ['nullable', 'string'],
            'description'             => ['nullable', 'string'],
            'wholesale_price'         => ['nullable', 'numeric', 'min:0'],
            'sort_order'              => ['nullable', 'integer'],
        ]);

        $validated['has_name_field'] = $request->boolean('has_name_field');
        $validated['has_number_field'] = $request->boolean('has_number_field');
        $validated['has_backpack_name_field'] = $request->boolean('has_backpack_name_field');

        $cleanComponentIds = [];
        if (is_array($request->input('component_design_ids'))) {
            foreach ($request->input('component_design_ids') as $tKey => $compId) {
                if (in_array($tKey, $validated['types'], true) && !empty($compId) && (int) $compId !== (int) $design->id) {
                    $cleanComponentIds[$tKey] = (int) $compId;
                }
            }
        }
        $validated['component_design_ids'] = !empty($cleanComponentIds) ? $cleanComponentIds : null;

        $existingPaths = is_array($design->image_paths) ? $design->image_paths : [];

        // If no image paths exist but a legacy image_url exists, migrate it
        if (empty($existingPaths) && !empty($design->image_url)) {
            $existingPaths[] = $design->image_url;
        }

        // Handle explicit reordering from frontend
        if ($request->has('existing_images') && is_array($request->existing_images)) {
            // Keep only paths that were originally part of the design to prevent spoofing
            $reordered = [];
            foreach ($request->existing_images as $path) {
                if (in_array($path, $existingPaths)) {
                    $reordered[] = $path;
                }
            }
            $existingPaths = $reordered;
        }

        // Handle image removals
        if ($request->has('remove_images') && is_array($request->remove_images)) {
            foreach ($request->remove_images as $pathToRemoveRaw) {
                if (($key = array_search($pathToRemoveRaw, $existingPaths)) !== false) {
                    $pathToRemove = str_replace('/storage/', '', $pathToRemoveRaw);
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($pathToRemove);
                    unset($existingPaths[$key]);
                }
            }
            $existingPaths = array_values($existingPaths); // re-index
        }

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = \App\Services\ImageOptimizer::optimize($image, 'designs');
                $existingPaths[] = '/storage/' . $path;
            }
        }
        
        $validated['image_paths'] = array_values($existingPaths);
        $validated['image_url'] = null;
        $validated['type'] = null;

        // If the collection changed, automatically place it at the end of the new collection's sequence
        if (array_key_exists('design_collection_id', $validated) && $design->design_collection_id != $validated['design_collection_id']) {
            if ($validated['design_collection_id']) {
                $validated['sort_order'] = (DesignCatalog::where('design_collection_id', $validated['design_collection_id'])->max('sort_order') ?? 0) + 1;
            } else {
                $validated['sort_order'] = (DesignCatalog::whereNull('design_collection_id')->max('sort_order') ?? 0) + 1;
            }
        }

        $design->update($validated);

        // Keep existing store items in sync when base design details change.
        $affectedStoreItems = StoreItem::where('design_catalog_id', $design->id)->get(['id', 'team_store_id', 'name']);

        $syncData = [
            'name' => $validated['name'],
            'types' => $validated['types'],
            'component_design_ids' => $validated['component_design_ids'],
            'wholesale_price' => $validated['wholesale_price'] ?? null,
        ];
        
        if (isset($validated['image_paths'])) {
            $syncData['image_paths'] = $validated['image_paths'];
            $syncData['image_url'] = null;
        }

        StoreItem::where('design_catalog_id', $design->id)->update($syncData);

        // If the design name or checked garment types changed, keep existing orders' items_json
        // in sync so renaming or editing package pieces never leaves stale/missing pieces on orders.
        $nameChanged = trim((string) $oldDesignName) !== trim((string) $validated['name']);
        $oldTypesSorted = array_values(array_unique($oldDesignTypes));
        $newTypesSorted = array_values(array_unique($validated['types']));
        sort($oldTypesSorted);
        sort($newTypesSorted);
        $typesChanged = $oldTypesSorted !== $newTypesSorted;

        if ($nameChanged || $typesChanged) {
            $storeItemIdsByStore = [];
            $matchNamesByStore = [];
            foreach ($affectedStoreItems as $asi) {
                $storeItemIdsByStore[$asi->team_store_id][(int) $asi->id] = true;
                $matchNamesByStore[$asi->team_store_id][strtolower(trim((string) $asi->name))] = true;
                $matchNamesByStore[$asi->team_store_id][strtolower(trim((string) $oldDesignName))] = true;
                $matchNamesByStore[$asi->team_store_id][strtolower(trim((string) $validated['name']))] = true;
            }

            if (!empty($storeItemIdsByStore)) {
                $storeOrders = ParentOrder::whereIn('team_store_id', array_keys($storeItemIdsByStore))->get();
                foreach ($storeOrders as $ord) {
                    if (!is_array($ord->items_json)) {
                        continue;
                    }
                    $sId = (int) $ord->team_store_id;
                    $changed = false;
                    $items = $ord->items_json;
                    foreach ($items as $idx => $it) {
                        $itId = isset($it['id']) ? (int) $it['id'] : 0;
                        $itNameLower = strtolower(trim((string) ($it['name'] ?? '')));
                        if (isset($storeItemIdsByStore[$sId][$itId]) || ($itNameLower !== '' && isset($matchNamesByStore[$sId][$itNameLower]))) {
                            if ($nameChanged) {
                                $items[$idx]['name'] = $validated['name'];
                                $changed = true;
                            }
                            if ($typesChanged && empty($it['components'])) {
                                $items[$idx]['types'] = $validated['types'];
                                $items[$idx]['sizes'] = \App\Services\ManufacturerExcelExportService::reconcileItemSizesToTypes(
                                    is_array($it['sizes'] ?? null) ? $it['sizes'] : [],
                                    $validated['types'],
                                    !empty($it['size']) ? (string) $it['size'] : null
                                );
                                $changed = true;
                            }
                        }
                    }
                    if ($changed) {
                        $ord->update(['items_json' => $items]);
                    }
                }
            }
        }

        if ($request->wantsJson() || $request->ajax()) {
            $design->refresh();
            return response()->json([
                'success' => true,
                'message' => "Design \"{$design->name}\" updated.",
                'design'  => [
                    'id'                   => $design->id,
                    'name'                 => $design->name,
                    'sport'                => $design->sport,
                    'type_label'           => $design->type_label,
                    'category'             => $design->category,
                    'category_label'       => $design->category_label,
                    'types'                => $design->types ?? [],
                    'component_design_ids' => $design->component_design_ids ?? [],
                    'wholesale_price'      => $design->wholesale_price,
                    'sort_order'           => $design->sort_order,
                    'image_paths'          => $design->image_paths ?? [],
                    'image_url'            => $design->image_url,
                ],
            ]);
        }

        if ($request->filled('return_to')) {
            return redirect($request->input('return_to'))
                ->with('success', "Design \"{$design->name}\" updated.");
        }

        if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isSalesRep() && !\Illuminate\Support\Facades\Auth::user()->isAdmin()) {
            return redirect()->route('rep.dashboard', ['tab' => 'catalog'])
                ->with('success', "Design \"{$design->name}\" updated.");
        }

        return redirect()->back()
            ->with('success', "Design \"{$design->name}\" updated.");
    }

    public function bulkSortDesigns(Request $request)
    {
        \Log::info('Designs bulkSortDesigns requested data: ' . json_encode($request->all()));

        $request->validate([
            'designs' => ['required', 'array'],
            'designs.*.sort_order' => ['nullable', 'numeric'],
        ]);

        foreach ($request->designs as $designId => $data) {
            $design = \App\Models\DesignCatalog::find($designId);
            if ($design) {
                $sortOrder = isset($data['sort_order']) && $data['sort_order'] !== '' ? $data['sort_order'] : 0;
                $design->update(['sort_order' => $sortOrder]);
            }
        }

        if ($request->filled('return_to')) {
            return redirect($request->input('return_to'))
                ->with('success', "Design catalog sort orders updated.");
        }

        return redirect()->back()
            ->with('success', "Design catalog sort orders updated.");
    }

    public function bulkAssignDesigns(Request $request)
    {
        $request->validate([
            'coach_id' => ['required', 'exists:users,id'],
            'design_ids' => ['required', 'array'],
            'design_ids.*' => ['required', 'exists:design_catalog,id'],
        ]);

        $coach = User::where('role', 'coach')->findOrFail($request->coach_id);

        $coach->designCatalog()->syncWithoutDetaching($request->design_ids);

        if ($request->filled('return_to')) {
            return redirect($request->input('return_to'))
                ->with('success', count($request->design_ids) . " designs successfully assigned to {$coach->first_name} {$coach->last_name}'s profile!");
        }

        if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isSalesRep() && !\Illuminate\Support\Facades\Auth::user()->isAdmin()) {
            return redirect()->route('rep.dashboard', ['tab' => 'catalog'])
                ->with('success', count($request->design_ids) . " designs successfully assigned to {$coach->first_name} {$coach->last_name}'s profile!");
        }

        return redirect()->back()
            ->with('success', count($request->design_ids) . " designs successfully assigned to {$coach->first_name} {$coach->last_name}'s profile!");
    }

    public function bulkDeleteDesigns(Request $request)
    {
        $request->validate([
            'design_ids'   => ['required', 'array'],
            'design_ids.*' => ['required', 'exists:design_catalog,id'],
        ]);

        $designs = DesignCatalog::whereIn('id', $request->design_ids)->get();
        $count = 0;

        foreach ($designs as $design) {
            // Delete associated images
            if (!empty($design->image_paths) && is_array($design->image_paths)) {
                foreach ($design->image_paths as $path) {
                    $pathToRemove = str_replace('/storage/', '', $path);
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($pathToRemove);
                }
            } elseif (!empty($design->image_url)) {
                $pathToRemove = str_replace('/storage/', '', $design->image_url);
                \Illuminate\Support\Facades\Storage::disk('public')->delete($pathToRemove);
            }

            // Delete associated store items so they are removed from all coach stores
            \App\Models\StoreItem::where('design_catalog_id', $design->id)->delete();

            // Detach from coaches pivot table
            $design->coaches()->detach();

            $design->delete();
            $count++;
        }

        if ($request->filled('return_to')) {
            return redirect($request->input('return_to'))
                ->with('success', "{$count} " . \Illuminate\Support\Str::plural('design', $count) . " successfully deleted from catalog.");
        }

        if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isSalesRep() && !\Illuminate\Support\Facades\Auth::user()->isAdmin()) {
            return redirect()->route('rep.dashboard', ['tab' => 'catalog'])
                ->with('success', "{$count} " . \Illuminate\Support\Str::plural('design', $count) . " successfully deleted from catalog.");
        }

        return redirect()->back()
            ->with('success', "{$count} " . \Illuminate\Support\Str::plural('design', $count) . " successfully deleted from catalog.");
    }

    public function bulkUpdateDesignCollections(Request $request)
    {
        $request->validate([
            'collections' => ['required', 'array'],
            'collections.*.sort_order' => ['required', 'integer'],
        ]);

        foreach ($request->collections as $collectionId => $data) {
            $collection = \App\Models\DesignCollection::find($collectionId);
            if ($collection) {
                $collection->update(['sort_order' => $data['sort_order']]);
            }
        }

        return redirect()->back()
            ->with('success', "Design collections sort orders updated.");
    }

    public function bulkSortLandingCollections(Request $request)
    {
        $request->validate([
            'collections' => ['required', 'array'],
            'collections.*.sort_order' => ['required', 'integer'],
        ]);

        foreach ($request->collections as $collectionId => $data) {
            $collection = \App\Models\LandingCollection::find($collectionId);
            if ($collection) {
                $collection->update(['sort_order' => $data['sort_order']]);
            }
        }

        return redirect()->route('admin.dashboard')
            ->with('success', "Landing collections sort orders updated.");
    }

    public function bulkSortTestimonials(Request $request)
    {
        $request->validate([
            'testimonials' => ['required', 'array'],
            'testimonials.*.sort_order' => ['required', 'integer'],
        ]);

        foreach ($request->testimonials as $testimonialId => $data) {
            $testimonial = \App\Models\Testimonial::find($testimonialId);
            if ($testimonial) {
                $testimonial->update(['sort_order' => $data['sort_order']]);
            }
        }

        return redirect()->route('admin.dashboard')
            ->with('success', "Testimonials sort orders updated.");
    }

    // ─── DESIGN COLLECTION MANAGEMENT ───────────────────────────────────────────

    public function createDesignCollection(Request $request)
    {
        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'image'      => ['nullable', 'image', 'max:10240'],
            'sort_order' => ['nullable', 'integer'],
            'sports'     => ['nullable', 'array'],
            'sports.*'   => ['string'],
        ]);

        if ($request->hasFile('image')) {
            $path = \App\Services\ImageOptimizer::optimize($request->file('image'), 'collections');
            $validated['image_path'] = '/storage/' . $path;
        }

        if (!isset($validated['sort_order'])) {
            $validated['sort_order'] = 0;
        }

        $validated['sports'] = $request->input('sports', []);

        \App\Models\DesignCollection::create($validated);

        if ($request->filled('return_to')) {
            return redirect($request->input('return_to'))
                ->with('success', "Collection \"{$validated['name']}\" added.");
        }

        if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isSalesRep() && !\Illuminate\Support\Facades\Auth::user()->isAdmin()) {
            return redirect()->route('rep.dashboard', ['tab' => 'catalog'])
                ->with('success', "Collection \"{$validated['name']}\" added.");
        }

        return redirect()->route('admin.dashboard', ['tab' => 'catalog'])
            ->with('success', "Collection \"{$validated['name']}\" added.");
    }

    public function updateDesignCollection(Request $request, \App\Models\DesignCollection $collection)
    {
        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'image'      => ['nullable', 'image', 'max:10240'],
            'sort_order' => ['required', 'integer'],
            'sports'     => ['nullable', 'array'],
            'sports.*'   => ['string'],
        ]);

        if ($request->hasFile('image')) {
            // Delete old
            if ($collection->image_path) {
                $pathToRemove = str_replace('/storage/', '', $collection->image_path);
                \Illuminate\Support\Facades\Storage::disk('public')->delete($pathToRemove);
            }
            $path = \App\Services\ImageOptimizer::optimize($request->file('image'), 'collections');
            $validated['image_path'] = '/storage/' . $path;
        }

        $validated['sports'] = $request->input('sports', []);

        $collection->update($validated);

        if ($request->filled('return_to')) {
            return redirect($request->input('return_to'))
                ->with('success', "Collection \"{$validated['name']}\" updated.");
        }

        if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isSalesRep() && !\Illuminate\Support\Facades\Auth::user()->isAdmin()) {
            return redirect()->route('rep.dashboard', ['tab' => 'catalog'])
                ->with('success', "Collection \"{$validated['name']}\" updated.");
        }

        return redirect()->back()
            ->with('success', "Collection \"{$validated['name']}\" updated.");
    }

    public function deleteDesignCollection(Request $request, \App\Models\DesignCollection $collection)
    {
        if ($collection->image_path) {
            $pathToRemove = str_replace('/storage/', '', $collection->image_path);
            \Illuminate\Support\Facades\Storage::disk('public')->delete($pathToRemove);
        }

        // Associated designs will have their design_collection_id set to null automatically due to nullOnDelete constraint.
        $collection->delete();

        if ($request->filled('return_to')) {
            return redirect($request->input('return_to'))
                ->with('success', "Collection removed.");
        }

        if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isSalesRep() && !\Illuminate\Support\Facades\Auth::user()->isAdmin()) {
            return redirect()->route('rep.dashboard', ['tab' => 'catalog'])
                ->with('success', "Collection removed.");
        }

        return redirect()->back()
            ->with('success', "Collection removed.");
    }

    public function manageCollection(\App\Models\DesignCollection $collection)
    {
        $collection->load(['designs' => function($q) {
            $q->orderBy('sort_order', 'asc')->orderBy('id', 'asc');
        }]);

        // Auto-heal sort orders if they are not sequential starting from 1
        $needsHeal = false;
        foreach ($collection->designs as $index => $design) {
            if ($design->sort_order !== $index + 1) {
                $needsHeal = true;
                break;
            }
        }
        
        if ($needsHeal) {
            foreach ($collection->designs as $index => $design) {
                $design->update(['sort_order' => $index + 1]);
                $design->sort_order = $index + 1;
            }
        }

        // Get designs that are NOT in this collection to show in the "Add Design" dropdown
        $availableDesigns = \App\Models\DesignCatalog::where('design_collection_id', '!=', $collection->id)
            ->orWhereNull('design_collection_id')
            ->orderBy('name')
            ->get();

        return view('admin.design_collection_manage', compact('collection', 'availableDesigns'));
    }

    public function addDesignToCollection(Request $request, \App\Models\DesignCollection $collection)
    {
        $request->validate([
            'design_catalog_id' => ['required', 'exists:design_catalog,id'],
        ]);

        $design = \App\Models\DesignCatalog::findOrFail($request->design_catalog_id);
        
        // Auto sort order logic
        $maxSort = $collection->designs()->max('sort_order') ?? 0;

        $design->update([
            'design_collection_id' => $collection->id,
            'sort_order' => $maxSort + 1,
        ]);

        return redirect()->route('admin.design-collection.manage', $collection)
            ->with('success', "Design \"{$design->name}\" added to collection.");
    }

    public function removeDesignFromCollection(Request $request, \App\Models\DesignCollection $collection, \App\Models\DesignCatalog $design)
    {
        if ($design->design_collection_id == $collection->id) {
            $design->update(['design_collection_id' => null]);
            return redirect()->route('admin.design-collection.manage', $collection)
                ->with('success', "Design \"{$design->name}\" removed from collection.");
        }

        return redirect()->route('admin.design-collection.manage', $collection)
            ->with('error', "Design does not belong to this collection.");
    }

    public function updateCollectionDesignsSort(Request $request, \App\Models\DesignCollection $collection)
    {
        $request->validate([
            'designs' => ['required', 'array'],
            'designs.*.id' => ['required', 'exists:design_catalog,id'],
            'designs.*.sort_order' => ['required', 'integer'],
        ]);

        foreach ($request->designs as $designData) {
            $design = \App\Models\DesignCatalog::find($designData['id']);
            if ($design && $design->design_collection_id == $collection->id) {
                $design->update(['sort_order' => $designData['sort_order']]);
            }
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Collection sort order updated.']);
        }

        return redirect()->route('admin.design-collection.manage', $collection)
            ->with('success', "Collection sort order updated.");
    }

    public function assignDesign(Request $request, User $coach)
    {
        $request->validate([
            'design_catalog_id' => ['required', 'exists:design_catalog,id'],
        ]);

        $coach->designCatalog()->syncWithoutDetaching([$request->design_catalog_id]);

        return redirect()->route('admin.coach.edit', $coach)
            ->with('success', 'Design assigned to coach successfully.');
    }

    public function removeDesign(Request $request, User $coach, DesignCatalog $design)
    {
        $coach->designCatalog()->detach($design->id);
        return redirect()->route('admin.coach.edit', $coach)
            ->with('success', 'Design removed from coach.');
    }

    public function assignToCoachProfile(Request $request, DesignCatalog $design)
    {
        $request->validate([
            'coach_id' => 'required|exists:users,id'
        ]);

        $coach = User::where('role', 'coach')->findOrFail($request->coach_id);

        // Ensure coach has access to the design
        if (!$coach->designCatalog()->where('design_catalog_id', $design->id)->exists()) {
            $coach->designCatalog()->attach($design->id);
            return back()->with('success', "{$design->name} was successfully assigned to {$coach->first_name} {$coach->last_name}'s profile!");
        }

        return back()->with('error', "{$design->name} is already assigned to {$coach->first_name} {$coach->last_name}.");
    }

    // ─── STORE MANAGEMENT ────────────────────────────────────────────────────────

    public function approveStore(Request $request, TeamStore $store)
    {
        // When a new club is approved, default to Cash Collection ('in_house')
        // unless admin explicitly specifies otherwise or moves it to Online pay.
        $mode = $request->input('payment_mode', 'in_house');
        if (!in_array($mode, ['in_house', 'online', 'check'], true)) {
            $mode = 'in_house';
        }

        $store->update([
            'status'       => 'approved',
            'payment_mode' => $mode,
        ]);

        if ($mode === 'online') {
            $store->parentOrders()->where(function($q) {
                $q->whereNull('payment_status')
                  ->orWhere('payment_status', 'not_applicable');
            })->update(['payment_status' => 'pending']);
        } else {
            $store->parentOrders()
                  ->where('payment_status', 'pending')
                  ->where('status', '!=', 'Pending Payment')
                  ->update([
                      'payment_status' => 'not_applicable',
                      'status'         => 'Submitted',
                  ]);
        }

        $store->user->notify(new \App\Notifications\StoreApproved($store));

        $label = match($mode) {
            'online' => 'Online Credit Card Payment (Stripe)',
            'check'  => 'Pay by Check (Waived)',
            default  => 'Cash Collection',
        };

        return redirect()->route('admin.dashboard')
            ->with('success', "Store \"{$store->name}\" has been approved with {$label}.");
    }

    public function declineStore(TeamStore $store)
    {
        $store->update(['status' => 'declined']);
        return redirect()->route('admin.dashboard')
            ->with('success', "Store \"{$store->name}\" has been declined.");
    }

    public function createCampaignStore(Request $request)
    {
        $request->validate([
            'name'         => 'required|string|max:255',
            'description'  => 'nullable|string|max:1000',
            'order_deadline' => 'nullable|date',
        ]);

        $user = $request->user();

        $deadline = null;
        if ($request->filled('order_deadline')) {
            $deadline = \Carbon\Carbon::parse($request->order_deadline, 'America/New_York')->setTime(23, 59, 59);
        }

        $store = TeamStore::create([
            'user_id'      => $user->id,
            'name'         => $request->name,
            'description'  => $request->description,
            'slug'         => Str::slug($request->name) . '-' . strtolower(Str::random(6)),
            'logo_path'    => $user->logo_path,
            'package_type' => 'individual', // Admins usually sell individually for campaigns
            'status'       => 'approved', // Auto-approved since admin created it
            'payment_mode' => 'in_house', // Default to Cash Collection
            'pricing_approved' => true,   // Auto-approved
            'order_deadline' => $deadline,
        ]);

        return redirect()->route('admin.store.edit', $store)
            ->with('success', 'Campaign Store created successfully. You can now assign designs to it.');
    }

    public function updateStoresSortOrder(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|exists:team_stores,id',
            'items.*.order' => 'nullable|integer',
        ]);

        foreach ($validated['items'] as $item) {
            $order = isset($item['order']) ? (int)$item['order'] : 0;
            TeamStore::where('id', $item['id'])->update(['sort_order' => $order]);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('admin.dashboard')->with('success', 'Stores sort order updated successfully.');
    }

    public function archiveStore(TeamStore $store)
    {
        $store->update(['is_archived' => true]);
        return back()->with('success', "Store \"{$store->name}\" has been archived.");
    }

    public function unarchiveStore(TeamStore $store)
    {
        $store->update(['is_archived' => false]);
        return back()->with('success', "Store \"{$store->name}\" has been unarchived.");
    }

    public function deleteArchivedStore(TeamStore $store)
    {
        if (! $store->is_archived) {
            return back()->with('error', 'Only archived stores can be permanently deleted from the archive.');
        }

        $storeName = $store->name;
        $store->delete();

        return back()->with('success', "Archived store \"{$storeName}\" has been deleted.");
    }

    public function editStore(Request $request, TeamStore $store)
    {
        $this->authorizeStoreAccess($store);

        $store->load(['user', 'items', 'parentOrders' => function($q) {
            $q->where('is_archived', false)->where('status', '!=', 'Pending Payment')->orderByDesc('created_at');
        }]);

        $allStoreOrders = $store->parentOrders;

        $storeBatches = $allStoreOrders
            ->whereNotNull('batch_id')
            ->groupBy('batch_id')
            ->map(function ($orders, $batchId) {
                $submittedAt = $orders->max(fn($o) => $o->submitted_at ?? $o->paid_at ?? $o->created_at);
                $itemsCount = $orders->sum(fn($o) => collect(is_array($o->items_json) ? $o->items_json : [])->sum(fn($i) => $i['qty'] ?? 1));
                return (object) [
                    'batch_id'     => $batchId,
                    'count'        => $orders->count(),
                    'items_count'  => $itemsCount,
                    'submitted_at' => $submittedAt,
                    'status'       => $orders->first()?->status ?? 'Submitted to Admin',
                ];
            })
            ->sortByDesc(fn($b) => $b->submitted_at ? $b->submitted_at->timestamp : 0)
            ->values();

        $selectedBatchIds = $this->extractRequestedBatchIds($request);
        $selectedBatchId = count($selectedBatchIds) === 1 ? $selectedBatchIds[0] : null;
        $activeBatch = null;

        if (!empty($selectedBatchIds)) {
            $displayedOrders = $this->filterOrdersByBatchIds($allStoreOrders, $selectedBatchIds);
            if ($displayedOrders->isEmpty()) {
                $selectedBatchIds = [];
                $selectedBatchId = null;
                $displayedOrders = $allStoreOrders;
            } elseif (count($selectedBatchIds) === 1 && $selectedBatchId !== 'unbatched') {
                $activeBatch = $storeBatches->firstWhere('batch_id', $selectedBatchId);
            }
        } else {
            $displayedOrders = $allStoreOrders;
        }

        $store->setRelation('parentOrders', $displayedOrders);

        $financials = \App\Models\ParentOrder::calculateBatchFinancials($displayedOrders, $store);
        $allDesigns = \App\Models\DesignCatalog::orderBy('sort_order', 'asc')->get();

        return view('admin.store_edit', compact(
            'store',
            'financials',
            'allDesigns',
            'allStoreOrders',
            'storeBatches',
            'selectedBatchId',
            'selectedBatchIds',
            'activeBatch'
        ));
    }

    public function updateStore(Request $request, TeamStore $store)
    {
        $this->authorizeStoreAccess($store);

        $validated = $request->validate([
            'name'         => ['required', 'string', 'max:255'],
            'sport'        => ['nullable', 'string', 'max:100'],
            'description'  => ['nullable', 'string'],
            'package_type' => ['nullable', 'in:package_a,package_b,package_c,individual'],
            'order_deadline' => ['nullable', 'date'],
            'order_deadline_time' => ['nullable', 'string'],
            'status'       => ['required', 'in:pending,approved,submitted_to_admin,declined'],
            'pricing_approved' => ['boolean'],
            'is_tax_exempt'    => ['boolean'],
            'payment_mode'     => ['required', 'in:in_house,online,check'],
            'shipping_address' => ['nullable', 'string', 'max:1000'],
            'deposit_amount'   => ['nullable', 'numeric', 'min:0'],
            'deposit_apply_to' => ['nullable', 'in:both,direct,store'],
            'deposit_applied'  => ['nullable', 'boolean'],
            'deposit_notes'    => ['nullable', 'string', 'max:500'],
        ]);

        $validated['pricing_approved'] = $request->boolean('pricing_approved');
        $validated['is_tax_exempt'] = $request->boolean('is_tax_exempt');

        if ($request->has('deposit_amount')) {
            $validated['deposit_amount'] = round((float) ($request->input('deposit_amount') ?: 0), 2);
            $validated['deposit_apply_to'] = $request->input('deposit_apply_to', 'both');
            $validated['deposit_applied'] = $request->boolean('deposit_applied');
            $validated['deposit_notes'] = $request->input('deposit_notes');
            if (!$validated['deposit_applied']) {
                $validated['deposit_applied_at'] = null;
                $validated['deposit_applied_batch_id'] = null;
            } elseif (!$store->deposit_applied) {
                $validated['deposit_applied_at'] = now();
            }
        }

        $previousDeadline = $store->order_deadline;
        if ($request->filled('order_deadline')) {
            $deadlineTime = $request->input('order_deadline_time', '23:59');
            $hour = ($deadlineTime === '23:59' || $deadlineTime === '23:59:59') ? 23 : 0;
            $min = ($deadlineTime === '23:59' || $deadlineTime === '23:59:59') ? 59 : 0;
            $sec = ($deadlineTime === '23:59' || $deadlineTime === '23:59:59') ? 59 : 0;

            $validated['order_deadline'] = \Carbon\Carbon::parse($request->order_deadline, 'America/New_York')
                ->setTime($hour, $min, $sec);
        } else {
            $validated['order_deadline'] = null;
        }
        unset($validated['order_deadline_time']);

        // If a finalized store has no active finalized batches left (e.g. its batch was archived)
        // and the admin extends the deadline into the future without manually changing the status dropdown,
        // automatically reopen the store so parents can place orders.
        if (
            $store->status === 'submitted_to_admin'
            && $validated['status'] === 'submitted_to_admin'
            && $validated['order_deadline']
            && $validated['order_deadline']->isFuture()
            && (!$previousDeadline || !$previousDeadline->equalTo($validated['order_deadline']))
        ) {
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
                $validated['status'] = 'approved';
            }
        }

        $store->update($validated);

        if ($request->has('deposit_amount') && $store->user) {
            $store->user->update([
                'deposit_amount'           => $store->deposit_amount,
                'deposit_apply_to'         => $store->deposit_apply_to,
                'deposit_applied'          => $store->deposit_applied,
                'deposit_applied_at'       => $store->deposit_applied_at,
                'deposit_applied_batch_id' => $store->deposit_applied_batch_id,
                'deposit_notes'            => $store->deposit_notes,
            ]);
        }

        // Synchronize unpaid orders with the store's tax exemption and payment mode
        $isTaxExempt = $store->isTaxExempt();
        $taxRate = $isTaxExempt ? 0.00 : (float) config('services.stripe.tax_rate', 0.075);
        $feePercent = (float) config('services.stripe.fee_percent', 0.029);
        $feeFixed = (float) config('services.stripe.fee_fixed', 0.30);

        $unpaidOrders = $store->parentOrders()->where(function($q) {
            $q->whereNull('payment_status')
              ->orWhereIn('payment_status', ['pending', 'not_applicable']);
        })->get();

        // Check if these orders belong to a shared Master Order Stripe checkout session
        $hasMasterStripeSession = $unpaidOrders->isNotEmpty()
            && $store->isInHousePayment()
            && $unpaidOrders->every(fn($o) => !empty($o->stripe_session_id));

        if ($hasMasterStripeSession) {
            $wholesaleSubtotal = 0.0;
            $orderWholesaleMap = [];
            foreach ($unpaidOrders as $unpaidOrder) {
                $orderMfg = $unpaidOrder->getEffectiveManufacturingCost($store);
                $orderWholesaleMap[$unpaidOrder->id] = round($orderMfg, 2);
                $wholesaleSubtotal += $orderMfg;
            }
            $wholesaleSubtotal = round($wholesaleSubtotal, 2);
            $batchTaxAmount = $isTaxExempt ? 0.00 : round($wholesaleSubtotal * $taxRate, 2);
            $preFeeTotal = $wholesaleSubtotal + $batchTaxAmount;
            $batchGrandTotal = $preFeeTotal > 0 ? round(($preFeeTotal + $feeFixed) / (1 - $feePercent), 2) : 0.00;
            $batchFeeAmount = max(0.00, round($batchGrandTotal - $preFeeTotal, 2));

            $runningTax = 0.0;
            $runningFee = 0.0;
            $runningTotal = 0.0;
            $orderCount = $unpaidOrders->count();
            $idx = 0;

            foreach ($unpaidOrders as $unpaidOrder) {
                $idx++;
                $subtotal = $unpaidOrder->getCalculatedSubtotal($store);
                $orderMfg = $orderWholesaleMap[$unpaidOrder->id] ?? 0.0;
                $ratio = $wholesaleSubtotal > 0 ? ($orderMfg / $wholesaleSubtotal) : (1 / $orderCount);

                if ($idx === $orderCount) {
                    $orderTax = round($batchTaxAmount - $runningTax, 2);
                    $orderFee = round($batchFeeAmount - $runningFee, 2);
                    $orderTotalPaid = round($batchGrandTotal - $runningTotal, 2);
                } else {
                    $orderTax = $isTaxExempt ? 0.00 : round($wholesaleSubtotal > 0 ? ($batchTaxAmount * $ratio) : 0, 2);
                    $orderFee = round($batchFeeAmount * $ratio, 2);
                    $orderTotalPaid = round($orderMfg + $orderTax + $orderFee, 2);
                    $runningTax += $orderTax;
                    $runningFee += $orderFee;
                    $runningTotal += $orderTotalPaid;
                }

                $unpaidOrder->update([
                    'subtotal'       => $subtotal,
                    'tax_amount'     => $orderTax,
                    'fee_amount'     => $orderFee,
                    'total_paid'     => $orderTotalPaid,
                    'payment_status' => $validated['payment_mode'] === 'online' ? 'pending' : 'not_applicable',
                ]);
            }
        } else {
            foreach ($unpaidOrders as $unpaidOrder) {
                $subtotal = $unpaidOrder->getCalculatedSubtotal($store);
                $taxAmount = $isTaxExempt ? 0.00 : round($subtotal * $taxRate, 2);
                if ($subtotal > 0 && (!$store->isCheckPayment() || $unpaidOrder->isOnlineOrder())) {
                    $preFee = $subtotal + $taxAmount;
                    $grandTotal = round(($preFee + $feeFixed) / (1 - $feePercent), 2);
                    $feeAmount = round($grandTotal - $preFee, 2);
                } else {
                    $feeAmount = 0.00;
                    $grandTotal = $subtotal + $taxAmount;
                }

                $unpaidOrder->update([
                    'subtotal'       => $subtotal,
                    'tax_amount'     => $taxAmount,
                    'fee_amount'     => $feeAmount,
                    'total_paid'     => $validated['payment_mode'] === 'online' ? 0.00 : $grandTotal,
                    'payment_status' => $validated['payment_mode'] === 'online' ? 'pending' : 'not_applicable',
                ]);
            }
        }

        $redirectParams = ['store' => $store];
        if ($request->filled('return_to')) {
            $redirectParams['return_to'] = $request->input('return_to');
        }

        return redirect()->route('admin.store.edit', $redirectParams)
            ->with('success', "Store \"{$store->name}\" has been updated.");
    }

    public function updateStorePaymentMode(Request $request, TeamStore $store)
    {
        $this->authorizeStoreAccess($store);

        $validated = $request->validate([
            'payment_mode' => ['required', 'in:in_house,online,check'],
        ]);

        $store->update(['payment_mode' => $validated['payment_mode']]);

        if ($validated['payment_mode'] === 'online') {
            $store->parentOrders()->where(function($q) {
                $q->whereNull('payment_status')
                  ->orWhere('payment_status', 'not_applicable');
            })->update(['payment_status' => 'pending']);
        } else {
            $store->parentOrders()
                  ->where('payment_status', 'pending')
                  ->where('status', '!=', 'Pending Payment')
                  ->update([
                      'payment_status' => 'not_applicable',
                      'status'         => 'Submitted',
                  ]);
        }

        $label = match($validated['payment_mode']) {
            'online' => 'Online Credit Card Payment',
            'check'  => 'Pay by Check (Waived)',
            default  => 'Cash Collection (In-House)',
        };

        if ($request->wantsJson() || $request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success' => true,
                'message' => "Store \"{$store->name}\" payment mode updated to: {$label}.",
                'payment_mode' => $validated['payment_mode'],
                'label' => $label,
            ]);
        }

        return back()->with('success', "Store \"{$store->name}\" payment mode updated to: {$label}.");
    }

    public function bulkUpdateStorePaymentMode(Request $request)
    {
        $validated = $request->validate([
            'store_ids' => ['required', 'array'],
            'store_ids.*' => ['required', 'exists:team_stores,id'],
            'payment_mode' => ['required', 'in:in_house,online,check'],
        ]);

        $mode = $validated['payment_mode'];
        $stores = TeamStore::whereIn('id', $validated['store_ids'])->get();

        foreach ($stores as $store) {
            $store->update(['payment_mode' => $mode]);

            if ($mode === 'online') {
                $store->parentOrders()->where(function($q) {
                    $q->whereNull('payment_status')
                      ->orWhere('payment_status', 'not_applicable');
                })->update(['payment_status' => 'pending']);
            } else {
                $store->parentOrders()
                      ->where('payment_status', 'pending')
                      ->where('status', '!=', 'Pending Payment')
                      ->update([
                          'payment_status' => 'not_applicable',
                          'status'         => 'Submitted',
                      ]);
            }
        }

        $label = match($mode) {
            'online' => 'Online Credit Card Payment (Stripe)',
            'check'  => 'Pay by Check (Waived)',
            default  => 'Cash Collection (In-House)',
        };

        $count = $stores->count();

        if ($request->wantsJson() || $request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success' => true,
                'count' => $count,
                'payment_mode' => $mode,
                'label' => $label,
                'message' => "Successfully updated {$count} store(s) to {$label}.",
            ]);
        }

        return back()->with('success', "Successfully updated {$count} store(s) to {$label}.");
    }

    public function updateStorePricing(Request $request, TeamStore $store)
    {
        $this->authorizeStoreAccess($store);

        $request->validate([
            'items' => ['required', 'array'],
            'items.*.name' => ['nullable', 'string', 'max:255'],
            'items.*.wholesale_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.retail_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.sort_order' => ['nullable', 'integer'],
        ]);

        $renamedStoreItems = [];

        foreach ($request->items as $itemId => $data) {
            $storeItem = $store->items()->find($itemId);
            if ($storeItem) {
                $oldItemName = (string) $storeItem->name;
                $updateData = [];

                if (array_key_exists('name', $data) && $data['name'] !== null && trim($data['name']) !== '') {
                    $updateData['name'] = trim($data['name']);
                }

                if (array_key_exists('wholesale_price', $data) && $data['wholesale_price'] !== null && $data['wholesale_price'] !== '') {
                    $updateData['wholesale_price'] = (float) $data['wholesale_price'];
                }

                if (array_key_exists('retail_price', $data) && $data['retail_price'] !== null && $data['retail_price'] !== '') {
                    $updateData['retail_price'] = (float) $data['retail_price'];
                }

                if (array_key_exists('sort_order', $data) && $data['sort_order'] !== null && $data['sort_order'] !== '') {
                    $updateData['sort_order'] = (int) $data['sort_order'];
                }

                if (!empty($updateData)) {
                    $storeItem->update($updateData);
                    if (isset($updateData['name']) && trim($oldItemName) !== $updateData['name']) {
                        $renamedStoreItems[(int) $storeItem->id] = [
                            'old_lower' => strtolower(trim($oldItemName)),
                            'new_name'  => $updateData['name'],
                        ];
                    }
                }
            }
        }

        // Keep existing store orders' items_json item name in sync when a store item is renamed
        if (!empty($renamedStoreItems)) {
            $storeOrders = $store->parentOrders()->get();
            foreach ($storeOrders as $ord) {
                if (!is_array($ord->items_json)) {
                    continue;
                }
                $changed = false;
                $items = $ord->items_json;
                foreach ($items as $idx => $it) {
                    $itId = isset($it['id']) ? (int) $it['id'] : 0;
                    $itNameLower = strtolower(trim((string) ($it['name'] ?? '')));
                    if (isset($renamedStoreItems[$itId])) {
                        $items[$idx]['name'] = $renamedStoreItems[$itId]['new_name'];
                        $changed = true;
                    } else {
                        foreach ($renamedStoreItems as $rInfo) {
                            if ($itNameLower !== '' && $itNameLower === $rInfo['old_lower']) {
                                $items[$idx]['name'] = $rInfo['new_name'];
                                $changed = true;
                                break;
                            }
                        }
                    }
                }
                if ($changed) {
                    $ord->update(['items_json' => $items]);
                }
            }
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Store items updated.']);
        }

        return redirect()->route('admin.store.edit', $store)
            ->with('success', 'Store item pricing updated.');
    }

    public function updateStoreItemsSort(Request $request, TeamStore $store)
    {
        $this->authorizeStoreAccess($store);

        $request->validate([
            'items' => ['required', 'array'],
            'items.*.sort_order' => ['required', 'integer'],
        ]);

        foreach ($request->items as $itemId => $data) {
            $storeItem = $store->items()->find($itemId);
            if ($storeItem && isset($data['sort_order'])) {
                $storeItem->update([
                    'sort_order' => (int) $data['sort_order'],
                ]);
            }
        }

        return response()->json(['success' => true, 'message' => 'Store items order saved.']);
    }

    public function attachPackageComponent(Request $request, TeamStore $store, StoreItem $package)
    {
        $this->authorizeStoreAccess($store);

        $request->validate([
            'component_id' => 'required|exists:store_items,id'
        ]);

        if ($package->team_store_id !== $store->id) {
            abort(403, 'Package does not belong to this store.');
        }

        $component = StoreItem::findOrFail($request->component_id);
        if ($component->team_store_id !== $store->id) {
            abort(403, 'Component does not belong to this store.');
        }

        // Check if already attached
        if (!$package->components()->where('component_id', $component->id)->exists()) {
            $package->components()->attach($component->id);
        }

        return redirect()->route('admin.store.edit', $store)
            ->with('success', "Added component to package.");
    }

    public function detachPackageComponent(Request $request, TeamStore $store, StoreItem $package, StoreItem $component)
    {
        $this->authorizeStoreAccess($store);

        if ($package->team_store_id !== $store->id) {
            abort(403, 'Package does not belong to this store.');
        }

        $package->components()->detach($component->id);

        return redirect()->route('admin.store.edit', $store)
            ->with('success', "Removed component from package.");
    }

    public function updatePackagePieceMapping(Request $request, TeamStore $store, StoreItem $package)
    {
        $this->authorizeStoreAccess($store);

        if ($package->team_store_id !== $store->id) {
            abort(403, 'Package does not belong to this store.');
        }

        $request->validate([
            'component_design_ids'   => ['nullable', 'array'],
            'component_design_ids.*' => ['nullable', 'integer', 'exists:design_catalog,id'],
        ]);

        $pkgTypes = is_array($package->types) ? $package->types : ($package->type ? [$package->type] : []);
        $allowedKeys = [];
        foreach ($pkgTypes as $pt) {
            $allowedKeys[] = (string) $pt;
            $allowedKeys[] = $pt . '__male';
            $allowedKeys[] = $pt . '__female';
        }
        $cleanComponentIds = [];
        if (is_array($request->input('component_design_ids'))) {
            foreach ($request->input('component_design_ids') as $tKey => $compId) {
                if (in_array((string) $tKey, $allowedKeys, true) && !empty($compId) && (int) $compId !== (int) $package->design_catalog_id) {
                    $cleanComponentIds[(string) $tKey] = (int) $compId;
                }
            }
        }

        $mappedValue = !empty($cleanComponentIds) ? $cleanComponentIds : null;
        $package->update(['component_design_ids' => $mappedValue]);

        if ($package->design_catalog_id) {
            DesignCatalog::where('id', $package->design_catalog_id)->update(['component_design_ids' => $mappedValue]);
            StoreItem::where('design_catalog_id', $package->design_catalog_id)->update(['component_design_ids' => $mappedValue]);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Saved piece mapping for \"{$package->name}\".",
                'component_design_ids' => $mappedValue ?? [],
            ]);
        }

        return redirect()->route('admin.store.edit', $store)
            ->with('success', "Saved piece mapping for \"{$package->name}\".");
    }

    public function reassignPackageGenderOrders(Request $request, TeamStore $store, StoreItem $package)
    {
        $this->authorizeStoreAccess($store);

        if ($package->team_store_id !== $store->id) {
            abort(403, 'Package does not belong to this store.');
        }

        $validated = $request->validate([
            'target_package_id' => ['required', 'integer', 'exists:store_items,id'],
            'gender_bucket'     => ['required', 'in:Male,Female'],
        ]);

        $targetPackage = StoreItem::where('team_store_id', $store->id)
            ->findOrFail((int) $validated['target_package_id']);

        if ($targetPackage->id === $package->id) {
            return redirect()->route('admin.store.edit', $store)
                ->with('error', 'Target package must be different from the source package.');
        }

        $targetBucket = $validated['gender_bucket'];
        $targetTypes = is_array($targetPackage->types) && !empty($targetPackage->types)
            ? $targetPackage->types
            : ($targetPackage->type ? [$targetPackage->type] : []);

        $orders = ParentOrder::where('team_store_id', $store->id)
            ->where('is_archived', false)
            ->where('status', '!=', 'Pending Payment')
            ->get();

        $updatedOrderCount = 0;
        $updatedItemCount = 0;

        foreach ($orders as $order) {
            if (!is_array($order->items_json) || empty($order->items_json)) {
                continue;
            }

            $items = $order->items_json;
            $changed = false;

            foreach ($items as $idx => $it) {
                $matchesSource = (isset($it['id']) && (int) $it['id'] === (int) $package->id)
                    || (!empty($it['name']) && strcasecmp(trim((string) $it['name']), trim((string) $package->name)) === 0);

                if (!$matchesSource) {
                    continue;
                }

                $itemGender = isset($it['gender']) && trim((string) $it['gender']) !== ''
                    ? $it['gender']
                    : ($order->gender ?? '');
                if (StoreItem::normalizeGenderBucket($itemGender) !== $targetBucket) {
                    continue;
                }

                $items[$idx]['id'] = $targetPackage->id;
                $items[$idx]['name'] = $targetPackage->name;
                if (!empty($targetTypes)) {
                    $items[$idx]['types'] = $targetTypes;

                    // Reconcile piece size keys strictly to the target package's current types
                    // (drops stale pieces from the old package and fills newly-required pieces)
                    if (!empty($items[$idx]['sizes']) && is_array($items[$idx]['sizes'])) {
                        $items[$idx]['sizes'] = \App\Services\ManufacturerExcelExportService::reconcileItemSizesToTypes(
                            $items[$idx]['sizes'],
                            $targetTypes,
                            !empty($items[$idx]['size']) ? (string) $items[$idx]['size'] : null
                        );
                    }
                }
                $changed = true;
                $updatedItemCount++;
            }

            if ($changed) {
                $order->update(['items_json' => $items]);
                $updatedOrderCount++;
            }
        }

        $msg = $updatedOrderCount > 0
            ? "Moved {$updatedOrderCount} {$targetBucket} order(s) ({$updatedItemCount} item(s)) from \"{$package->name}\" to \"{$targetPackage->name}\"."
            : "No active {$targetBucket} orders were found on \"{$package->name}\".";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'updated_orders' => $updatedOrderCount,
                'updated_items'  => $updatedItemCount,
            ]);
        }

        return redirect()->route('admin.store.edit', $store)
            ->with('success', $msg);
    }

    public function updateCoverImage(Request $request, TeamStore $store)
    {
        $this->authorizeStoreAccess($store);

        $request->validate([
            'cover_image' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ]);

        if ($request->hasFile('cover_image')) {
            if ($store->cover_image_path) {
                $pathToRemove = str_replace('/storage/', '', $store->cover_image_path);
                \Illuminate\Support\Facades\Storage::disk('public')->delete($pathToRemove);
            }
            $path = \App\Services\ImageOptimizer::optimize($request->file('cover_image'), 'covers');
            $store->update(['cover_image_path' => $path]);
        }

        $redirectParams = ['store' => $store];
        if ($request->filled('return_to')) {
            $redirectParams['return_to'] = $request->input('return_to');
        }

        return redirect()->route('admin.store.edit', $redirectParams)
            ->with('success', 'Store cover image updated successfully.');
    }

    public function updateStoreLogo(Request $request, TeamStore $store)
    {
        $this->authorizeStoreAccess($store);

        $request->validate([
            'logo' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ]);

        if ($request->hasFile('logo')) {
            if ($store->logo_path) {
                $pathToRemove = str_replace('/storage/', '', $store->logo_path);
                $isReferencedElsewhere = TeamStore::where('id', '!=', $store->id)
                    ->where('logo_path', $store->logo_path)
                    ->exists() || ($store->user && $store->user->logo_path === $store->logo_path);

                if (!$isReferencedElsewhere) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($pathToRemove);
                }
            }
            $path = \App\Services\ImageOptimizer::optimize($request->file('logo'), 'organization_logos');
            $store->update(['logo_path' => $path]);
        }

        $redirectParams = ['store' => $store];
        if ($request->filled('return_to')) {
            $redirectParams['return_to'] = $request->input('return_to');
        }

        return redirect()->route('admin.store.edit', $redirectParams)
            ->with('success', 'Store logo updated successfully.');
    }

    public function addStoreItem(Request $request, TeamStore $store)
    {
        $this->authorizeStoreAccess($store);

        $request->validate([
            'design_catalog_id' => ['required', 'exists:design_catalog,id'],
        ]);

        $design = \App\Models\DesignCatalog::findOrFail($request->design_catalog_id);

        if ($store->items()->where('design_catalog_id', $design->id)->exists()) {
            return redirect()->route('admin.store.edit', $store)
                ->with('error', 'That design is already added to the store.');
        }

        $maxSort = $store->items()->max('sort_order') ?? 0;

        $retailPrice = $request->filled('retail_price') ? max($request->retail_price, $design->wholesale_price) : $design->wholesale_price;

        $store->items()->create([
            'design_catalog_id'    => $design->id,
            'name'                 => $design->name,
            'type'                 => null,
            'types'                => $design->types,
            'component_design_ids' => $design->component_design_ids,
            'image_url'            => null,
            'image_paths'          => $design->image_paths,
            'wholesale_price'      => $design->wholesale_price,
            'retail_price'         => $retailPrice,
            'sort_order'           => $maxSort + 1,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => "{$design->name} added to the store."]);
        }

        return redirect()->route('admin.store.edit', $store)
            ->with('success', "\"{$design->name}\" added to the store.");
    }

    public function removeStoreItem(Request $request, \App\Models\StoreItem $item)
    {
        $store = $item->teamStore;
        if ($store) {
            $this->authorizeStoreAccess($store);
        }
        $item->delete();
        
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Item removed from store.']);
        }
        
        return redirect()->route('admin.store.edit', $store)
            ->with('success', 'Item removed from store.');
    }

    // ─── DIRECT ORDER BATCH REVIEW ───────────────────────────────────────────────

    public function showDirectBatch($batchId)
    {
        $orders = ParentOrder::where('batch_id', $batchId)
            ->where('is_archived', false)
            ->where('status', '!=', 'Pending Payment')
            ->with(['user', 'teamStore'])
            ->get();

        $viewingArchivedBatch = false;
        if ($orders->isEmpty()) {
            $orders = ParentOrder::where('batch_id', $batchId)
                ->where('is_archived', true)
                ->with(['user', 'teamStore'])
                ->get();
            $viewingArchivedBatch = true;
        }

        if ($orders->isEmpty()) {
            $dest = \Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isSalesRep() && !\Illuminate\Support\Facades\Auth::user()->isAdmin() ? 'rep.dashboard' : 'admin.dashboard';
            return redirect()->route($dest)->with('error', 'Direct Order Batch not found or empty.');
        }

        $store = $orders->first()?->teamStore;
        $financials = \App\Models\ParentOrder::calculateBatchFinancials($orders, $store);
        $firstOrder = $orders->first();
        $coach = $firstOrder?->user ?: $store?->user;
        $coachStores = $coach ? $coach->teamStores : collect();
        $salesReps = User::whereIn('role', ['sales_rep', 'partner', 'agent'])->get();

        if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isSalesRep() && !\Illuminate\Support\Facades\Auth::user()->isAdmin()) {
            $repId = \Illuminate\Support\Facades\Auth::id();
            $hasAccess = $orders->contains(function($ord) use ($repId, $store, $coach) {
                return $ord->sales_rep_id === $repId || ($store && $store->sales_rep_id === $repId) || ($coach && $coach->sales_rep_id === $repId);
            });
            if (!$hasAccess) {
                abort(403, 'Unauthorized. This order batch is not associated with your account.');
            }
        }

        // If batch orders are active/unpaid and coach has an assigned sales rep,
        // ensure active batch orders match the coach's currently assigned sales rep (never reassign archived batches)
        if ($coach && $coach->sales_rep_id) {
            $coachRep = User::find($coach->sales_rep_id);
            if ($coachRep) {
                $needsSync = $orders->contains(function($ord) use ($coach) {
                    return !$ord->is_archived && (!$ord->teamStore || !$ord->teamStore->is_archived) && $ord->commission_status !== 'paid' && $ord->sales_rep_id !== $coach->sales_rep_id;
                });
                if ($needsSync) {
                    $rate = $coachRep->getEffectiveCommissionRate();
                    foreach ($orders as $ord) {
                        if (!$ord->is_archived && (!$ord->teamStore || !$ord->teamStore->is_archived) && $ord->commission_status !== 'paid') {
                            $ord->sales_rep_id = $coachRep->id;
                            $ord->calculateAndApplyCommission($rate);
                            $ord->save();
                        }
                    }
                    $orders = ParentOrder::where('batch_id', $batchId)
                        ->where('is_archived', $viewingArchivedBatch)
                        ->when(!$viewingArchivedBatch, fn($q) => $q->where('status', '!=', 'Pending Payment'))
                        ->with(['user', 'teamStore'])
                        ->get();
                    $firstOrder = $orders->first();
                    $financials = \App\Models\ParentOrder::calculateBatchFinancials($orders, $store);
                }
            }
        }

        return view('admin.direct_batch_show', compact('batchId', 'orders', 'financials', 'firstOrder', 'coachStores', 'store', 'salesReps', 'coach'));
    }

    public function updateDirectBatchStore(Request $request, $batchId)
    {
        $request->validate([
            'team_store_id' => 'required|exists:team_stores,id',
        ]);

        ParentOrder::where('batch_id', $batchId)->update([
            'team_store_id' => $request->team_store_id,
        ]);

        $store = TeamStore::find($request->team_store_id);

        return back()->with('success', 'Batch profile/store has been updated to "' . ($store?->name ?? 'selected store') . '".');
    }

    public function markDirectBatchAddressed($batchId)
    {
        ParentOrder::where('batch_id', $batchId)
            ->update(['status' => 'Processing', 'is_archived' => true]);
            
        return back()->with('success', 'Direct Order Batch marked as addressed and archived.');
    }

    public function markStoreBatchAddressed($batchId)
    {
        ParentOrder::whereNotNull('team_store_id')
            ->where('order_type', '!=', 'direct')
            ->where('batch_id', $batchId)
            ->update(['status' => 'Processing', 'is_archived' => true]);
            
        return back()->with('success', 'Master Order Batch marked as addressed and archived.');
    }

    public function deleteArchivedOrderBatch($batchId)
    {
        $orders = ParentOrder::where('batch_id', $batchId)
            ->where('is_archived', true)
            ->get();

        if ($orders->isEmpty()) {
            return back()->with('error', 'Archived order batch not found.');
        }

        ParentOrder::where('batch_id', $batchId)
            ->where('is_archived', true)
            ->delete();

        return back()->with('success', 'Archived order batch has been permanently deleted.');
    }

    // ─── ORDER MANAGEMENT ────────────────────────────────────────────────────────

    public function editOrder(ParentOrder $order)
    {
        $this->authorizeOrderAccess($order);
        $order->load(['teamStore.user', 'teamStore.items.designCatalog', 'salesRep']);
        $sizeChart = DesignCatalog::sizeChart();
        $salesReps = User::whereIn('role', ['sales_rep', 'partner', 'agent'])->get();

        $storeItems = $order->teamStore ? $order->teamStore->items : collect();
        $editableItems = [];
        foreach (is_array($order->items_json) ? $order->items_json : [] as $item) {
            if (!is_array($item)) {
                continue;
            }
            if (empty($item['components'])) {
                $itemId = isset($item['id']) && is_numeric($item['id']) ? (int) $item['id'] : null;
                $itemName = trim((string) ($item['name'] ?? ''));
                $storeItem = null;
                if (!$order->isDirectOrder() && $storeItems->isNotEmpty()) {
                    if ($itemId) {
                        $storeItem = $storeItems->firstWhere('id', $itemId)
                            ?? $storeItems->firstWhere('design_catalog_id', $itemId);
                    }
                    if (!$storeItem && $itemName !== '') {
                        $storeItem = $storeItems->first(fn($si) => strcasecmp(trim((string) $si->name), $itemName) === 0);
                    }
                }
                $design = $storeItem?->designCatalog;
                if (!$design && $order->isDirectOrder() && $itemId) {
                    $design = DesignCatalog::find($itemId);
                }
                $currentTypes = is_array($storeItem?->types) && !empty($storeItem->types)
                    ? $storeItem->types
                    : (is_array($design?->types) && !empty($design->types) ? $design->types : []);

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

        return view('admin.order_edit', compact('order', 'sizeChart', 'salesReps', 'editableItems'));
    }

    public function updateOrder(Request $request, ParentOrder $order)
    {
        $this->authorizeOrderAccess($order);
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

        // Rebuild items JSON from form data
        $itemsJson = [];
        foreach ($request->items as $idx => $item) {
            $itemTypes = is_array($item['types'] ?? null) ? $item['types'] : [];
            $hasComponents = !empty($item['components']) && is_array($item['components']);
            $isPurelyNonSized = \App\Models\StoreItem::isPurelyNonSizedTypes($itemTypes, $hasComponents);
            $lockedGender = \App\Models\StoreItem::detectGenderRestrictionFromName($item['name'] ?? null);
            $entryGender = $isPurelyNonSized
                ? ($lockedGender ?? 'Unisex')
                : ($item['gender'] ?? $order->gender ?? 'Unisex');

            $entry = [
                'id'           => $item['id'] ?? $idx,
                'name'         => $item['name'] ?? 'Unknown',
                'types'        => $itemTypes,
                'sizes'        => $item['sizes'] ?? [],
                'qty'          => $item['qty'] ?? 1,
                'gender'       => $entryGender,
            ];
            if (!empty($item['components']) && is_array($item['components'])) {
                $entry['components'] = $item['components'];
            }
            $itemsJson[] = $entry;
        }

        $isRep = \Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isSalesRep() && !\Illuminate\Support\Facades\Auth::user()->isAdmin();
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
            'edited_by'           => $isRep ? 'sales_rep' : 'admin',
        ];

        if ($order->team_store_id && !$order->isPaid()) {
            $store = $order->teamStore;
            $newSubtotal = 0;
            foreach ($itemsJson as $it) {
                $qty = (int) ($it['qty'] ?? 1);
                $prices = \App\Models\ParentOrder::getItemPrices($it, $store);
                $newSubtotal += ($prices['retail_price'] * $qty);
            }
            $isTaxExempt = (bool) $store->isTaxExempt();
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
            $updateData['total_paid'] = $newTotal;
            $updateData['total_retail_price'] = $newSubtotal;
        }

        $order->update($updateData);

        $redirectParams = ['order' => $order];
        if ($request->filled('return_to')) {
            $redirectParams['return_to'] = $request->input('return_to');
        }

        return redirect()->route('admin.order.edit', $redirectParams)
            ->with('success', 'Order updated successfully.');
    }

    public function deleteOrder(ParentOrder $order)
    {
        $isDirect = $order->isDirectOrder();
        $store = $order->teamStore;
        $batchId = $order->batch_id;
        $fullName = trim($order->athlete_first_name . ' ' . $order->athlete_last_name);
        $order->delete();
        
        if ($isDirect && $batchId) {
            return redirect()->route('admin.direct-batch.show', $batchId)
                ->with('success', "Order for {$fullName} has been deleted.");
        }

        if ($store) {
            return redirect()->route('admin.store.edit', $store)
                ->with('success', "Order for {$fullName} has been deleted.");
        }
        
        if ($batchId) {
            return redirect()->route('admin.direct-batch.show', $batchId)
                ->with('success', "Order for {$fullName} has been deleted.");
        }

        return redirect()->route('admin.dashboard')
            ->with('success', "Order for {$fullName} has been deleted.");
    }

    // ─── CSV EXPORT ──────────────────────────────────────────────────────────────

    /**
     * Normalize single `batch_id` or multi `batch_ids` query/body params into a unique list of strings.
     */
    protected function extractRequestedBatchIds(Request $request): array
    {
        $raw = $request->input('batch_ids', []);
        if (is_string($raw)) {
            $raw = explode(',', $raw);
        } elseif (!is_array($raw)) {
            $raw = [];
        }

        $single = $request->input('batch_id');
        if (is_string($single) && trim($single) !== '') {
            $raw[] = $single;
        }

        $normalized = [];
        foreach ($raw as $val) {
            $s = trim((string) $val);
            if ($s !== '') {
                $normalized[] = $s;
            }
        }

        return array_values(array_unique($normalized));
    }

    /**
     * Filter a ParentOrder collection to orders matching any of the selected batch IDs
     * (including the special 'unbatched' token for orders with batch_id = null).
     */
    protected function filterOrdersByBatchIds(\Illuminate\Support\Collection $orders, array $batchIds): \Illuminate\Support\Collection
    {
        if (empty($batchIds)) {
            return $orders->values();
        }

        $includeUnbatched = in_array('unbatched', $batchIds, true);
        $concreteBatchIds = array_values(array_filter($batchIds, fn($id) => $id !== 'unbatched'));

        return $orders->filter(function ($order) use ($includeUnbatched, $concreteBatchIds) {
            if ($includeUnbatched && empty($order->batch_id)) {
                return true;
            }
            return !empty($order->batch_id) && in_array((string) $order->batch_id, $concreteBatchIds, true);
        })->values();
    }

    /**
     * Resolve whether a CSV roster line item should display Jersey Name, Jersey Number,
     * and Backpack Name based on its StoreItem / DesignCatalog flags.
     *
     * @return array{name: bool, number: bool, backpack: bool}
     */
    protected function resolveCsvItemPersonalization(array $item, ?\Illuminate\Support\Collection $storeItems = null): array
    {
        $itemName = trim((string) ($item['name'] ?? ''));
        $itemId = isset($item['id']) && is_numeric($item['id']) ? (int) $item['id'] : null;

        $storeItem = null;
        if ($storeItems && $storeItems->isNotEmpty()) {
            if ($itemId) {
                $storeItem = $storeItems->firstWhere('id', $itemId) ?? $storeItems->firstWhere('design_catalog_id', $itemId);
            }
            if (!$storeItem && $itemName !== '') {
                $storeItem = $storeItems->first(fn($si) => strcasecmp(trim((string) $si->name), $itemName) === 0);
            }
        }

        $design = $storeItem?->designCatalog;
        if (!$design && $itemId) {
            $design = \App\Models\DesignCatalog::find($itemId);
        }

        $allTypes = array_unique(array_merge(
            is_array($item['types'] ?? null) ? $item['types'] : (!empty($item['type']) ? [(string) $item['type']] : []),
            is_array($storeItem?->types) ? $storeItem->types : (!empty($storeItem?->type) ? [(string) $storeItem->type] : []),
            is_array($design?->types) ? $design->types : (!empty($design?->type) ? [(string) $design->type] : [])
        ));

        $requiresBackpack = in_array('backpack', $allTypes, true) || stripos($itemName, 'backpack') !== false;

        $linkedDesigns = [];
        if ($design) {
            $linkedDesigns[$design->id] = $design;
        }
        if ($storeItem && $storeItem->relationLoaded('components')) {
            foreach ($storeItem->components as $comp) {
                if ($comp->designCatalog) {
                    $linkedDesigns[$comp->designCatalog->id] = $comp->designCatalog;
                }
            }
        }
        $componentDesignIds = is_array($storeItem?->component_design_ids) && !empty($storeItem->component_design_ids)
            ? $storeItem->component_design_ids
            : (is_array($design?->component_design_ids) ? $design->component_design_ids : []);
        $componentDesignIds = array_values(array_filter($componentDesignIds, fn($cId) => !empty($cId) && is_numeric($cId)));
        if (!empty($componentDesignIds)) {
            foreach (\App\Models\DesignCatalog::whereIn('id', $componentDesignIds)->get() as $cd) {
                $linkedDesigns[$cd->id] = $cd;
            }
        }

        if (empty($linkedDesigns)) {
            return ['name' => true, 'number' => true, 'backpack' => $requiresBackpack];
        }

        $requiresName = false;
        $requiresNumber = false;
        $requiresBackpackFromDesign = false;
        foreach ($linkedDesigns as $d) {
            if (!empty($d->has_name_field)) $requiresName = true;
            if (!empty($d->has_number_field)) $requiresNumber = true;
            if (!empty($d->has_backpack_name_field)) $requiresBackpackFromDesign = true;
        }

        return ['name' => $requiresName, 'number' => $requiresNumber, 'backpack' => $requiresBackpackFromDesign];
    }

    public function exportOrderCSV(Request $request, TeamStore $store)
    {
        $this->authorizeStoreAccess($store);

        $store->load([
            'items.designCatalog',
            'items.components.designCatalog',
            'parentOrders' => function($q) {
                $q->where('is_archived', false)->where('status', '!=', 'Pending Payment');
            }
        ]);
        $batchIds = $this->extractRequestedBatchIds($request);
        $orders = $this->filterOrdersByBatchIds($store->parentOrders, $batchIds);

        $filename = !empty($batchIds)
            ? "{$store->slug}-selected-batches-order.csv"
            : "{$store->slug}-master-order.csv";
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
            'Item Name', 'Item Type(s)', 'Size(s)', 'Quantity', 'Payment Status'
        ];

        $callback = function() use ($store, $orders, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($orders as $order) {
                if (is_array($order->items_json)) {
                    foreach ($order->items_json as $item) {
                        $typesStr = isset($item['types']) ? implode(', ', $item['types']) : ($item['type'] ?? 'N/A');
                        
                        $itemTypesList = isset($item['types']) && is_array($item['types'])
                            ? $item['types']
                            : (!empty($item['type']) ? [$item['type']] : []);
                        $itemHasComponents = isset($item['components']) && is_array($item['components']) && !empty($item['components']);
                        $isPurelyNonSized = \App\Models\StoreItem::isPurelyNonSizedTypes($itemTypesList, $itemHasComponents);

                        $sizesArr = [];
                        if ($itemHasComponents) {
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
                            $filteredSizes = $isPurelyNonSized
                                ? array_filter($item['sizes'], fn($v, $k) => $k !== 'default' && !is_numeric($k), ARRAY_FILTER_USE_BOTH)
                                : $item['sizes'];
                            $isMultiSize = count($filteredSizes) > 1;
                            foreach ($filteredSizes as $t => $s) {
                                if (empty($s)) continue;
                                if ($t === 'default' || is_numeric($t) || !$isMultiSize) {
                                    $sizesArr[] = $s;
                                } else {
                                    $typeLabel = \App\Models\DesignCatalog::formatTypeLabel($t);
                                    $sizesArr[] = "$typeLabel: $s";
                                }
                            }
                            if (empty($sizesArr) && $isPurelyNonSized) {
                                $sizesArr[] = 'One Size';
                            }
                        }
                        $sizesStr = !empty($sizesArr) ? implode(' | ', $sizesArr) : ($isPurelyNonSized ? 'One Size' : ($item['size'] ?? 'N/A'));

                        $qty = $item['qty'] ?? 1;
                        $pers = $this->resolveCsvItemPersonalization($item, $store->items);
                        $csvItemLockedGender = \App\Models\StoreItem::detectGenderRestrictionFromName($item['name'] ?? null);
                        $csvItemGender = $isPurelyNonSized
                            ? ($csvItemLockedGender ?? 'Unisex')
                            : ($item['gender'] ?? $order->gender ?? 'Not Specified');

                        fputcsv($file, [
                            $store->name,
                            $order->id,
                            $order->created_at->format('Y-m-d'),
                            $order->athlete_first_name,
                            $order->athlete_last_name,
                            $order->parent_email ?? '',
                            $order->parent_phone ?? '',
                            $order->shipping_address ?? '',
                            $csvItemGender,
                            $pers['name'] ? (trim((string) ($item['jersey_name'] ?? '')) !== '' ? trim((string) $item['jersey_name']) : ($order->jersey_name ?? '')) : '',
                            $pers['number'] ? (trim((string) ($item['jersey_number'] ?? '')) !== '' ? trim((string) $item['jersey_number']) : ($order->jersey_number ?? '')) : '',
                            $pers['backpack'] ? (trim((string) ($item['backpack_name'] ?? '')) !== '' ? trim((string) $item['backpack_name']) : ($order->backpack_name ?? '')) : '',
                            $item['name'] ?? 'Unknown Item',
                            $typesStr,
                            $sizesStr,
                            $qty,
                            $order->isPaid() ? 'Paid' : 'Unpaid',
                        ]);
                    }
                }
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function syncStoreStripePayments(Request $request, TeamStore $store)
    {
        $this->authorizeStoreAccess($store);

        if (empty(config('services.stripe.secret'))) {
            return back()->with('error', 'Stripe API key is not configured.');
        }

        $summary = app(\App\Services\StripePaymentSyncService::class)->syncStorePendingOrders($store);

        if ($summary['checked'] === 0) {
            return back()->with('info', "No unpaid orders with Stripe checkout sessions found for \"{$store->name}\".");
        }

        $msg = "Checked {$summary['checked']} unpaid order(s) against Stripe for \"{$store->name}\": "
            . "{$summary['marked_paid']} marked Paid, {$summary['still_unpaid']} still unpaid";
        if ($summary['errors'] > 0) {
            $msg .= ", {$summary['errors']} error(s) (see logs)";
        }
        $msg .= '.';

        return back()->with($summary['marked_paid'] > 0 ? 'success' : 'info', $msg);
    }

    public function finalizeStoreBatch(Request $request, TeamStore $store)
    {
        $this->authorizeStoreAccess($store);

        if ($store->isOnlinePayment()) {
            // Reconcile any Stripe-paid orders whose webhook/redirect was missed before finalizing
            try {
                app(\App\Services\StripePaymentSyncService::class)->syncStorePendingOrders($store);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Pre-finalize Stripe sync failed for store #{$store->id}: " . $e->getMessage());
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
        } else {
            $unbatchedOrders = $store->parentOrders()
                ->whereNull('batch_id')
                ->where('is_archived', false)
                ->where(function ($q) {
                    $q->whereNull('order_type')
                      ->orWhere('order_type', '!=', 'direct');
                })
                ->whereNotIn('status', ['Pending Payment', 'Draft']);
        }

        $count = $unbatchedOrders->count();

        if ($count === 0) {
            $emptyMessage = $store->isOnlinePayment()
                ? "No confirmed paid open orders to finalize for store \"{$store->name}\"."
                : "No open or unbatched orders to finalize for store \"{$store->name}\".";
            return back()->with('error', $emptyMessage);
        }

        $batchId = (string) \Illuminate\Support\Str::uuid();

        $updateData = [
            'status'       => 'Submitted to Admin',
            'batch_id'     => $batchId,
            'submitted_at' => now(),
        ];

        if ($store->isCheckPayment() || ($store->payment_mode ?? 'in_house') === 'in_house') {
            $updateData['payment_status'] = 'not_applicable';
        }

        $unbatchedOrders->update($updateData);

        // Never consume a coach's upfront deposit on parent-paid Online (Stripe) stores:
        // parents pay individually at checkout, so the coach's deposit stays available for their Direct Order.
        if (!$store->isOnlinePayment()) {
            $availableDeposit = $store->getAvailableDepositFor('store');
            if ($availableDeposit > 0) {
                $firstBatchedOrder = $store->parentOrders()->where('batch_id', $batchId)->first();
                if ($firstBatchedOrder) {
                    $firstBatchedOrder->update(['deposit_credit_applied' => $availableDeposit]);
                }
                if ($store->user) {
                    $store->user->markDepositApplied($batchId, $store);
                } else {
                    $store->update([
                        'deposit_applied'          => true,
                        'deposit_applied_at'       => now(),
                        'deposit_applied_batch_id' => $batchId,
                    ]);
                }
            }
        }

        if ($store->status === 'approved') {
            $store->update(['status' => 'submitted_to_admin']);
        }

        return back()->with('success', "Master order of {$count} athlete order(s) successfully finalized and submitted to production for \"{$store->name}\".");
    }

    public function exportBatchCSV(Request $request, $batchId)
    {
        $orders = ParentOrder::with(['teamStore.items.designCatalog', 'teamStore.items.components.designCatalog'])
            ->where('batch_id', $batchId)
            ->where('is_archived', false)
            ->where('status', '!=', 'Pending Payment')
            ->get();

        if ($orders->isEmpty()) {
            $orders = ParentOrder::with(['teamStore.items.designCatalog', 'teamStore.items.components.designCatalog'])
                ->where('batch_id', $batchId)
                ->where('is_archived', true)
                ->where('status', '!=', 'Pending Payment')
                ->get();
        }

        if ($orders->isEmpty()) abort(404);

        if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isSalesRep() && !\Illuminate\Support\Facades\Auth::user()->isAdmin()) {
            $repId = \Illuminate\Support\Facades\Auth::id();
            $hasAccess = $orders->contains(function($ord) use ($repId) {
                return $ord->sales_rep_id === $repId || ($ord->teamStore && $ord->teamStore->sales_rep_id === $repId) || ($ord->user && $ord->user->sales_rep_id === $repId) || ($ord->teamStore && $ord->teamStore->user && $ord->teamStore->user->sales_rep_id === $repId);
            });
            if (!$hasAccess) abort(403);
        }

        $filename = "batch-order-{$batchId}.csv";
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
            'Item', 'Types', 'Sizes', 'Qty', 'Payment Status'
        ];

        $callback = function() use ($orders, $columns) {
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
                            $itemTypesList = isset($item['types']) && is_array($item['types'])
                                ? $item['types']
                                : (!empty($item['type']) ? [$item['type']] : []);
                            $isPurelyNonSized = !empty($itemTypesList)
                                && empty(array_intersect($itemTypesList, \App\Models\DesignCatalog::sizedTypes()));
                            $filteredSizes = $isPurelyNonSized
                                ? array_filter($item['sizes'], fn($v, $k) => $k !== 'default' && !is_numeric($k), ARRAY_FILTER_USE_BOTH)
                                : $item['sizes'];
                            $isMultiSize = count($filteredSizes) > 1;
                            foreach ($filteredSizes as $t => $s) {
                                if (empty($s)) continue;
                                if ($t === 'default' || is_numeric($t) || !$isMultiSize) {
                                    $sizesArr[] = $s;
                                } else {
                                    $typeLabel = \App\Models\DesignCatalog::formatTypeLabel($t);
                                    $sizesArr[] = "$typeLabel: $s";
                                }
                            }
                            if (empty($sizesArr) && $isPurelyNonSized) {
                                $sizesArr[] = 'One Size';
                            }
                        }
                        $sizesStr = !empty($sizesArr) ? implode(' | ', $sizesArr) : ($item['size'] ?? 'N/A');

                        $qty = $item['qty'] ?? 1;
                        $pers = $this->resolveCsvItemPersonalization($item, $order->teamStore?->items);

                        fputcsv($file, [
                            $order->athlete_first_name,
                            $order->athlete_last_name,
                            $order->parent_email ?? '',
                            $order->parent_phone ?? '',
                            $order->shipping_address ?? '',
                            $item['gender'] ?? $order->gender ?? 'Not Specified',
                            $pers['name'] ? (trim((string) ($item['jersey_name'] ?? '')) !== '' ? trim((string) $item['jersey_name']) : ($order->jersey_name ?? '')) : '',
                            $pers['number'] ? (trim((string) ($item['jersey_number'] ?? '')) !== '' ? trim((string) $item['jersey_number']) : ($order->jersey_number ?? '')) : '',
                            $pers['backpack'] ? (trim((string) ($item['backpack_name'] ?? '')) !== '' ? trim((string) $item['backpack_name']) : ($order->backpack_name ?? '')) : '',
                            $item['name'] ?? 'Unknown Item',
                            $typesStr,
                            $sizesStr,
                            $qty,
                            $order->isPaid() ? 'Paid' : 'Unpaid',
                        ]);
                    }
                }
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportBatchAggregationCSV(Request $request, $batchId)
    {
        if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isSalesRep() && !\Illuminate\Support\Facades\Auth::user()->isAdmin()) {
            $repId = \Illuminate\Support\Facades\Auth::id();
            $hasAccess = ParentOrder::where('batch_id', $batchId)
                ->where(function($q) use ($repId) {
                    $q->where('sales_rep_id', $repId)
                      ->orWhereHas('user', fn($uq) => $uq->where('sales_rep_id', $repId))
                      ->orWhereHas('teamStore', fn($sq) => $sq->where('sales_rep_id', $repId));
                })->exists();
            if (!$hasAccess) abort(403, 'Unauthorized batch.');
        }

        $orders = ParentOrder::with(['teamStore.items'])
            ->where('batch_id', $batchId)
            ->where('is_archived', false)
            ->where('status', '!=', 'Pending Payment')
            ->get();

        if ($orders->isEmpty()) {
            $orders = ParentOrder::with(['teamStore.items'])
                ->where('batch_id', $batchId)
                ->where('is_archived', true)
                ->where('status', '!=', 'Pending Payment')
                ->get();
        }

        if ($orders->isEmpty()) abort(404);

        if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isSalesRep() && !\Illuminate\Support\Facades\Auth::user()->isAdmin()) {
            $repId = \Illuminate\Support\Facades\Auth::id();
            $hasAccess = $orders->contains(function($ord) use ($repId) {
                return $ord->sales_rep_id === $repId || ($ord->teamStore && $ord->teamStore->sales_rep_id === $repId) || ($ord->user && $ord->user->sales_rep_id === $repId) || ($ord->teamStore && $ord->teamStore->user && $ord->teamStore->user->sales_rep_id === $repId);
            });
            if (!$hasAccess) abort(403);
        }

        $filename = "batch-aggregate-{$batchId}.csv";
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = ['Item Name', 'Gender / Cut', 'Type', 'Size', 'Total Quantity'];
        
        $aggregated = [];

        foreach ($orders as $order) {
            if (is_array($order->items_json)) {
                foreach ($order->items_json as $item) {
                    $itemQty = max(1, (int)($item['qty'] ?? 1));
                    $gender = $item['gender'] ?? $order->gender ?? 'Not Specified';

                    if (isset($item['components']) && is_array($item['components'])) {
                        foreach ($item['components'] as $comp) {
                            $compQty = $itemQty * max(1, (int)($comp['qty'] ?? 1));
                            $name = $comp['name'] ?? 'Unknown Component';
                            
                            if (isset($comp['sizes']) && is_array($comp['sizes'])) {
                                foreach ($comp['sizes'] as $type => $size) {
                                    $key = "{$name}|{$gender}|{$type}|{$size}";
                                    $aggregated[$key] = ($aggregated[$key] ?? 0) + $compQty;
                                }
                            } elseif (!empty($comp['size'])) {
                                $type = isset($comp['types']) ? implode(', ', $comp['types']) : ($comp['type'] ?? 'N/A');
                                $size = $comp['size'];
                                $key = "{$name}|{$gender}|{$type}|{$size}";
                                $aggregated[$key] = ($aggregated[$key] ?? 0) + $compQty;
                            } else {
                                $type = isset($comp['types']) ? implode(', ', $comp['types']) : ($comp['type'] ?? 'N/A');
                                $key = "{$name}|{$gender}|{$type}|N/A";
                                $aggregated[$key] = ($aggregated[$key] ?? 0) + $compQty;
                            }
                        }
                    } else {
                        $name = $item['name'] ?? 'Unknown Item';
                        
                        if (isset($item['sizes']) && is_array($item['sizes'])) {
                            foreach ($item['sizes'] as $type => $size) {
                                $key = "{$name}|{$gender}|{$type}|{$size}";
                                $aggregated[$key] = ($aggregated[$key] ?? 0) + $itemQty;
                            }
                        } elseif (!empty($item['size'])) {
                            $type = isset($item['types']) ? implode(', ', $item['types']) : ($item['type'] ?? 'N/A');
                            $size = $item['size'];
                            $key = "{$name}|{$gender}|{$type}|{$size}";
                            $aggregated[$key] = ($aggregated[$key] ?? 0) + $itemQty;
                        } else {
                            $type = isset($item['types']) ? implode(', ', $item['types']) : ($item['type'] ?? 'N/A');
                            $key = "{$name}|{$gender}|{$type}|N/A";
                            $aggregated[$key] = ($aggregated[$key] ?? 0) + $itemQty;
                        }
                    }
                }
            }
        }

        $callback = function() use ($aggregated, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            foreach ($aggregated as $key => $qty) {
                $parts = explode('|', $key);
                fputcsv($file, [$parts[0], $parts[1], $parts[2], $parts[3], $qty]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportStoreAggregationCSV(Request $request, TeamStore $store)
    {
        $this->authorizeStoreAccess($store);

        $store->load(['items', 'parentOrders' => function ($q) {
            $q->where('is_archived', false)->where('status', '!=', 'Pending Payment');
        }]);

        $batchIds = $this->extractRequestedBatchIds($request);
        $orders = $this->filterOrdersByBatchIds($store->parentOrders, $batchIds);

        if ($orders->isEmpty()) {
            abort(404);
        }

        $filename = !empty($batchIds)
            ? "{$store->slug}-selected-batches-aggregate.csv"
            : "{$store->slug}-aggregate.csv";

        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = ['Item Name', 'Gender', 'Garment Type', 'Size', 'Total Quantity'];
        $aggregated = [];

        foreach ($orders as $order) {
            if (is_array($order->items_json)) {
                foreach ($order->items_json as $item) {
                    $itemQty = (int) ($item['qty'] ?? 1);
                    $gender = $item['gender'] ?? $order->gender ?? 'Not Specified';

                    if (isset($item['components']) && is_array($item['components'])) {
                        foreach ($item['components'] as $comp) {
                            $cName = $comp['name'] ?? 'Component';
                            $cQty = $itemQty * (int) ($comp['qty'] ?? 1);
                            if (isset($comp['sizes']) && is_array($comp['sizes'])) {
                                foreach ($comp['sizes'] as $t => $s) {
                                    if (empty($s)) continue;
                                    $key = "{$cName}|{$gender}|{$t}|{$s}";
                                    $aggregated[$key] = ($aggregated[$key] ?? 0) + $cQty;
                                }
                            } elseif (!empty($comp['size'])) {
                                $t = $comp['type'] ?? 'N/A';
                                $key = "{$cName}|{$gender}|{$t}|{$comp['size']}";
                                $aggregated[$key] = ($aggregated[$key] ?? 0) + $cQty;
                            }
                        }
                    } else {
                        $name = $item['name'] ?? 'Unknown Item';
                        if (isset($item['sizes']) && is_array($item['sizes']) && !empty($item['sizes'])) {
                            foreach ($item['sizes'] as $t => $s) {
                                if (empty($s)) continue;
                                $key = "{$name}|{$gender}|{$t}|{$s}";
                                $aggregated[$key] = ($aggregated[$key] ?? 0) + $itemQty;
                            }
                        } elseif (!empty($item['size'])) {
                            $type = isset($item['types']) ? implode(', ', $item['types']) : ($item['type'] ?? 'N/A');
                            $size = $item['size'];
                            $key = "{$name}|{$gender}|{$type}|{$size}";
                            $aggregated[$key] = ($aggregated[$key] ?? 0) + $itemQty;
                        } else {
                            $type = isset($item['types']) ? implode(', ', $item['types']) : ($item['type'] ?? 'N/A');
                            $key = "{$name}|{$gender}|{$type}|N/A";
                            $aggregated[$key] = ($aggregated[$key] ?? 0) + $itemQty;
                        }
                    }
                }
            }
        }

        $callback = function () use ($aggregated, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            foreach ($aggregated as $key => $qty) {
                $parts = explode('|', $key);
                fputcsv($file, [$parts[0], $parts[1], $parts[2], $parts[3], $qty]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function updateStoreBatchesStatus(Request $request, TeamStore $store)
    {
        $this->authorizeStoreAccess($store);

        $validated = $request->validate([
            'batch_ids'   => ['required', 'array', 'min:1'],
            'batch_ids.*' => ['required', 'string'],
            'status'      => ['required', 'string', 'max:255'],
        ]);

        $concreteBatchIds = array_values(array_filter(
            $validated['batch_ids'],
            fn($id) => trim((string) $id) !== '' && $id !== 'unbatched'
        ));

        if (empty($concreteBatchIds)) {
            return back()->with('error', 'No finalized batches were selected to update.');
        }

        ParentOrder::where('team_store_id', $store->id)
            ->whereIn('batch_id', $concreteBatchIds)
            ->update(['status' => $validated['status']]);

        \Illuminate\Support\Facades\Cache::forget('admin_global_sales_summary');

        $count = count($concreteBatchIds);
        return back()->with('success', "Updated {$count} selected batch(es) to {$validated['status']}.");
    }

    public function exportStoreManufacturerXlsx(Request $request, TeamStore $store, \App\Services\ManufacturerExcelExportService $excelService)
    {
        $this->authorizeStoreAccess($store);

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

        $batchIds = $this->extractRequestedBatchIds($request);
        $orders = $this->filterOrdersByBatchIds($store->parentOrders, $batchIds);
        $title = !empty($batchIds)
            ? $store->name . ' — Selected Batches (' . count($batchIds) . ') Manufacturer Order Sheet'
            : $store->name . ' — Manufacturer Order Sheet';
        $xlsxPath = $excelService->generateXlsx($orders, $store, $title);
        $filename = !empty($batchIds)
            ? "{$store->slug}-selected-batches-manufacturer-visual-sheet.xlsx"
            : "{$store->slug}-manufacturer-visual-sheet.xlsx";

        return response()->download($xlsxPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function exportBatchManufacturerXlsx(Request $request, $batchId, \App\Services\ManufacturerExcelExportService $excelService)
    {
        $batchRelations = [
            'teamStore.items' => function ($q) {
                $q->orderBy('sort_order', 'asc')->orderBy('id', 'asc');
            },
            'teamStore.items.designCatalog',
            'teamStore.items.components.designCatalog',
            'user'
        ];

        $orders = ParentOrder::with($batchRelations)
            ->where('batch_id', $batchId)
            ->where('is_archived', false)
            ->where('status', '!=', 'Pending Payment')
            ->get();

        if ($orders->isEmpty()) {
            $orders = ParentOrder::with($batchRelations)
                ->where('batch_id', $batchId)
                ->where('is_archived', true)
                ->where('status', '!=', 'Pending Payment')
                ->get();
        }

        if ($orders->isEmpty()) {
            abort(404);
        }

        if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isSalesRep() && !\Illuminate\Support\Facades\Auth::user()->isAdmin()) {
            $repId = \Illuminate\Support\Facades\Auth::id();
            $hasAccess = $orders->contains(function($ord) use ($repId) {
                return $ord->sales_rep_id === $repId || ($ord->teamStore && $ord->teamStore->sales_rep_id === $repId) || ($ord->user && $ord->user->sales_rep_id === $repId) || ($ord->teamStore && $ord->teamStore->user && $ord->teamStore->user->sales_rep_id === $repId);
            });
            if (!$hasAccess) abort(403);
        }

        $store = $orders->first()?->teamStore;
        $coach = $orders->first()?->user ?? $store?->user;
        $label = $store ? $store->name : ($coach?->organization ?: ($coach?->name ?: 'Batch ' . substr((string) $batchId, 0, 8)));
        $slug = $store ? $store->slug : \Illuminate\Support\Str::slug($label);

        $title = $label . ' — Manufacturer Order Sheet';
        $xlsxPath = $excelService->generateXlsx($orders, $store, $title);
        $filename = "{$slug}-manufacturer-visual-sheet.xlsx";

        return response()->download($xlsxPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function updateBatchStatus(Request $request, $batchId)
    {
        if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isSalesRep() && !\Illuminate\Support\Facades\Auth::user()->isAdmin()) {
            $repId = \Illuminate\Support\Facades\Auth::id();
            $hasAccess = ParentOrder::where('batch_id', $batchId)
                ->where(function($q) use ($repId) {
                    $q->where('sales_rep_id', $repId)
                      ->orWhereHas('user', fn($uq) => $uq->where('sales_rep_id', $repId))
                      ->orWhereHas('teamStore', fn($sq) => $sq->where('sales_rep_id', $repId));
                })->exists();
            if (!$hasAccess) abort(403, 'Unauthorized batch.');
        }

        $request->validate([
            'status' => 'required|string|max:255',
        ]);

        ParentOrder::where('batch_id', $batchId)->update(['status' => $request->status]);
        \Illuminate\Support\Facades\Cache::forget('admin_global_sales_summary');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Batch status updated to ' . $request->status . '.',
                'batch_id' => $batchId,
                'status' => $request->status,
            ]);
        }

        return back()->with('success', 'Batch status updated to ' . $request->status . '.');
    }

    public function bulkUpdateBatchStatus(Request $request)
    {
        $updatedCount = 0;

        if ($request->has('batch_statuses') && is_array($request->batch_statuses)) {
            $batchStatuses = $request->input('batch_statuses');
            foreach ($batchStatuses as $bId => $status) {
                if (!empty($bId) && !empty($status)) {
                    $count = ParentOrder::where('batch_id', $bId)->update(['status' => $status]);
                    if ($count > 0) {
                        $updatedCount++;
                    }
                }
            }
            \Illuminate\Support\Facades\Cache::forget('admin_global_sales_summary');
            $message = "Successfully updated {$updatedCount} order batch statuses.";
        } elseif ($request->has('batch_ids') && $request->has('status')) {
            $validated = $request->validate([
                'batch_ids' => ['required', 'array'],
                'batch_ids.*' => ['required', 'string'],
                'status' => ['required', 'string', 'max:255'],
            ]);

            $batchIds = $validated['batch_ids'];
            $status = $validated['status'];

            ParentOrder::whereIn('batch_id', $batchIds)->update(['status' => $status]);
            \Illuminate\Support\Facades\Cache::forget('admin_global_sales_summary');
            $updatedCount = count($batchIds);
            $message = "Successfully updated {$updatedCount} batches to '{$status}'.";
        } else {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No batches or statuses were provided to update.',
                ], 422);
            }
            return back()->with('error', 'No batches or statuses selected.');
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'updated_count' => $updatedCount,
            ]);
        }

        return back()->with('success', $message);
    }

    // ─── LANDING COLLECTIONS ──────────────────────────────────────────────────────

    public function createCollection(Request $request)
    {
        $validated = $request->validate([
            'tab_name'    => ['required', 'string', 'max:255'],
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'sort_order'  => ['required', 'integer'],
            'image'       => ['required', 'image', 'max:10240'], // Increased to 10MB
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $path = \App\Services\ImageOptimizer::optimize($request->file('image'), 'collections');
            $imagePath = '/storage/' . $path;
        }

        LandingCollection::create([
            'tab_name'    => $validated['tab_name'],
            'title'       => $validated['title'],
            'description' => $validated['description'],
            'sort_order'  => $validated['sort_order'],
            'image_path'  => $imagePath,
            'is_active'   => true,
        ]);

        return redirect()->route('admin.dashboard')->with('success', 'Landing collection added successfully.');
    }

    public function updateCollection(Request $request, LandingCollection $collection)
    {
        $validated = $request->validate([
            'tab_name'    => ['required', 'string', 'max:255'],
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'sort_order'  => ['required', 'integer'],
            'image'       => ['nullable', 'image', 'max:10240'],
        ]);

        if ($request->hasFile('image')) {
            if ($collection->image_path) {
                $pathToRemove = str_replace('/storage/', '', $collection->image_path);
                \Illuminate\Support\Facades\Storage::disk('public')->delete($pathToRemove);
            }
            $path = \App\Services\ImageOptimizer::optimize($request->file('image'), 'collections');
            $validated['image_path'] = '/storage/' . $path;
        }

        $collection->update($validated);

        return redirect()->route('admin.dashboard')->with('success', 'Landing collection updated successfully.');
    }

    public function deleteCollection(LandingCollection $collection)
    {
        if ($collection->image_path) {
            $pathToRemove = str_replace('/storage/', '', $collection->image_path);
            \Illuminate\Support\Facades\Storage::disk('public')->delete($pathToRemove);
        }
        $collection->delete();
        return redirect()->route('admin.dashboard')->with('success', 'Landing collection removed.');
    }

    // ─── SIZING CHARTS ────────────────────────────────────────────────────────────

    public function createSizingChart(Request $request)
    {
        $validated = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'sort_order'  => ['required', 'integer'],
            'images'      => ['required', 'array', 'min:1'],
            'images.*'    => ['image', 'max:10240'], // 10MB max
        ]);

        $imagePaths = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = \App\Services\ImageOptimizer::optimize($image, 'sizing_charts');
                $imagePaths[] = '/storage/' . $path;
            }
        }

        SizingChart::create([
            'title'       => $validated['title'],
            'sort_order'  => $validated['sort_order'],
            'image_paths' => $imagePaths,
            'is_active'   => true,
        ]);

        return redirect()->route('admin.dashboard')->with('success', 'Sizing chart added successfully.');
    }

    public function updateSizingChart(Request $request, SizingChart $chart)
    {
        $validated = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'sort_order'  => ['required', 'integer'],
            'images'      => ['nullable', 'array'],
            'images.*'    => ['image', 'max:10240'],
        ]);

        // Get existing paths (supporting legacy image_path or image_paths)
        $existingPaths = $chart->image_paths ?? [];
        if (empty($existingPaths) && !empty($chart->image_path)) {
            $existingPaths[] = $chart->image_path;
        }

        // Handle explicit reordering from frontend
        if ($request->has('existing_images') && is_array($request->existing_images)) {
            $reordered = [];
            foreach ($request->existing_images as $path) {
                if (in_array($path, $existingPaths)) {
                    $reordered[] = $path;
                }
            }
            $existingPaths = $reordered;
        }

        // Handle image removals
        if ($request->has('remove_images') && is_array($request->remove_images)) {
            foreach ($request->remove_images as $pathToRemoveRaw) {
                if (($key = array_search($pathToRemoveRaw, $existingPaths)) !== false) {
                    $pathToRemove = str_replace('/storage/', '', $pathToRemoveRaw);
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($pathToRemove);
                    unset($existingPaths[$key]);
                }
            }
            $existingPaths = array_values($existingPaths); // re-index
        }

        // Handle new image uploads
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = \App\Services\ImageOptimizer::optimize($image, 'sizing_charts');
                $existingPaths[] = '/storage/' . $path;
            }
        }

        $validated['image_paths'] = array_values($existingPaths);
        $validated['image_path']  = null;

        unset($validated['images']);
        $chart->update($validated);

        return redirect()->route('admin.dashboard')->with('success', 'Sizing chart updated successfully.');
    }

    public function deleteSizingChart(SizingChart $chart)
    {
        if ($chart->image_paths) {
            foreach ($chart->image_paths as $path) {
                $pathToRemove = str_replace('/storage/', '', $path);
                \Illuminate\Support\Facades\Storage::disk('public')->delete($pathToRemove);
            }
        } elseif ($chart->image_path) {
            $pathToRemove = str_replace('/storage/', '', $chart->image_path);
            \Illuminate\Support\Facades\Storage::disk('public')->delete($pathToRemove);
        }
        $chart->delete();
        return redirect()->route('admin.dashboard')->with('success', 'Sizing chart removed.');
    }

    public function updateSizingChartOrder(Request $request)
    {
        $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|exists:sizing_charts,id',
            'items.*.order' => 'nullable|integer',
        ]);

        foreach ($request->items as $item) {
            $order = isset($item['order']) && $item['order'] !== '' ? (int)$item['order'] : 0;
            SizingChart::where('id', $item['id'])->update(['sort_order' => $order]);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('admin.dashboard')->with('success', 'Sizing chart order updated successfully.');
    }

    // ─── TESTIMONIALS ────────────────────────────────────────────────────────────

    public function createTestimonial(Request $request)
    {
        $validated = $request->validate([
            'client_name'  => ['required', 'string', 'max:255'],
            'organization' => ['nullable', 'string', 'max:255'],
            'content'      => ['required', 'string'],
            'sort_order'   => ['required', 'integer'],
            'image'        => ['nullable', 'image', 'max:5120'], // 5MB max
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $path = \App\Services\ImageOptimizer::optimize($request->file('image'), 'testimonials');
            $imagePath = '/storage/' . $path;
        }

        Testimonial::create([
            'client_name'  => $validated['client_name'],
            'organization' => $validated['organization'],
            'content'      => $validated['content'],
            'sort_order'   => $validated['sort_order'],
            'image_path'   => $imagePath,
            'is_active'    => true,
        ]);

        return redirect()->route('admin.dashboard')->with('success', 'Testimonial added successfully.');
    }

    public function updateTestimonial(Request $request, Testimonial $testimonial)
    {
        $validated = $request->validate([
            'client_name'  => ['required', 'string', 'max:255'],
            'organization' => ['nullable', 'string', 'max:255'],
            'content'      => ['required', 'string'],
            'sort_order'   => ['required', 'integer'],
            'image'        => ['nullable', 'image', 'max:5120'],
            'is_active'    => ['nullable', 'boolean']
        ]);

        if ($request->hasFile('image')) {
            // Delete old image if exists
            if ($testimonial->image_path) {
                $pathToRemove = str_replace('/storage/', '', $testimonial->image_path);
                \Illuminate\Support\Facades\Storage::disk('public')->delete($pathToRemove);
            }
            $path = \App\Services\ImageOptimizer::optimize($request->file('image'), 'testimonials');
            $validated['image_path'] = '/storage/' . $path;
        }

        $validated['is_active'] = $request->has('is_active');

        $testimonial->update($validated);

        return redirect()->route('admin.dashboard')->with('success', 'Testimonial updated successfully.');
    }

    public function deleteTestimonial(Testimonial $testimonial)
    {
        if ($testimonial->image_path) {
            $pathToRemove = str_replace('/storage/', '', $testimonial->image_path);
            \Illuminate\Support\Facades\Storage::disk('public')->delete($pathToRemove);
        }
        $testimonial->delete();
        return redirect()->route('admin.dashboard')->with('success', 'Testimonial removed.');
    }

    // ─── HERO SETTINGS ────────────────────────────────────────────────────────────

    public function updateHeroSettings(Request $request)
    {
        $validated = $request->validate([
            'hero_subtitle' => ['required', 'string'],
            'hero_media'    => ['nullable', 'file', 'mimes:jpeg,png,jpg,gif,webp,mp4,mov,avi', 'max:20480'], // 20MB max
        ]);

        \App\Models\SiteSetting::updateOrCreate(
            ['key' => 'hero_subtitle'],
            ['value' => $validated['hero_subtitle']]
        );

        if ($request->hasFile('hero_media')) {
            $file = $request->file('hero_media');
            $mimeType = $file->getMimeType();
            $extension = strtolower($file->getClientOriginalExtension());
            $videoExtensions = ['mp4', 'mov', 'avi', 'webm', 'ogg', 'mkv'];
            
            $isImage = str_starts_with($mimeType, 'image/') || in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']);
            $isVideo = str_starts_with($mimeType, 'video/') || in_array($extension, $videoExtensions);

            if ($isImage || $isVideo) {
                // Delete old media if it exists
                $oldMediaPath = \App\Models\SiteSetting::where('key', 'hero_media_path')->value('value');
                if ($oldMediaPath) {
                    $pathToRemove = str_replace('/storage/', '', $oldMediaPath);
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($pathToRemove);
                }

                if ($isImage) {
                    $path = \App\Services\ImageOptimizer::optimize($file, 'hero');
                } else {
                    $path = $file->store('hero', 'public');
                }
                
                \App\Models\SiteSetting::updateOrCreate(
                    ['key' => 'hero_media_path'],
                    ['value' => '/storage/' . $path]
                );

                \App\Models\SiteSetting::updateOrCreate(
                    ['key' => 'hero_media_type'],
                    ['value' => $isVideo ? 'video' : 'image']
                );
            }
        }

        return redirect()->route('admin.dashboard')->with('success', 'Hero settings updated successfully.');
    }

    public function removeHeroMedia(Request $request)
    {
        $oldMediaPath = \App\Models\SiteSetting::where('key', 'hero_media_path')->value('value');
        if ($oldMediaPath) {
            $pathToRemove = str_replace('/storage/', '', $oldMediaPath);
            \Illuminate\Support\Facades\Storage::disk('public')->delete($pathToRemove);
            
            \App\Models\SiteSetting::where('key', 'hero_media_path')->delete();
            \App\Models\SiteSetting::where('key', 'hero_media_type')->delete();
        }

        return redirect()->route('admin.dashboard')->with('success', 'Hero media removed successfully.');
    }

    public function exportQuotesCSV(Request $request)
    {
        $quoteRequestsQuery = QuoteRequest::query();

        $allowedCampaignFilters = [
            QuoteRequest::CAMPAIGN_WEBSITE,
            QuoteRequest::CAMPAIGN_FREE_MOCKUP,
            QuoteRequest::CAMPAIGN_CANADIAN,
            QuoteRequest::CAMPAIGN_CARIBBEAN,
        ];
        if (in_array($request->input('quote_campaign'), $allowedCampaignFilters, true)) {
            $quoteRequestsQuery->campaignFilter($request->input('quote_campaign'));
        }

        if ($request->filled('quote_search')) {
            $qs = $request->input('quote_search');
            $quoteRequestsQuery->where(function ($q) use ($qs) {
                $q->where('organization_name', 'like', "%{$qs}%")
                  ->orWhere('first_name', 'like', "%{$qs}%")
                  ->orWhere('last_name', 'like', "%{$qs}%")
                  ->orWhere('email', 'like', "%{$qs}%")
                  ->orWhere('utm_campaign', 'like', "%{$qs}%");
            });
        }

        $quotes = $quoteRequestsQuery->latest()->get();
        $filename = "inquiries_export_" . date('Y-m-d_H-i') . ".csv";
        $handle = fopen('php://output', 'w');

        ob_start();
        // UTF-8 BOM for Microsoft Excel compatibility
        fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

        fputcsv($handle, [
            'ID',
            'Date Submitted',
            'Status',
            'Addressed By',
            'Addressed At',
            'Lead Source',
            'Organization Name',
            'Organization Type',
            'First Name',
            'Last Name',
            'Position / Title',
            'Email',
            'Phone',
            'Sport / Apparel Category',
            'Estimated Quantity',
            'Package Type',
            'Target Delivery Date',
            'TCA Sales Rep',
            'Design Vision & Notes',
            'UTM Source',
            'UTM Medium',
            'UTM Campaign',
            'UTM Term',
            'UTM Content',
        ]);

        foreach ($quotes as $quote) {
            $package = $quote->package_type ? ucwords(str_replace('_', ' ', $quote->package_type)) : '';
            $status = $quote->status ? ucfirst($quote->status) : 'New';
            $source = $quote->campaignLabel();

            fputcsv($handle, [
                $quote->id,
                $quote->created_at ? $quote->created_at->format('Y-m-d H:i:s') : '',
                $status,
                $quote->addressed_by ?? '',
                $quote->addressed_at ? $quote->addressed_at->format('Y-m-d H:i:s') : '',
                $source,
                $quote->organization_name ?? '',
                $quote->organization_type ?? '',
                $quote->first_name ?? '',
                $quote->last_name ?? '',
                $quote->position_title ?? '',
                $quote->email ?? '',
                $quote->phone ?? '',
                $quote->apparel_category ?? '',
                $quote->raw_quantity ?: $quote->estimated_quantity,
                $package,
                $quote->target_delivery_date ? $quote->target_delivery_date->format('Y-m-d') : '',
                $quote->sales_rep ?? '',
                $quote->design_vision ?? '',
                $quote->utm_source ?? '',
                $quote->utm_medium ?? '',
                $quote->utm_campaign ?? '',
                $quote->utm_term ?? '',
                $quote->utm_content ?? '',
            ]);
        }
        fclose($handle);

        $csv = ob_get_clean();

        return response($csv)
            ->header('Content-Type', 'text/csv; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    public function markQuoteAddressed(\App\Models\QuoteRequest $quoteRequest)
    {
        $user = auth()->user();
        $userName = trim(($user?->first_name ?? '') . ' ' . ($user?->last_name ?? '')) ?: ($user?->email ?? 'Admin');
        $quoteRequest->update([
            'status'       => 'addressed',
            'addressed_by' => $userName,
            'addressed_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Quote inquiry marked as addressed.');
    }

    public function unmarkQuoteAddressed(\App\Models\QuoteRequest $quoteRequest)
    {
        $quoteRequest->update([
            'status'       => 'new',
            'addressed_by' => null,
            'addressed_at' => null,
        ]);
        return redirect()->back()->with('success', 'Quote inquiry reverted to New.');
    }

    public function assignQuoteSalesRep(Request $request, \App\Models\QuoteRequest $quoteRequest)
    {
        $salesRepId = $request->input('sales_rep_id');
        if ($salesRepId === '' || $salesRepId === 'null') {
            $salesRepId = null;
        }

        $request->merge(['sales_rep_id' => $salesRepId]);

        $request->validate([
            'sales_rep_id' => 'nullable|exists:users,id',
        ]);

        $rep = $salesRepId ? User::find($salesRepId) : null;
        $updateData = [
            'sales_rep_id' => $rep?->id,
            'sales_rep'    => $rep ? trim("{$rep->first_name} {$rep->last_name}") : null,
        ];

        $wasMarkedAddressed = false;
        if ($rep && $quoteRequest->status !== 'addressed') {
            $user = auth()->user();
            $userName = trim(($user?->first_name ?? '') . ' ' . ($user?->last_name ?? '')) ?: ($user?->email ?? 'Admin');
            $updateData['status'] = 'addressed';
            $updateData['addressed_by'] = $userName;
            $updateData['addressed_at'] = now();
            $wasMarkedAddressed = true;
        }

        $quoteRequest->update($updateData);
        $quoteRequest->refresh();

        $newQuoteRequestsCount = \App\Models\QuoteRequest::where('status', 'new')->count();

        if ($request->wantsJson() || $request->ajax() || $request->expectsJson()) {
            return response()->json([
                'success'                  => true,
                'message'                  => $wasMarkedAddressed
                    ? 'TCA Agent assigned and inquiry marked as addressed.'
                    : 'TCA Agent assigned successfully.',
                'sales_rep_id'             => $quoteRequest->sales_rep_id,
                'sales_rep'                => $quoteRequest->sales_rep,
                'status'                   => $quoteRequest->status,
                'addressed_by'             => $quoteRequest->addressed_by,
                'addressed_at_human'       => $quoteRequest->addressed_at ? $quoteRequest->addressed_at->diffForHumans() : null,
                'was_marked_addressed'     => $wasMarkedAddressed,
                'new_quote_requests_count' => $newQuoteRequestsCount,
            ]);
        }

        return redirect()->back()->with(
            'success',
            $wasMarkedAddressed
                ? 'TCA Agent assigned and inquiry marked as addressed.'
                : 'TCA Agent assigned successfully.'
        );
    }

    public function deleteQuote(\App\Models\QuoteRequest $quoteRequest)
    {
        $quoteRequest->delete();
        return redirect()->back()->with('success', 'Quote inquiry deleted successfully.');
    }

    public function bulkDeleteQuotes(Request $request)
    {
        $validated = $request->validate([
            'quote_ids'   => ['required', 'array', 'min:1'],
            'quote_ids.*' => ['integer', 'exists:quote_requests,id'],
        ]);

        $deletedCount = QuoteRequest::whereIn('id', $validated['quote_ids'])->delete();

        $label = $deletedCount === 1 ? 'quote inquiry' : 'quote inquiries';

        return redirect()->back()->with('success', "{$deletedCount} {$label} deleted successfully.");
    }

    // ─── PUBLIC OUR TEAM ────────────────────────────────────────────────────────
    public function publicOurTeam(Request $request)
    {
        $query = SalesAgent::where('is_active', true);

        if ($request->filled('q')) {
            $q = $request->query('q');
            $query->where(function($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('title', 'like', "%{$q}%")
                    ->orWhere('state', 'like', "%{$q}%")
                    ->orWhere('country', 'like', "%{$q}%")
                    ->orWhere('bio', 'like', "%{$q}%");
            });
        }

        $agents = $query->orderBy('sort_order', 'asc')->get();

        // Separate US reps (has state) and International reps (no state, country is not 'USA' / 'US')
        $usAgents = $agents->filter(function($agent) {
            return !empty($agent->state) && in_array(strtoupper(trim($agent->country)), ['USA', 'US', '']);
        })->groupBy(function($agent) {
            return strtoupper(trim($agent->state));
        });

        $intlAgents = $agents->filter(function($agent) {
            $country = strtoupper(trim($agent->country));
            return !in_array($country, ['USA', 'US', '']) || empty($agent->state);
        })->groupBy(function($agent) {
            return strtoupper(trim($agent->country ?: 'USA'));
        });

        return view('our-team', compact('agents', 'usAgents', 'intlAgents'));
    }

    // ─── SALES AGENTS ADMIN CRUD ───────────────────────────────────────────────
    public function createSalesAgent(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'title' => 'required|string|max:255',
            'state' => 'nullable|string|max:255',
            'country' => 'required|string|max:255',
            'bio' => 'nullable|string',
            'image' => 'nullable|image|max:4096',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');

        if ($request->hasFile('image')) {
            $path = \App\Services\ImageOptimizer::optimize($request->file('image'), 'sales-agents');
            $validated['image_path'] = '/storage/' . $path;
        }

        SalesAgent::create($validated);

        return redirect()->route('admin.dashboard')->with('success', 'Sales agent added successfully.');
    }

    public function updateSalesAgent(Request $request, SalesAgent $agent)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'title' => 'required|string|max:255',
            'state' => 'nullable|string|max:255',
            'country' => 'required|string|max:255',
            'bio' => 'nullable|string',
            'image' => 'nullable|image|max:4096',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');

        if ($request->hasFile('image')) {
            if ($agent->image_path) {
                $pathToRemove = str_replace('/storage/', '', $agent->image_path);
                \Illuminate\Support\Facades\Storage::disk('public')->delete($pathToRemove);
            }
            $path = \App\Services\ImageOptimizer::optimize($request->file('image'), 'sales-agents');
            $validated['image_path'] = '/storage/' . $path;
        }

        $agent->update($validated);

        return redirect()->route('admin.dashboard')->with('success', 'Sales agent updated successfully.');
    }

    public function deleteSalesAgent(SalesAgent $agent)
    {
        $agent->delete();

        return redirect()->route('admin.dashboard')->with('success', 'Sales agent removed.');
    }

    public function bulkSortSalesAgents(Request $request)
    {
        $request->validate([
            'agents' => ['required', 'array'],
            'agents.*.sort_order' => ['required', 'integer'],
        ]);

        foreach ($request->agents as $agentId => $data) {
            $agent = SalesAgent::find($agentId);
            if ($agent) {
                $agent->update(['sort_order' => $data['sort_order']]);
            }
        }

        return redirect()->route('admin.dashboard')->with('success', 'Sales agents sort orders updated.');
    }

    public function editProfile(Request $request)
    {
        $user = auth()->user();
        return view('admin.profile', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'current_password' => ['required', 'string'],
            'new_password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if (!\Illuminate\Support\Facades\Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'The provided password does not match your current password.'])->withInput();
        }

        $user->email = $request->email;

        if ($request->filled('new_password')) {
            $user->password = \Illuminate\Support\Facades\Hash::make($request->new_password);
        }

        $user->save();

        return redirect()->route('admin.dashboard')->with('success', 'Credentials updated successfully.');
    }

    // ─── DYNAMIC LANDING PAGE SETTINGS ──────────────────────────────────────────

    public function updateLandingSettings(Request $request)
    {
        // 1. Process all text and select inputs (excluding CSRF and internal keys)
        $excludedKeys = ['_token', '_method'];
        foreach ($request->except($excludedKeys) as $key => $value) {
            if (!$request->hasFile($key) && is_string($value)) {
                SiteSetting::updateOrCreate(['key' => $key], ['value' => $value]);
            }
        }

        // 2. Process all uploaded file inputs dynamically
        foreach ($request->allFiles() as $fileKey => $file) {
            if ($file->isValid()) {
                $path = $file->store('landing', 'public');
                SiteSetting::updateOrCreate(['key' => $fileKey], ['value' => '/storage/' . $path]);
            }
        }

        return redirect()->route('admin.dashboard', ['tab' => 'landing_settings'])
            ->with('success', 'Landing page settings updated successfully.');
    }

    // ─── NEWS & MEDIA MANAGEMENT ────────────────────────────────────────────────

    public function createNewsArticle(Request $request)
    {
        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'category'    => 'required|string|max:100',
            'author'      => 'nullable|string|max:150',
            'summary'     => 'nullable|string|max:1000',
            'content'     => 'nullable|string',
            'video_url'   => 'nullable|url|max:500',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'gallery.*'   => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'cta_text'    => 'nullable|string|max:100',
            'cta_url'     => 'nullable|string|max:255',
            'is_featured' => 'nullable|boolean',
            'sort_order'  => 'nullable|integer',
        ]);

        $coverImagePath = null;
        if ($request->hasFile('cover_image')) {
            $coverImagePath = '/storage/' . $request->file('cover_image')->store('news', 'public');
        }

        $galleryPaths = [];
        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $file) {
                $galleryPaths[] = '/storage/' . $file->store('news/gallery', 'public');
            }
        }

        $article = NewsArticle::create([
            'title'          => $validated['title'],
            'slug'           => Str::slug($validated['title']) . '-' . strtolower(Str::random(5)),
            'category'       => $validated['category'],
            'author'         => $validated['author'] ?? 'The Commission Editorial',
            'summary'        => $validated['summary'] ?? null,
            'content'        => $validated['content'] ?? null,
            'cover_image'    => $coverImagePath,
            'video_url'      => $validated['video_url'] ?? null,
            'gallery_images' => $galleryPaths,
            'cta_text'       => $validated['cta_text'] ?? 'Request A Custom Quote',
            'cta_url'        => $validated['cta_url'] ?? '/quote',
            'published_at'   => now(),
            'is_featured'    => $request->boolean('is_featured'),
            'is_active'      => true,
            'sort_order'     => $validated['sort_order'] ?? 0,
        ]);

        return redirect()->route('admin.dashboard', ['tab' => 'news_articles'])
            ->with('success', 'News article created and published successfully!');
    }

    public function updateNewsArticle(Request $request, NewsArticle $article)
    {
        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'category'    => 'required|string|max:100',
            'author'      => 'nullable|string|max:150',
            'summary'     => 'nullable|string|max:1000',
            'content'     => 'nullable|string',
            'video_url'   => 'nullable|url|max:500',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'gallery.*'   => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'cta_text'    => 'nullable|string|max:100',
            'cta_url'     => 'nullable|string|max:255',
            'is_featured' => 'nullable|boolean',
            'is_active'   => 'nullable|boolean',
            'sort_order'  => 'nullable|integer',
        ]);

        if ($request->hasFile('cover_image')) {
            $validated['cover_image'] = '/storage/' . $request->file('cover_image')->store('news', 'public');
        }

        if ($request->hasFile('gallery')) {
            $gallery = $article->gallery_images ?? [];
            foreach ($request->file('gallery') as $file) {
                $gallery[] = '/storage/' . $file->store('news/gallery', 'public');
            }
            $validated['gallery_images'] = $gallery;
        }

        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : $article->is_active;

        $article->update($validated);

        return redirect()->route('admin.dashboard', ['tab' => 'news_articles'])
            ->with('success', 'News article updated successfully.');
    }

    public function deleteNewsArticle(NewsArticle $article)
    {
        $article->delete();
        return redirect()->route('admin.dashboard', ['tab' => 'news_articles'])
            ->with('success', 'News article deleted.');
    }
}
