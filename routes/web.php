<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\CoachController;
use App\Http\Controllers\QuoteRequestController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\SalesRepController;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\CoachMiddleware;
use App\Http\Middleware\SalesRepMiddleware;
use App\Http\Middleware\AdminOrSalesRepMiddleware;

// ─── Public UI ──────────────────────────────────────────────────────────────
Route::get('/', function () { 
    $landingCollections = \Illuminate\Support\Facades\Cache::remember('site_landing_collections', 300, function () {
        return \App\Models\LandingCollection::where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->orderBy('created_at', 'desc')
            ->get();
    });

    $testimonials = \Illuminate\Support\Facades\Cache::remember('site_landing_testimonials', 300, function () {
        return \App\Models\Testimonial::where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->limit(6)
            ->get();
    });
    
    // Ensure default articles exist so visitors always see live interactive stories
    try {
        if (\App\Models\NewsArticle::count() === 0) {
            (new \Database\Seeders\LandingPageSeeder())->run();
            \Illuminate\Support\Facades\Cache::forget('site_landing_news_articles');
        }
    } catch (\Throwable $e) {
        // Silently fallback if table doesn't exist during initial install
    }

    $newsArticles = \Illuminate\Support\Facades\Cache::remember('site_landing_news_articles', 300, function () {
        return \App\Models\NewsArticle::where('is_active', true)
            ->orderBy('is_featured', 'desc')
            ->orderBy('sort_order', 'asc')
            ->orderBy('published_at', 'desc')
            ->limit(6)
            ->get();
    });

    $landingSettings = \Illuminate\Support\Facades\Cache::remember('site_landing_settings_array', 300, function () {
        return \App\Models\SiteSetting::all()->pluck('value', 'key')->toArray();
    });

    $heroSettings = [
        'badge'               => $landingSettings['hero_badge'] ?? 'Official Team Uniforms & Fan Gear',
        'title'               => $landingSettings['hero_title'] ?? 'CUSTOM GEAR BUILT FOR THE COMMITTED',
        'subtitle'            => $landingSettings['hero_subtitle'] ?? 'Dominate the competition with elite performance apparel designed for champion athletes. Precision craftsmanship, fast 2–3 week turnaround, and dedicated online team stores.',
        'banner_image'        => $landingSettings['hero_banner_image'] ?? $landingSettings['hero_media_path'] ?? asset('images/hero-banner.jpeg'),
        'cta_primary_text'    => $landingSettings['hero_cta_primary_text'] ?? 'Request Free 3D Mockup',
        'cta_primary_url'     => $landingSettings['hero_cta_primary_url'] ?? '/quote',
        'cta_secondary_text'  => $landingSettings['hero_cta_secondary_text'] ?? 'Explore Collections',
        'cta_secondary_url'   => $landingSettings['hero_cta_secondary_url'] ?? route('catalog.index'),
    ];

    $proofSettings = [
        'heading'             => $landingSettings['proof_heading'] ?? 'From Vision to Victory: Concept to Reality',
        'subheading'          => $landingSettings['proof_subheading'] ?? 'Precision craftsmanship from 3D digital blueprint to final sublimated uniform.',
        'concept_image'       => $landingSettings['proof_concept_image'] ?? asset('images/concept-spartan.png'),
        'reality_image'       => $landingSettings['proof_reality_image'] ?? asset('images/reality-spartan.png'),
        'feature_1'           => $landingSettings['proof_feature_1'] ?? '1. Full Custom Graphics',
        'feature_2'           => $landingSettings['proof_feature_2'] ?? '2. Premium Moisture-Wicking Fabric',
        'feature_3'           => $landingSettings['proof_feature_3'] ?? '3. Reinforced Athletic Stitching',
    ];

    $teamStoreSettings = [
        'badge'               => $landingSettings['team_store_badge'] ?? 'COACH & PROGRAM PLATFORM',
        'heading'             => $landingSettings['team_store_heading'] ?? 'LAUNCH YOUR TEAM STORE',
        'subheading'          => $landingSettings['team_store_subheading'] ?? 'Empower your program with a custom online store that eliminates coach hassle and generates revenue.',
        'image'               => $landingSettings['team_store_image'] ?? asset('images/team store.png'),
        'step_1_image'        => $landingSettings['team_store_step_1_image'] ?? asset('images/design.jpeg'),
        'step_2_image'        => $landingSettings['team_store_step_2_image'] ?? asset('images/team store.png'),
        'step_3_image'        => $landingSettings['team_store_step_3_image'] ?? asset('images/direct order.jpeg'),
        'step_4_image'        => $landingSettings['team_store_step_4_image'] ?? asset('images/week production.jpeg'),
        'step_5_image'        => $landingSettings['team_store_step_5_image'] ?? asset('images/5.jpeg'),
        'bullet_1'            => $landingSettings['team_store_bullet_1'] ?? 'Streamlined Direct Ordering for Parents',
        'bullet_2'            => $landingSettings['team_store_bullet_2'] ?? 'Custom Fan Gear & Official Team Packages',
        'bullet_3'            => $landingSettings['team_store_bullet_3'] ?? 'Fast Direct-to-Door Delivery',
        'bullet_4'            => $landingSettings['team_store_bullet_4'] ?? 'Centralized Coach & Athletic Director Portal',
    ];

    return view('welcome', compact('landingCollections', 'testimonials', 'newsArticles', 'heroSettings', 'proofSettings', 'teamStoreSettings', 'landingSettings'));
});
Route::get('/news', [NewsController::class, 'index'])->name('news.index');
Route::get('/news/{slug}', [NewsController::class, 'show'])->name('news.show');

// Dynamic Open Graph Image Endpoints (Optimized < 300KB for WhatsApp, iMessage & Social Card previews)
Route::get('/og-image/home', [\App\Http\Controllers\OgImageController::class, 'home'])->name('og.home');
Route::get('/og-image/collection/{collection}', [\App\Http\Controllers\OgImageController::class, 'collection'])->name('og.collection');
Route::get('/og-image/news/{slug}', [\App\Http\Controllers\OgImageController::class, 'news'])->name('og.news');
Route::get('/og-image/store/{slug}', [\App\Http\Controllers\OgImageController::class, 'store'])->name('og.store');
Route::get('/testimonials', function () {
    $testimonials = \App\Models\Testimonial::where('is_active', true)
        ->orderBy('sort_order', 'asc')
        ->get();
    return view('testimonials.index', compact('testimonials'));
})->name('testimonials.index');
Route::get('/how-it-works', function () { return view('how-it-works'); })->name('how-it-works');
Route::get('/sizing-charts', function () { 
    $sizingCharts = \App\Models\SizingChart::where('is_active', true)->orderBy('sort_order', 'asc')->get();
    return view('sizing-charts', compact('sizingCharts')); 
})->name('sizing-charts');
Route::get('/our-team', [AdminController::class, 'publicOurTeam'])->name('our-team');
Route::get('/quote', [QuoteRequestController::class, 'show'])->name('quote.show');
Route::post('/quote', [QuoteRequestController::class, 'store'])->name('quote.store');
Route::get('/quote/success', function () { return view('quote_success'); })->name('quote.success');

// Unlisted Free Mockup Landing Page (Ad Campaign Traffic)
Route::get('/free-mockup', [QuoteRequestController::class, 'showLandingPage'])->name('landing.free-mockup');
Route::post('/free-mockup', [QuoteRequestController::class, 'storeLandingLead'])->name('landing.free-mockup.store');
Route::get('/free-mockup/thank-you', [QuoteRequestController::class, 'showThankYouPage'])->name('landing.free-mockup.thank-you');
Route::get('/thank-you', function () {
    return redirect()->route('landing.free-mockup.thank-you');
});
Route::get('/agent/dashboard', function () { return view('agent.dashboard'); });
Route::get('/catalog', function () {
    $selectedSport = request()->query('sport');
    $search = trim((string)request()->query('q', request()->query('search', '')));

    // Build collections query
    $collectionsQuery = \App\Models\DesignCollection::query();
    if ($selectedSport && $selectedSport !== 'All') {
        $collectionsQuery->where(function($query) use ($selectedSport) {
            $query->whereJsonContains('sports', $selectedSport)
                  ->orWhereHas('designs', function($q) use ($selectedSport) {
                      $q->where('sport', $selectedSport);
                  });
        });
    }

    if ($search !== '') {
        $collectionsQuery->where(function($query) use ($search) {
            $query->where('name', 'like', "%{$search}%");
            if (\DB::connection()->getDriverName() === 'mysql') {
                $query->orWhereRaw('CAST(sports AS CHAR) LIKE ?', ["%{$search}%"]);
            } else {
                $query->orWhere('sports', 'like', "%{$search}%");
            }
            $query->orWhereHas('designs', function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sport', 'like', "%{$search}%")
                  ->orWhere('type', 'like', "%{$search}%");
            });
        });
    }

    $collectionsPaginator = $collectionsQuery->orderBy('sort_order', 'asc')
        ->orderBy('created_at', 'desc')
        ->paginate(15, ['id', 'name', 'image_path', 'sports'], 'collection_page')
        ->withQueryString();

    // Single batch query to get sports for all paginated collections without loading full design objects
    $collectionIds = collect($collectionsPaginator->items())->pluck('id')->all();
    $sportsByCollection = \App\Models\DesignCatalog::whereIn('design_collection_id', $collectionIds)
        ->whereNotNull('sport')
        ->where('sport', '!=', '')
        ->select('design_collection_id', 'sport')
        ->distinct()
        ->get()
        ->groupBy('design_collection_id')
        ->map(function ($group) {
            return $group->pluck('sport')->toArray();
        });

    $collections = collect($collectionsPaginator->items())->map(function ($col) use ($sportsByCollection) {
        $designSports = $sportsByCollection->get($col->id, []);

        return (object)[
            'id' => $col->id,
            'name' => $col->name,
            'image' => $col->image_path,
            'sports' => array_values(array_unique(array_merge(
                is_array($col->sports) ? $col->sports : [],
                $designSports
            )))
        ];
    });

    // Build orphaned designs query
    $orphanedQuery = \App\Models\DesignCatalog::whereNull('design_collection_id');
    if ($selectedSport && $selectedSport !== 'All') {
        $orphanedQuery->where('sport', $selectedSport);
    }

    if ($search !== '') {
        $orphanedQuery->where(function($query) use ($search) {
            $query->where('name', 'like', "%{$search}%")
                  ->orWhere('sport', 'like', "%{$search}%")
                  ->orWhere('type', 'like', "%{$search}%");
        });
    }

    $orphanedDesigns = $orphanedQuery->orderBy('sort_order', 'asc')
        ->orderBy('created_at', 'desc')
        ->paginate(15, ['*'], 'orphaned_page')
        ->withQueryString();

    $allSports = config('sports.categories');

    return view('catalog.index', compact('collections', 'collectionsPaginator', 'orphanedDesigns', 'allSports', 'selectedSport', 'search'));
})->name('catalog.index');

Route::get('/catalog/{collection}', function (\Illuminate\Http\Request $request, $collection) {
    // Find the collection: try exact match first, then fallback to match without trailing dots/spaces
    $collectionModel = \App\Models\DesignCollection::where('name', $collection)->first();
    if (!$collectionModel) {
        $cleanCollection = rtrim($collection, '. ');
        $collectionModel = \App\Models\DesignCollection::where('name', $collection . '.')
            ->orWhere('name', $cleanCollection)
            ->orWhere('name', $cleanCollection . '.')
            ->orWhere('name', 'like', $cleanCollection . '%')
            ->first();
    }

    // Fallback to slug-based match (e.g. legacy-elite-runners-tc) using lightweight select
    if (!$collectionModel) {
        $matching = \App\Models\DesignCollection::select('id', 'name')->get()->first(function ($item) use ($collection) {
            return \Illuminate\Support\Str::slug($item->name) === \Illuminate\Support\Str::slug($collection);
        });
        if ($matching) {
            $collectionModel = \App\Models\DesignCollection::find($matching->id);
        }
    }

    if (!$collectionModel) {
        abort(404);
    }
    
    $selectedSport = $request->query('sport');
    $selectedTypes = $request->query('types', []);
    if (!is_array($selectedTypes)) {
        $selectedTypes = explode(',', $selectedTypes);
    }
    $selectedTypes = array_filter($selectedTypes);
    
    $designCatalogQuery = \App\Models\DesignCatalog::where('design_collection_id', $collectionModel->id);
    
    if (!empty($selectedSport)) {
        $designCatalogQuery->where('sport', $selectedSport);
    }
    
    if (!empty($selectedTypes)) {
        $designCatalogQuery->where(function ($query) use ($selectedTypes) {
            foreach ($selectedTypes as $type) {
                $query->orWhere('type', $type)
                      ->orWhereJsonContains('types', $type);
            }
        });
    }
    
    $designCatalog = $designCatalogQuery->orderBy('sort_order', 'asc')->orderBy('created_at', 'desc')->get();
    
    $availableSports = \App\Models\DesignCatalog::where('design_collection_id', $collectionModel->id)
        ->whereNotNull('sport')
        ->where('sport', '!=', '')
        ->distinct()
        ->orderBy('sport')
        ->pluck('sport');
        
    // Extract distinct types available in this collection
    $allCollectionDesigns = \App\Models\DesignCatalog::where('design_collection_id', $collectionModel->id)->get(['type', 'types']);
    $availableTypeKeys = [];
    foreach ($allCollectionDesigns as $d) {
        if ($d->type) {
            $availableTypeKeys[] = $d->type;
        }
        if (is_array($d->types)) {
            $availableTypeKeys = array_merge($availableTypeKeys, $d->types);
        }
    }
    $availableTypeKeys = array_unique($availableTypeKeys);
        
    $collection = $collectionModel->name;
        
    return view('catalog.show', compact('designCatalog', 'availableSports', 'selectedSport', 'selectedTypes', 'collection', 'availableTypeKeys'));
})->name('catalog.show')->where('collection', '.*');

// Public Team Stores (parent-facing, no auth)
Route::get('/store/search', [StoreController::class, 'search'])->name('store.search');
Route::get('/store/{slug}', [StoreController::class, 'show'])->name('store.show');
Route::post('/store/{slug}/order', [StoreController::class, 'submitOrder'])->name('store.order.submit');
Route::get('/store/{slug}/order', function ($slug) {
    return redirect()->route('store.show', $slug);
});
Route::post('/store/{slug}/order/{order}/pay', [StoreController::class, 'payOrder'])->name('store.order.pay');
Route::post('/store/{slug}/order/{order}/verify-pin', [StoreController::class, 'verifyOrderPin'])->name('store.order.verify-pin');
Route::post('/store/{slug}/order/{order}/update-sizes', [StoreController::class, 'updateOrderSizes'])->name('store.order.update-sizes');
Route::post('/store/{slug}/check-duplicate-email', [StoreController::class, 'checkDuplicateEmail'])->name('store.check-duplicate-email');
Route::get('/store/{slug}/order/success/{order}', [StoreController::class, 'checkoutSuccess'])->name('store.checkout.success');
Route::get('/store/{slug}/order/cancel/{order}', [StoreController::class, 'checkoutCancel'])->name('store.checkout.cancel');
Route::get('/store/{slug}/order/receipt/{order}', [StoreController::class, 'orderReceipt'])->name('store.order.receipt');

// Stripe Webhook (CSRF-exempt in bootstrap/app.php)
Route::post('/stripe/webhook', [\App\Http\Controllers\StripeWebhookController::class, 'handleWebhook'])->name('stripe.webhook');

// ─── Authentication ──────────────────────────────────────────────────────────
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,10');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ─── Internal Password Reset ─────────────────────────────────────────────────
Route::get('/forgot-password', [\App\Http\Controllers\InternalPasswordResetController::class, 'showVerifyForm'])->name('password.verify.form');
Route::get('/forgot-password/verify', function() { return redirect()->route('password.verify.form'); });
Route::post('/forgot-password/verify', [\App\Http\Controllers\InternalPasswordResetController::class, 'verifyIdentity'])->name('password.verify.submit');
Route::get('/forgot-password/reset', [\App\Http\Controllers\InternalPasswordResetController::class, 'showResetForm'])->name('password.reset.form');
Route::post('/forgot-password/reset', [\App\Http\Controllers\InternalPasswordResetController::class, 'updatePassword'])->name('password.update');

// ─── Notifications (auth) ────────────────────────────────────────────────────
Route::middleware(['auth'])->group(function () {
    Route::get('/notifications/unread', [\App\Http\Controllers\NotificationController::class, 'unread'])->name('notifications.unread');
    Route::post('/notifications/{id}/read', [\App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('notifications.readAll');
});

// ─── Coach Portal ────────────────────────────────────────────────────────────
Route::middleware(['auth', CoachMiddleware::class])->group(function () {
    Route::get('/coach/dashboard', [CoachController::class, 'dashboard'])->name('coach.dashboard');

    // Store management
    Route::get('/coach/store', function () {
        return redirect()->route('coach.dashboard');
    });
    Route::post('/coach/store', [CoachController::class, 'createStore'])->name('coach.store.create');
    Route::post('/coach/store/{store}/item', [CoachController::class, 'addStoreItem'])->name('coach.store.item.add');
    Route::post('/coach/item/{item}/remove', [CoachController::class, 'removeStoreItem'])->name('coach.store.item.remove');
    Route::post('/coach/item/{item}/markup', [CoachController::class, 'updateItemMarkup'])->name('coach.store.item.markup');
    Route::post('/coach/store/{store}/items/bulk-markup', [CoachController::class, 'updateBulkItemMarkup'])->name('coach.store.items.bulk-markup');
    Route::post('/coach/store/{store}/deadline', [CoachController::class, 'updateDeadline'])->name('coach.store.deadline');
    Route::post('/coach/store/{store}/roster/paste', [CoachController::class, 'addRosterPaste'])->name('coach.store.roster.paste');
    Route::post('/coach/store/{store}/roster/upload', [CoachController::class, 'addRosterUpload'])->name('coach.store.roster.upload');
    Route::get('/coach/store/{store}/export', [CoachController::class, 'exportOrderCSV'])->name('coach.store.export');
    Route::get('/coach/store/{store}/export-manufacturer', [CoachController::class, 'exportStoreManufacturerXlsx'])->name('coach.store.export-manufacturer');
    Route::post('/coach/store/{store}/submit', [CoachController::class, 'submitMasterOrder'])->name('coach.store.submit');
    Route::get('/coach/store/{store}/checkout/success', [CoachController::class, 'masterOrderCheckoutSuccess'])->name('coach.store.checkout.success');
    Route::get('/coach/store/{store}/checkout/cancel', [CoachController::class, 'masterOrderCheckoutCancel'])->name('coach.store.checkout.cancel');
    Route::post('/coach/store/{store}/batch/{batchId}/pay', [CoachController::class, 'payMasterOrderBatch'])->name('coach.store.batch.pay');
    Route::post('/coach/store/{store}/reopen', [CoachController::class, 'reopenStore'])->name('coach.store.reopen');
    Route::post('/coach/store/{store}/approve-pricing', [CoachController::class, 'approvePricing'])->name('coach.store.pricing.approve');
    Route::post('/coach/store/{store}/cover', [CoachController::class, 'updateCoverImage'])->name('coach.store.cover');
    Route::post('/coach/store/{store}/logo', [CoachController::class, 'updateStoreLogo'])->name('coach.store.logo');
    Route::post('/coach/store/{store}/description', [CoachController::class, 'updateDescription'])->name('coach.store.description');
    Route::post('/coach/profile/logo', [CoachController::class, 'updateProfileLogo'])->name('coach.profile.logo');

    // Coach can edit parent orders
    Route::get('/coach/order/{order}/edit', [CoachController::class, 'editOrder'])->name('coach.order.edit');
    Route::post('/coach/order/{order}/update', [CoachController::class, 'updateOrder'])->name('coach.order.update');
    Route::delete('/coach/order/{order}/delete', [CoachController::class, 'deleteOrder'])->name('coach.order.delete');

    // Direct Orders (No Team Store)
    Route::get('/coach/direct-order/submit', function () {
        return redirect()->route('coach.dashboard');
    });
    Route::post('/coach/direct-order/submit', [CoachController::class, 'submitDirectOrder'])->name('coach.direct-order.submit');
    Route::get('/coach/direct-order/finalize', function () {
        return redirect()->route('coach.dashboard');
    });
    Route::post('/coach/direct-order/finalize', [CoachController::class, 'finalizeDirectOrders'])->name('coach.direct-order.finalize');
    Route::get('/coach/direct-order/checkout/success', [CoachController::class, 'directOrderCheckoutSuccess'])->name('coach.direct-order.checkout.success');
    Route::get('/coach/direct-order/checkout/cancel', [CoachController::class, 'directOrderCheckoutCancel'])->name('coach.direct-order.checkout.cancel');
    Route::get('/coach/direct-order/export/{batchId}', [CoachController::class, 'exportDirectOrderBatch'])->name('coach.direct-order.export');
    Route::get('/coach/direct-order/export-manufacturer/{batchId}', [CoachController::class, 'exportDirectOrderBatchManufacturerXlsx'])->name('coach.direct-order.export-manufacturer');
    Route::post('/coach/direct-order/archive/{batchId}', [CoachController::class, 'archiveDirectOrderBatch'])->name('coach.direct-order.archive');
});

// ─── Sales Representative / Partner Portal ──────────────────────────────────
Route::middleware(['auth', SalesRepMiddleware::class])->group(function () {
    Route::get('/rep/dashboard', [SalesRepController::class, 'dashboard'])->name('rep.dashboard');
    Route::post('/rep/client', [SalesRepController::class, 'createClient'])->name('rep.client.create');
    Route::get('/rep/store/{store}/export', [SalesRepController::class, 'exportStoreCSV'])->name('rep.store.export');
    Route::get('/rep/ledger/export', [SalesRepController::class, 'exportLedgerCSV'])->name('rep.ledger.export');
    Route::post('/rep/quote/{quoteRequest}/mark-addressed', [SalesRepController::class, 'markInquiryAddressed'])->name('rep.quote.mark-addressed');
    Route::post('/rep/quote/{quoteRequest}/unmark-addressed', [SalesRepController::class, 'unmarkInquiryAddressed'])->name('rep.quote.unmark-addressed');

    // Agent Lead Hub (Manual Lead Entry, Pipeline Status, Comments, Expanded Lead View)
    Route::post('/rep/inquiries', [SalesRepController::class, 'storeInquiry'])->name('rep.inquiries.store');
    Route::get('/rep/inquiries/export', [SalesRepController::class, 'exportInquiriesXlsx'])->name('rep.inquiries.export');
    Route::get('/rep/inquiries/{quoteRequest}', [SalesRepController::class, 'showInquiry'])->name('rep.inquiries.show');
    Route::delete('/rep/inquiries/{quoteRequest}', [SalesRepController::class, 'deleteInquiry'])->name('rep.inquiries.delete');
    Route::post('/rep/inquiries/{quoteRequest}/update', [SalesRepController::class, 'updateInquiry'])->name('rep.inquiries.update');
    Route::post('/rep/inquiries/{quoteRequest}/lead-status', [SalesRepController::class, 'updateInquiryLeadStatus'])->name('rep.inquiries.lead-status');
    Route::post('/rep/inquiries/{quoteRequest}/comments', [SalesRepController::class, 'addInquiryComment'])->name('rep.inquiries.comments.store');
});

// ─── Admin Portal ────────────────────────────────────────────────────────────
Route::middleware(['auth', AdminMiddleware::class])->group(function () {
    Route::get('/admin/dashboard', [AdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::get('/admin/profile', [AdminController::class, 'editProfile'])->name('admin.profile.edit');
    Route::post('/admin/profile', [AdminController::class, 'updateProfile'])->name('admin.profile.update');

    // Coach CRUD
    Route::get('/admin/coaches/export', [AdminController::class, 'exportCoaches'])->name('admin.coaches.export');
    Route::post('/admin/coach/{user}/payment-mode', [AdminController::class, 'updateCoachPaymentMode'])->name('admin.coach.payment-mode');
    Route::delete('/admin/coach/{user}/delete', [AdminController::class, 'deleteCoach'])->name('admin.coach.delete');
});

// ─── Design Catalog, Coaches & Store Management (Accessible to Super Admin & Sales Reps/Agents) ───
Route::middleware(['auth', AdminOrSalesRepMiddleware::class])->group(function () {
    // Coach Editing & Password Reset (Authorized reps can edit their assigned coaches)
    Route::get('/admin/coach/{user}/edit', [AdminController::class, 'editCoach'])->name('admin.coach.edit');
    Route::post('/admin/coach/{user}/update', [AdminController::class, 'updateCoach'])->name('admin.coach.update');
    Route::post('/admin/coach/{user}/reset-password', [AdminController::class, 'resetCoachPassword'])->name('admin.coach.reset-password');

    // Design catalog management
    Route::post('/admin/design/bulk-sort', [AdminController::class, 'bulkSortDesigns'])->name('admin.design.bulk-sort');
    Route::post('/admin/design/bulk-assign', [AdminController::class, 'bulkAssignDesigns'])->name('admin.design.bulk-assign');
    Route::delete('/admin/design/bulk-delete', [AdminController::class, 'bulkDeleteDesigns'])->name('admin.design.bulk-delete');
    Route::post('/admin/design', [AdminController::class, 'createDesign'])->name('admin.design.create');
    Route::put('/admin/design/{design}', [AdminController::class, 'updateDesign'])->name('admin.design.update');
    Route::get('/admin/design/{design}', function () {
        return auth()->user()->isSalesRep() && !auth()->user()->isAdmin()
            ? redirect()->route('rep.dashboard')
            : redirect()->route('admin.dashboard');
    });
    Route::delete('/admin/design/{design}', [AdminController::class, 'deleteDesign'])->name('admin.design.delete');
    Route::post('/admin/design/{design}/assign-to-coach-profile', [AdminController::class, 'assignToCoachProfile'])->name('admin.design.assign-to-coach-profile');
    Route::get('/admin/design/{design}/assign-to-coach-profile', function () {
        $dest = auth()->user()->isSalesRep() && !auth()->user()->isAdmin() ? 'rep.dashboard' : 'admin.dashboard';
        return redirect()->route($dest)->with('error', 'Your session expired or you refreshed a form submission. Please try assigning the design again.');
    });

    // Design collections management
    Route::post('/admin/design-collections', [AdminController::class, 'createDesignCollection'])->name('admin.design-collection.create');
    Route::post('/admin/design-collections/bulk-update', [AdminController::class, 'bulkUpdateDesignCollections'])->name('admin.design-collection.bulk-update');
    Route::put('/admin/design-collections/{collection}', [AdminController::class, 'updateDesignCollection'])->name('admin.design-collection.update');
    Route::delete('/admin/design-collections/{collection}', [AdminController::class, 'deleteDesignCollection'])->name('admin.design-collection.delete');

    // Collection Items Management
    Route::get('/admin/design-collections/{collection}/manage', [AdminController::class, 'manageCollection'])->name('admin.design-collection.manage');
    Route::post('/admin/design-collections/{collection}/add-item', [AdminController::class, 'addDesignToCollection'])->name('admin.design-collection.add-item');
    Route::post('/admin/design-collections/{collection}/remove-item/{design}', [AdminController::class, 'removeDesignFromCollection'])->name('admin.design-collection.remove-item');
    Route::post('/admin/design-collections/{collection}/bulk-sort', [AdminController::class, 'updateCollectionDesignsSort'])->name('admin.design-collection.bulk-sort');

    // Assign designs to coaches
    Route::post('/admin/coach/{coach}/assign-design', [AdminController::class, 'assignDesign'])->name('admin.coach.assign-design');
    Route::delete('/admin/coach/{coach}/remove-design/{design}', [AdminController::class, 'removeDesign'])->name('admin.coach.remove-design');

    // Store Editing & Management (Authorized reps can manage stores associated with their coaches)
    Route::get('/admin/stores/{store}/edit', [AdminController::class, 'editStore'])->name('admin.store.edit');
    Route::post('/admin/stores/{store}/update', [AdminController::class, 'updateStore'])->name('admin.store.update');
    Route::post('/admin/stores/{store}/payment-mode', [AdminController::class, 'updateStorePaymentMode'])->name('admin.store.payment-mode');
    Route::post('/admin/stores/{store}/pricing', [AdminController::class, 'updateStorePricing'])->name('admin.store.pricing.update');
    Route::post('/admin/stores/{store}/items/sort', [AdminController::class, 'updateStoreItemsSort'])->name('admin.store.items.sort');
    Route::post('/admin/stores/{store}/cover', [AdminController::class, 'updateCoverImage'])->name('admin.store.cover');
    Route::post('/admin/stores/{store}/logo', [AdminController::class, 'updateStoreLogo'])->name('admin.store.logo');
    Route::post('/admin/stores/{store}/item', [AdminController::class, 'addStoreItem'])->name('admin.store.item.add');
    Route::post('/admin/stores/item/{item}/remove', [AdminController::class, 'removeStoreItem'])->name('admin.store.item.remove');
    Route::post('/admin/stores/{store}/package/{package}/attach', [AdminController::class, 'attachPackageComponent'])->name('admin.store.package.attach');
    Route::post('/admin/stores/{store}/package/{package}/map-pieces', [AdminController::class, 'updatePackagePieceMapping'])->name('admin.store.package.map-pieces');
    Route::post('/admin/stores/{store}/package/{package}/reassign-gender-orders', [AdminController::class, 'reassignPackageGenderOrders'])->name('admin.store.package.reassign-gender-orders');
    Route::delete('/admin/stores/{store}/package/{package}/detach/{component}', [AdminController::class, 'detachPackageComponent'])->name('admin.store.package.detach');
    Route::get('/admin/stores/{store}/export', [AdminController::class, 'exportOrderCSV'])->name('admin.stores.export');
    Route::get('/admin/stores/{store}/export-aggregate', [AdminController::class, 'exportStoreAggregationCSV'])->name('admin.stores.export-aggregate');
    Route::get('/admin/stores/{store}/export-manufacturer', [AdminController::class, 'exportStoreManufacturerXlsx'])->name('admin.stores.export-manufacturer');
    Route::post('/admin/stores/{store}/batches/status', [AdminController::class, 'updateStoreBatchesStatus'])->name('admin.stores.batches.status.update');
    Route::post('/admin/stores/{store}/finalize-batch', [AdminController::class, 'finalizeStoreBatch'])->name('admin.stores.finalize-batch');
    Route::post('/admin/stores/{store}/sync-stripe', [AdminController::class, 'syncStoreStripePayments'])->name('admin.stores.sync-stripe');
    Route::get('/admin/direct-batch/{batch_id}', [AdminController::class, 'showDirectBatch'])->name('admin.direct-batch.show');
    Route::get('/admin/batch/{batch_id}/export', [AdminController::class, 'exportBatchCSV'])->name('admin.batch.export');
    Route::get('/admin/batch/{batch_id}/export-aggregate', [AdminController::class, 'exportBatchAggregationCSV'])->name('admin.batch.export-aggregate');
    Route::get('/admin/batch/{batch_id}/export-manufacturer', [AdminController::class, 'exportBatchManufacturerXlsx'])->name('admin.batch.export-manufacturer');
    Route::post('/admin/batch/{batch_id}/status', [AdminController::class, 'updateBatchStatus'])->name('admin.batch.status.update');

    // Order editing (Authorized reps can edit orders belonging to their assigned coaches/stores)
    Route::get('/admin/order/{order}/edit', [AdminController::class, 'editOrder'])->name('admin.order.edit');
    Route::post('/admin/order/{order}/update', [AdminController::class, 'updateOrder'])->name('admin.order.update');
});

// ─── Super Admin Exclusive Controls ──────────────────────────────────────────
Route::middleware(['auth', AdminMiddleware::class])->group(function () {

    // Store controls
    Route::post('/admin/stores/bulk-sort', [AdminController::class, 'updateStoresSortOrder'])->name('admin.stores.bulk-sort');
    Route::post('/admin/stores', [AdminController::class, 'createCampaignStore'])->name('admin.stores.create');
    Route::post('/admin/stores/{store}/approve', [AdminController::class, 'approveStore'])->name('admin.stores.approve');
    Route::post('/admin/stores/{store}/decline', [AdminController::class, 'declineStore'])->name('admin.stores.decline');
    Route::post('/admin/stores/{store}/archive', [AdminController::class, 'archiveStore'])->name('admin.stores.archive');
    Route::post('/admin/stores/{store}/unarchive', [AdminController::class, 'unarchiveStore'])->name('admin.stores.unarchive');
    Route::delete('/admin/stores/{store}/delete', [AdminController::class, 'deleteArchivedStore'])->name('admin.stores.delete');
    Route::post('/admin/direct-batch/{batch_id}/store', [AdminController::class, 'updateDirectBatchStore'])->name('admin.direct-batch.store.update');
    Route::post('/admin/batches/bulk-status', [AdminController::class, 'bulkUpdateBatchStatus'])->name('admin.batches.bulk-status');
    Route::post('/admin/direct-batch/{batch_id}/mark-addressed', [AdminController::class, 'markDirectBatchAddressed'])->name('admin.direct-batch.mark-addressed');
    Route::post('/admin/store-batch/{batch_id}/mark-addressed', [AdminController::class, 'markStoreBatchAddressed'])->name('admin.store-batch.mark-addressed');
    Route::delete('/admin/archived-orders/{batch_id}', [AdminController::class, 'deleteArchivedOrderBatch'])->name('admin.archived-orders.delete');
    Route::post('/admin/stores/bulk-payment-mode', [AdminController::class, 'bulkUpdateStorePaymentMode'])->name('admin.stores.bulk-payment-mode');

    // Order deletion (Super Admin only)
    Route::delete('/admin/order/{order}/delete', [AdminController::class, 'deleteOrder'])->name('admin.order.delete');

    // Landing Page Collections
    Route::post('/admin/landing-collections/bulk-sort', [AdminController::class, 'bulkSortLandingCollections'])->name('admin.landing.bulk-sort');
    Route::post('/admin/landing-collections', [AdminController::class, 'createCollection'])->name('admin.landing.create');
    Route::put('/admin/landing-collections/{collection}', [AdminController::class, 'updateCollection'])->name('admin.landing.update');
    Route::delete('/admin/landing-collections/{collection}', [AdminController::class, 'deleteCollection'])->name('admin.landing.delete');

    // Sizing Charts Management
    Route::post('/admin/sizing-charts/bulk-sort', [AdminController::class, 'updateSizingChartOrder'])->name('admin.sizing-charts.bulk-sort');
    Route::post('/admin/sizing-charts', [AdminController::class, 'createSizingChart'])->name('admin.sizing-charts.create');
    Route::put('/admin/sizing-charts/{chart}', [AdminController::class, 'updateSizingChart'])->name('admin.sizing-charts.update');
    Route::delete('/admin/sizing-charts/{chart}', [AdminController::class, 'deleteSizingChart'])->name('admin.sizing-charts.delete');
    Route::get('/admin/sizing-charts', function () {
        return redirect()->route('admin.dashboard');
    });
    Route::get('/admin/sizing-charts/{chart}', function () {
        return redirect()->route('admin.dashboard');
    });



    // Hero Settings
    Route::post('/admin/hero-settings', [AdminController::class, 'updateHeroSettings'])->name('admin.hero-settings.update');
    Route::post('/admin/hero-settings/remove-media', [AdminController::class, 'removeHeroMedia'])->name('admin.hero-settings.remove-media');

    // Testimonials
    Route::post('/admin/testimonials/bulk-sort', [AdminController::class, 'bulkSortTestimonials'])->name('admin.testimonials.bulk-sort');
    Route::post('/admin/testimonials', [AdminController::class, 'createTestimonial'])->name('admin.testimonials.create');
    Route::put('/admin/testimonials/{testimonial}', [AdminController::class, 'updateTestimonial'])->name('admin.testimonials.update');
    Route::delete('/admin/testimonials/{testimonial}', [AdminController::class, 'deleteTestimonial'])->name('admin.testimonials.delete');

    // Quotes
    Route::get('/admin/quotes/export', [AdminController::class, 'exportQuotesCSV'])->name('admin.quotes.export');
    Route::delete('/admin/quotes/bulk-delete', [AdminController::class, 'bulkDeleteQuotes'])->name('admin.quotes.bulk-delete');
    Route::post('/admin/quote/{quoteRequest}/mark-addressed', [AdminController::class, 'markQuoteAddressed'])->name('admin.quote.mark-addressed');
    Route::post('/admin/quotes/{quoteRequest}/mark-addressed', [AdminController::class, 'markQuoteAddressed'])->name('admin.quotes.mark-addressed');
    Route::post('/admin/quote/{quoteRequest}/unmark-addressed', [AdminController::class, 'unmarkQuoteAddressed'])->name('admin.quote.unmark-addressed');
    Route::post('/admin/quotes/{quoteRequest}/unmark-addressed', [AdminController::class, 'unmarkQuoteAddressed'])->name('admin.quotes.unmark-addressed');
    Route::post('/admin/quote/{quoteRequest}/assign-rep', [AdminController::class, 'assignQuoteSalesRep'])->name('admin.quote.assign-rep');
    Route::post('/admin/quotes/{quoteRequest}/assign-rep', [AdminController::class, 'assignQuoteSalesRep'])->name('admin.quotes.assign-rep');
    Route::delete('/admin/quote/{quoteRequest}', [AdminController::class, 'deleteQuote'])->name('admin.quote.delete');
    Route::delete('/admin/quotes/{quoteRequest}', [AdminController::class, 'deleteQuote'])->name('admin.quotes.delete');

    // Landing Page CMS Settings
    Route::post('/admin/landing-settings', [AdminController::class, 'updateLandingSettings'])->name('admin.landing.settings.update');

    // News & Media Management
    Route::post('/admin/news', [AdminController::class, 'createNewsArticle'])->name('admin.news.create');
    Route::post('/admin/news/{article}/update', [AdminController::class, 'updateNewsArticle'])->name('admin.news.update');
    Route::delete('/admin/news/{article}/delete', [AdminController::class, 'deleteNewsArticle'])->name('admin.news.delete');

    // Sales Agents Admin CRUD
    Route::post('/admin/sales-agents', [AdminController::class, 'createSalesAgent'])->name('admin.sales-agent.create');
    Route::put('/admin/sales-agents/{agent}', [AdminController::class, 'updateSalesAgent'])->name('admin.sales-agent.update');
    Route::delete('/admin/sales-agents/{agent}', [AdminController::class, 'deleteSalesAgent'])->name('admin.sales-agent.delete');
    Route::post('/admin/sales-agents/bulk-sort', [AdminController::class, 'bulkSortSalesAgents'])->name('admin.sales-agent.bulk-sort');

    // Sales Reps & Financial Tariffs Admin CRUD
    Route::get('/admin/sales-reps/{user}', [AdminController::class, 'showSalesRepUser'])
        ->name('admin.sales-rep.show')
        ->missing(function () {
            return redirect()->route('admin.dashboard', ['tab' => 'coaches'])
                ->with('error', 'Sales Partner profile not found.');
        });
    Route::post('/admin/sales-reps', [AdminController::class, 'createSalesRepUser'])->name('admin.sales-rep.create');
    Route::post('/admin/sales-reps/{user}/update', [AdminController::class, 'updateSalesRepUser'])->name('admin.sales-rep.update');
    Route::post('/admin/sales-reps/{user}/archive', [AdminController::class, 'archiveSalesRepUser'])->name('admin.sales-rep.archive');
    Route::post('/admin/sales-reps/{user}/unarchive', [AdminController::class, 'unarchiveSalesRepUser'])->name('admin.sales-rep.unarchive');
    Route::post('/admin/sales-reps/{user}/avatar', [AdminController::class, 'updateSalesRepAvatar'])->name('admin.sales-rep.avatar');
    Route::post('/admin/sales-reps/{user}/unassign-coach/{coach}', [AdminController::class, 'unassignCoachFromSalesRep'])->name('admin.sales-rep.unassign-coach');
    Route::post('/admin/order/{order}/financials', [AdminController::class, 'updateOrderFinancials'])->name('admin.order.financials.update');
    Route::post('/admin/orders/{order}/archive', [AdminController::class, 'archiveOrder'])->name('admin.orders.archive');
    Route::post('/admin/orders/{order}/unarchive', [AdminController::class, 'unarchiveOrder'])->name('admin.orders.unarchive');
    Route::post('/admin/order-batches/{batchId}/archive', [AdminController::class, 'archiveOrderBatch'])->name('admin.order-batches.archive');
    Route::post('/admin/order-batches/{batchId}/unarchive', [AdminController::class, 'unarchiveOrderBatch'])->name('admin.order-batches.unarchive');
    Route::post('/admin/direct-batch/{batch_id}/financials', [AdminController::class, 'updateBatchFinancials'])->name('admin.direct-batch.financials.update');
});
Route::post('/coach/store/{store}/blast', [App\Http\Controllers\CoachController::class, 'sendReminderBlast'])->name('coach.store.blast')->middleware(['auth', \App\Http\Middleware\CoachMiddleware::class]);
Route::delete('/coach/store/{store}/roster/{roster}', [App\Http\Controllers\CoachController::class, 'removeRoster'])->name('coach.store.roster.remove')->middleware(['auth', \App\Http\Middleware\CoachMiddleware::class]);
