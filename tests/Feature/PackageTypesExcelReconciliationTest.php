<?php

namespace Tests\Feature;

use App\Models\DesignCatalog;
use App\Models\ParentOrder;
use App\Models\StoreItem;
use App\Models\TeamStore;
use App\Models\User;
use App\Services\ManufacturerExcelExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PackageTypesExcelReconciliationTest extends TestCase
{
    use RefreshDatabase;

    protected function extractSharedStrings(string $xlsxPath): array
    {
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($xlsxPath) === true);
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        $zip->close();

        $this->assertNotFalse($xml);
        $sx = simplexml_load_string($xml);
        $strings = [];
        foreach ($sx->si as $si) {
            $strings[] = (string) $si->t;
        }
        return $strings;
    }

    public function test_visual_excel_reconciles_stale_and_missing_package_pieces_to_current_package_types(): void
    {
        $coach = User::factory()->create(['role' => 'coach']);
        $store = TeamStore::create([
            'user_id'          => $coach->id,
            'name'             => 'Heats Athletics Track Club',
            'slug'             => 'heats-athletics-track-club',
            'status'           => 'approved',
            'pricing_approved' => true,
            'is_archived'      => false,
            'payment_mode'     => 'check',
        ]);

        $armSleeves = DesignCatalog::create([
            'name'            => 'HEATS Uni #1 Arm Sleeves',
            'category'        => 'individual',
            'types'           => ['arm_sleeve'],
            'wholesale_price' => 15.00,
        ]);
        $longSleeve = DesignCatalog::create([
            'name'            => 'HEATS Long Sleeve Dri-fit',
            'category'        => 'individual',
            'types'           => ['shirt_long'],
            'wholesale_price' => 25.00,
        ]);
        $shorts = DesignCatalog::create([
            'name'            => 'HEATS Short Pants',
            'category'        => 'individual',
            'types'           => ['shorts'],
            'wholesale_price' => 25.00,
        ]);
        $uniTop = DesignCatalog::create([
            'name'            => 'HEATS Uni #1 Top',
            'category'        => 'individual',
            'types'           => ['uniform_top'],
            'wholesale_price' => 30.00,
        ]);
        $uniBottom = DesignCatalog::create([
            'name'            => 'HEATS Uni #1 Bottoms (male)',
            'category'        => 'individual',
            'types'           => ['uniform_bottom'],
            'wholesale_price' => 30.00,
        ]);

        $pkgDesign = DesignCatalog::create([
            'name'                 => 'HEATS Uni Package (Boys)',
            'category'             => 'package_c',
            'types'                => ['arm_sleeve', 'shirt_long', 'shorts', 'uniform_top', 'uniform_bottom'],
            'component_design_ids' => [
                'arm_sleeve'     => $armSleeves->id,
                'shirt_long'     => $longSleeve->id,
                'shorts'         => $shorts->id,
                'uniform_top'    => $uniTop->id,
                'uniform_bottom' => $uniBottom->id,
            ],
            'wholesale_price'      => 120.00,
        ]);

        $pkgStoreItem = StoreItem::create([
            'team_store_id'        => $store->id,
            'design_catalog_id'    => $pkgDesign->id,
            'name'                 => $pkgDesign->name,
            'types'                => $pkgDesign->types,
            'component_design_ids' => $pkgDesign->component_design_ids,
            'retail_price'         => 150.00,
        ]);

        // First order: has stale leggings/warmup_top/warmup_bottom and is missing shirt_long
        $firstOrder = ParentOrder::create([
            'team_store_id'      => $store->id,
            'athlete_first_name' => 'First',
            'athlete_last_name'  => 'Athlete',
            'parent_email'       => 'first@example.com',
            'parent_phone'       => '5550000001',
            'gender'             => 'Mens / Boys',
            'status'             => 'Submitted',
            'payment_status'     => 'not_applicable',
            'items_json'         => [[
                'id'     => $pkgStoreItem->id,
                'name'   => 'HEATS Uni Package (Boys)',
                'types'  => ['arm_sleeve', 'leggings', 'shorts', 'uniform_top', 'uniform_bottom', 'warmup_top', 'warmup_bottom'],
                'qty'    => 1,
                'gender' => 'Mens / Boys',
                'sizes'  => [
                    'arm_sleeve'     => 'YM',
                    'leggings'       => 'YL',
                    'shorts'         => 'YL',
                    'uniform_top'    => 'YL',
                    'uniform_bottom' => 'YL',
                    'warmup_top'     => 'YL',
                    'warmup_bottom'  => 'YL',
                ],
            ]],
        ]);

        // Last order: has stale leggings/warmup_top/warmup_bottom and is missing BOTH arm_sleeve and shirt_long
        $lastOrder = ParentOrder::create([
            'team_store_id'      => $store->id,
            'athlete_first_name' => 'Last',
            'athlete_last_name'  => 'Athlete',
            'parent_email'       => 'last@example.com',
            'parent_phone'       => '5550000002',
            'gender'             => 'Mens / Boys',
            'status'             => 'Submitted',
            'payment_status'     => 'not_applicable',
            'items_json'         => [[
                'id'     => $pkgStoreItem->id,
                'name'   => 'HEATS Uni Package (Boys)',
                'types'  => ['leggings', 'shorts', 'uniform_top', 'uniform_bottom', 'warmup_top', 'warmup_bottom'],
                'qty'    => 1,
                'gender' => 'Mens / Boys',
                'sizes'  => [
                    'leggings'       => 'AM',
                    'shorts'         => 'AM',
                    'uniform_top'    => 'AM',
                    'uniform_bottom' => 'AM',
                    'warmup_top'     => 'AM',
                    'warmup_bottom'  => 'AM',
                ],
            ]],
        ]);

        $service = app(ManufacturerExcelExportService::class);
        $xlsxPath = $service->generateXlsx(collect([$firstOrder, $lastOrder]), $store->fresh(), 'Heats Athletics');
        $strings = $this->extractSharedStrings($xlsxPath);
        @unlink($xlsxPath);

        $joined = implode("\n", $strings);

        // Stale garment types must NOT appear anywhere in the Excel export
        $this->assertStringNotContainsString('Leggings/Tights', $joined);
        $this->assertStringNotContainsString('Warm-up (top)', $joined);
        $this->assertStringNotContainsString('Warm-up (bottom)', $joined);

        // Both rows must have the exact 5 current garment types
        $this->assertContains('Arm Sleeves, Shirts (long sleeve), Shorts, Uniform (top), Uniform (bottom)', $strings);

        // First row keeps Arm Sleeves: YM and infers Shirts (long sleeve): YL
        $this->assertContains(
            'Arm Sleeves (HEATS Uni #1 Arm Sleeves): YM | Shirts (long sleeve) (HEATS Long Sleeve Dri-fit): YL | Shorts (HEATS Short Pants): YL | Uniform (top) (HEATS Uni #1 Top): YL | Uniform (bottom) (HEATS Uni #1 Bottoms (male)): YL',
            $strings
        );

        // Last row infers Arm Sleeves: AM and Shirts (long sleeve): AM
        $this->assertContains(
            'Arm Sleeves (HEATS Uni #1 Arm Sleeves): AM | Shirts (long sleeve) (HEATS Long Sleeve Dri-fit): AM | Shorts (HEATS Short Pants): AM | Uniform (top) (HEATS Uni #1 Top): AM | Uniform (bottom) (HEATS Uni #1 Bottoms (male)): AM',
            $strings
        );
    }

    public function test_updating_design_types_syncs_existing_orders_and_admin_order_edit_shows_reconciled_pieces(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $coach = User::factory()->create(['role' => 'coach']);
        $store = TeamStore::create([
            'user_id'          => $coach->id,
            'name'             => 'Heats Sync Store',
            'slug'             => 'heats-sync-store',
            'status'           => 'approved',
            'pricing_approved' => true,
            'is_archived'      => false,
            'payment_mode'     => 'check',
        ]);

        $pkgDesign = DesignCatalog::create([
            'name'            => 'HEATS Uni Package (Boys)',
            'category'        => 'package_c',
            'types'           => ['arm_sleeve', 'leggings', 'shorts', 'uniform_top', 'uniform_bottom', 'warmup_top', 'warmup_bottom'],
            'wholesale_price' => 120.00,
        ]);

        $pkgStoreItem = StoreItem::create([
            'team_store_id'     => $store->id,
            'design_catalog_id' => $pkgDesign->id,
            'name'              => $pkgDesign->name,
            'types'             => $pkgDesign->types,
            'retail_price'      => 150.00,
        ]);

        $order = ParentOrder::create([
            'team_store_id'      => $store->id,
            'athlete_first_name' => 'Jordan',
            'athlete_last_name'  => 'Heat',
            'parent_email'       => 'jordan@example.com',
            'parent_phone'       => '5550000003',
            'gender'             => 'Mens / Boys',
            'status'             => 'Submitted',
            'payment_status'     => 'not_applicable',
            'items_json'         => [[
                'id'     => $pkgStoreItem->id,
                'name'   => 'HEATS Uni Package (Boys)',
                'types'  => ['arm_sleeve', 'leggings', 'shorts', 'uniform_top', 'uniform_bottom', 'warmup_top', 'warmup_bottom'],
                'qty'    => 1,
                'gender' => 'Mens / Boys',
                'sizes'  => [
                    'arm_sleeve'     => 'YM',
                    'leggings'       => 'YL',
                    'shorts'         => 'YL',
                    'uniform_top'    => 'YL',
                    'uniform_bottom' => 'YL',
                    'warmup_top'     => 'YL',
                    'warmup_bottom'  => 'YL',
                ],
            ]],
        ]);

        // Admin updates design types to remove leggings/warmups and add shirt_long
        $resp = $this->actingAs($admin)->put(route('admin.design.update', $pkgDesign), [
            'name'            => 'HEATS Uni Package (Boys)',
            'category'        => 'package_c',
            'types'           => ['arm_sleeve', 'shirt_long', 'shorts', 'uniform_top', 'uniform_bottom'],
            'wholesale_price' => 120.00,
        ]);
        $resp->assertRedirect();

        $order->refresh();
        $item = $order->items_json[0];
        $this->assertSame(['arm_sleeve', 'shirt_long', 'shorts', 'uniform_top', 'uniform_bottom'], $item['types']);
        $this->assertSame([
            'arm_sleeve'     => 'YM',
            'shirt_long'     => 'YL',
            'shorts'         => 'YL',
            'uniform_top'    => 'YL',
            'uniform_bottom' => 'YL',
        ], $item['sizes']);

        // Admin Order Edit view renders shirt_long and does not render leggings/warmup_top/warmup_bottom
        $editResp = $this->actingAs($admin)->get(route('admin.order.edit', $order));
        $editResp->assertStatus(200);
        $editResp->assertSee('items[0][sizes][shirt_long]', false);
        $editResp->assertDontSee('items[0][sizes][leggings]', false);
        $editResp->assertDontSee('items[0][sizes][warmup_top]', false);
    }

    public function test_reassign_package_gender_orders_drops_stale_keys_and_fills_target_keys(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $coach = User::factory()->create(['role' => 'coach']);
        $store = TeamStore::create([
            'user_id'          => $coach->id,
            'name'             => 'Heats Reassign Store',
            'slug'             => 'heats-reassign-store',
            'status'           => 'approved',
            'pricing_approved' => true,
            'is_archived'      => false,
            'payment_mode'     => 'check',
        ]);

        $sourcePkg = StoreItem::create([
            'team_store_id' => $store->id,
            'name'          => 'HEATS Full Warmup Package (Girls)',
            'types'         => ['leggings', 'shorts', 'uniform_top', 'uniform_bottom', 'warmup_top', 'warmup_bottom'],
            'retail_price'  => 150.00,
        ]);

        $targetPkg = StoreItem::create([
            'team_store_id' => $store->id,
            'name'          => 'HEATS Uni Package (Boys)',
            'types'         => ['arm_sleeve', 'shirt_long', 'shorts', 'uniform_top', 'uniform_bottom'],
            'retail_price'  => 150.00,
        ]);

        $order = ParentOrder::create([
            'team_store_id'      => $store->id,
            'athlete_first_name' => 'Devon',
            'athlete_last_name'  => 'Runner',
            'parent_email'       => 'devon@example.com',
            'parent_phone'       => '5550000004',
            'gender'             => 'Mens / Boys',
            'status'             => 'Submitted',
            'payment_status'     => 'not_applicable',
            'items_json'         => [[
                'id'     => $sourcePkg->id,
                'name'   => $sourcePkg->name,
                'types'  => $sourcePkg->types,
                'qty'    => 1,
                'gender' => 'Mens / Boys',
                'sizes'  => [
                    'leggings'       => 'AM',
                    'shorts'         => 'AM',
                    'uniform_top'    => 'AM',
                    'uniform_bottom' => 'AM',
                    'warmup_top'     => 'AM',
                    'warmup_bottom'  => 'AM',
                ],
            ]],
        ]);

        $resp = $this->actingAs($admin)->post(
            route('admin.store.package.reassign-gender-orders', [$store, $sourcePkg]),
            [
                'target_package_id' => $targetPkg->id,
                'gender_bucket'     => 'Male',
            ]
        );
        $resp->assertRedirect(route('admin.store.edit', $store));

        $order->refresh();
        $item = $order->items_json[0];
        $this->assertSame($targetPkg->id, $item['id']);
        $this->assertSame([
            'arm_sleeve'     => 'AM',
            'shirt_long'     => 'AM',
            'shorts'         => 'AM',
            'uniform_top'    => 'AM',
            'uniform_bottom' => 'AM',
        ], $item['sizes']);
    }
}
