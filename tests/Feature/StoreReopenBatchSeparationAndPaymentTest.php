<?php

namespace Tests\Feature;

use App\Models\ParentOrder;
use App\Models\TeamStore;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreReopenBatchSeparationAndPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_archiving_last_finalized_batch_reopens_store_for_parents()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $coach = User::factory()->create(['role' => 'coach']);

        $store = TeamStore::create([
            'user_id' => $coach->id,
            'name' => 'Bronx Tigers',
            'slug' => 'bronx-tigers',
            'status' => 'submitted_to_admin',
            'pricing_approved' => true,
            'payment_mode' => 'online',
            'order_deadline' => now()->addDays(4),
        ]);

        $order = ParentOrder::create([
            'team_store_id' => $store->id,
            'batch_id' => 'batch-bronx-1',
            'order_type' => 'store',
            'athlete_first_name' => 'Marcus',
            'athlete_last_name' => 'Runner',
            'parent_email' => 'parent@bronx.test',
            'gender' => 'Mens / Boys',
            'items_json' => [['name' => 'Uniform', 'qty' => 1, 'retail_price' => 85]],
            'status' => 'Submitted to Admin',
            'payment_status' => 'paid',
            'subtotal' => 85.00,
            'total_paid' => 85.00,
            'submitted_at' => now(),
        ]);

        // Before archiving, store is closed
        $this->assertTrue($store->fresh()->isClosed());

        // Admin archives the batch
        $response = $this->actingAs($admin)->post(route('admin.order-batches.archive', 'batch-bronx-1'));
        $response->assertRedirect();

        $this->assertTrue((bool) $order->fresh()->is_archived);
        $this->assertEquals('approved', $store->fresh()->status);
        $this->assertFalse($store->fresh()->isClosed());
    }

    public function test_extending_deadline_on_store_with_no_active_batches_reopens_store()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $coach = User::factory()->create(['role' => 'coach']);

        $store = TeamStore::create([
            'user_id' => $coach->id,
            'name' => 'Optimized Track Club',
            'slug' => 'optimized-track-club',
            'status' => 'submitted_to_admin',
            'pricing_approved' => true,
            'payment_mode' => 'online',
            'order_deadline' => now()->subDay(),
        ]);

        // Only archived batch exists
        ParentOrder::create([
            'team_store_id' => $store->id,
            'batch_id' => 'batch-opt-archived',
            'order_type' => 'store',
            'athlete_first_name' => 'Alex',
            'athlete_last_name' => 'Sprinter',
            'parent_email' => 'alex@opt.test',
            'gender' => 'Mens / Boys',
            'items_json' => [['name' => 'Singlet', 'qty' => 1, 'retail_price' => 50]],
            'status' => 'Submitted to Admin',
            'payment_status' => 'paid',
            'is_archived' => true,
            'subtotal' => 50.00,
            'total_paid' => 50.00,
        ]);

        // Admin extends deadline without manually switching status dropdown
        $newDeadline = now()->addDays(5)->format('Y-m-d');
        $response = $this->actingAs($admin)->post(route('admin.store.update', $store), [
            'name' => $store->name,
            'status' => 'submitted_to_admin',
            'pricing_approved' => 1,
            'payment_mode' => 'online',
            'order_deadline' => $newDeadline,
            'order_deadline_time' => '23:59',
        ]);

        $response->assertRedirect();
        $this->assertEquals('approved', $store->fresh()->status);
        $this->assertFalse($store->fresh()->isClosed());
    }

    public function test_master_order_submission_excludes_direct_draft_orders()
    {
        $coach = User::factory()->create(['role' => 'coach']);

        $store = TeamStore::create([
            'user_id' => $coach->id,
            'name' => 'Blue Chip Athletics',
            'slug' => 'blue-chip-athletics',
            'status' => 'approved',
            'pricing_approved' => true,
            'payment_mode' => 'check',
        ]);

        $storeOrder = ParentOrder::create([
            'team_store_id' => $store->id,
            'order_type' => 'store',
            'athlete_first_name' => 'Jordan',
            'athlete_last_name' => 'Track',
            'parent_email' => 'jordan@bluechip.test',
            'gender' => 'Mens / Boys',
            'items_json' => [['name' => 'Jersey', 'qty' => 1, 'retail_price' => 60]],
            'status' => 'Submitted',
            'payment_status' => 'not_applicable',
            'subtotal' => 60.00,
        ]);

        $directDraft = ParentOrder::create([
            'user_id' => $coach->id,
            'team_store_id' => $store->id,
            'order_type' => 'direct',
            'athlete_first_name' => 'Bulk',
            'athlete_last_name' => 'Order',
            'gender' => 'Mens / Boys',
            'items_json' => [['name' => 'Warmup', 'qty' => 2, 'retail_price' => 90]],
            'status' => 'Draft',
            'payment_status' => 'pending_payment',
            'subtotal' => 180.00,
        ]);

        $this->actingAs($coach)->post(route('coach.store.submit', $store), [
            'shipping_address' => '100 Track Way, Atlanta, GA 30301',
        ])->assertRedirect(route('coach.dashboard'));

        $this->assertNotNull($storeOrder->fresh()->batch_id);
        $this->assertEquals('Submitted to Admin', $storeOrder->fresh()->status);

        // Direct draft must remain untouched
        $this->assertNull($directDraft->fresh()->batch_id);
        $this->assertEquals('Draft', $directDraft->fresh()->status);
    }

    public function test_mixed_legacy_batch_is_not_duplicated_in_finalized_direct_orders()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $coach = User::factory()->create(['role' => 'coach']);

        $store = TeamStore::create([
            'user_id' => $coach->id,
            'name' => 'Blue Chip Athletics',
            'slug' => 'blue-chip-legacy',
            'status' => 'submitted_to_admin',
            'pricing_approved' => true,
            'payment_mode' => 'in_house',
        ]);

        $sharedBatchId = 'legacy-mixed-batch-123';

        ParentOrder::create([
            'team_store_id' => $store->id,
            'batch_id' => $sharedBatchId,
            'order_type' => 'store',
            'athlete_first_name' => 'Athlete',
            'athlete_last_name' => 'One',
            'parent_email' => 'a1@bluechip.test',
            'gender' => 'Mens / Boys',
            'items_json' => [['name' => 'Singlet', 'qty' => 1, 'retail_price' => 50]],
            'status' => 'Submitted to Admin',
            'payment_status' => 'paid',
            'subtotal' => 50.00,
            'total_paid' => 50.00,
            'submitted_at' => now(),
        ]);

        ParentOrder::create([
            'user_id' => $coach->id,
            'team_store_id' => $store->id,
            'batch_id' => $sharedBatchId,
            'order_type' => 'direct',
            'athlete_first_name' => 'Bulk',
            'athlete_last_name' => 'Draft',
            'gender' => 'Mens / Boys',
            'items_json' => [['name' => 'Singlet', 'qty' => 1, 'retail_price' => 50]],
            'status' => 'Submitted to Admin',
            'payment_status' => 'paid',
            'subtotal' => 50.00,
            'total_paid' => 50.00,
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        $masterBatches = $response->viewData('finalizedStoreBatches');
        $directBatches = $response->viewData('finalizedDirectOrderBatches');

        $this->assertTrue($masterBatches->has($sharedBatchId));
        $this->assertFalse($directBatches->has($sharedBatchId));
    }

    public function test_archived_check_store_does_not_waive_payment_for_active_non_check_store_direct_orders()
    {
        config(['services.stripe.secret' => '']);

        $coach = User::factory()->create(['role' => 'coach']);

        // Old archived store set to Pay by Check
        TeamStore::create([
            'user_id' => $coach->id,
            'name' => 'Old Archived Check Store',
            'slug' => 'old-archived-check-store',
            'status' => 'submitted_to_admin',
            'pricing_approved' => true,
            'payment_mode' => 'check',
            'is_archived' => true,
        ]);

        // Active store set to Online (Stripe)
        $activeStore = TeamStore::create([
            'user_id' => $coach->id,
            'name' => 'Current Stripe Store',
            'slug' => 'current-stripe-store',
            'status' => 'approved',
            'pricing_approved' => true,
            'payment_mode' => 'online',
            'is_archived' => false,
        ]);

        $draft = ParentOrder::create([
            'user_id' => $coach->id,
            'team_store_id' => $activeStore->id,
            'order_type' => 'direct',
            'athlete_first_name' => 'Bulk',
            'athlete_last_name' => 'Order',
            'gender' => 'Mens / Boys',
            'items_json' => [['name' => 'Jersey', 'qty' => 1, 'unit_price' => 50]],
            'status' => 'Draft',
            'payment_status' => 'pending_payment',
            'subtotal' => 50.00,
        ]);

        $response = $this->actingAs($coach)
            ->withSession(['active_coach_store_id' => $activeStore->id])
            ->post(route('coach.direct-order.finalize'), [
                'shipping_address' => '500 Main St, Miami, FL 33101',
            ]);

        $response->assertRedirect(route('coach.dashboard'));
        // Should NOT take the Pay by Check (not_applicable) path
        $this->assertNotEquals('not_applicable', $draft->fresh()->payment_status);
    }

    public function test_standalone_backpack_with_legacy_default_size_exports_as_one_size_only()
    {
        $coach = User::factory()->create(['role' => 'coach']);

        $store = TeamStore::create([
            'user_id' => $coach->id,
            'name' => 'Blue Chip Athletics',
            'slug' => 'blue-chip-backpack-test',
            'status' => 'submitted_to_admin',
            'pricing_approved' => true,
            'payment_mode' => 'in_house',
        ]);

        $order = ParentOrder::create([
            'team_store_id' => $store->id,
            'batch_id' => 'batch-backpack-default-as',
            'order_type' => 'store',
            'athlete_first_name' => 'Kaelin',
            'athlete_last_name' => 'Adderley',
            'parent_email' => 'kaelin@bluechip.test',
            'gender' => 'Mens / Boys',
            'items_json' => [[
                'name' => 'BCA Backpack',
                'type' => 'backpack',
                'types' => ['backpack'],
                'qty' => 1,
                'gender' => 'Mens / Boys',
                'sizes' => ['default' => 'AS'],
            ]],
            'status' => 'Submitted to Admin',
            'payment_status' => 'paid',
            'subtotal' => 65.00,
            'total_paid' => 65.00,
            'submitted_at' => now(),
        ]);

        $xlsxPath = app(\App\Services\ManufacturerExcelExportService::class)
            ->generateXlsx(collect([$order]), $store, 'Blue Chip Athletics');

        $this->assertFileExists($xlsxPath);

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($xlsxPath) === true);

        $sheet1Xml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $sheet2Xml = (string) $zip->getFromName('xl/worksheets/sheet2.xml');
        $sharedStringsXml = (string) $zip->getFromName('xl/sharedStrings.xml');
        $zip->close();
        @unlink($xlsxPath);

        $allText = $sheet1Xml . "\n" . $sheet2Xml . "\n" . $sharedStringsXml;
        $this->assertStringNotContainsString('Default: AS', $allText);
        $this->assertStringContainsString('One Size', $allText);
    }
}
