<?php

namespace Tests\Feature;

use App\Models\ParentOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoachWithoutStorePaymentModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_assign_all_three_payment_options_to_coach_without_store(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $coach = User::factory()->create([
            'role' => 'coach',
            'status' => 'active',
            'organization' => 'Platinum Knights',
            'phone' => '12428236214',
            'sport' => 'Track & Field',
        ]);

        foreach (['online', 'in_house', 'check'] as $mode) {
            $response = $this->actingAs($admin)->postJson(route('admin.coach.payment-mode', $coach), [
                'payment_mode' => $mode,
            ]);

            $response->assertOk()->assertJson([
                'success' => true,
                'payment_mode' => $mode,
            ]);
            $this->assertEquals($mode, $coach->fresh()->payment_mode);
        }
    }

    public function test_super_admin_can_update_coach_payment_mode_from_coach_edit_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $coach = User::factory()->create([
            'role' => 'coach',
            'status' => 'active',
            'organization' => 'Platinum Knights',
            'phone' => '12428236214',
            'sport' => 'Track & Field',
            'payment_mode' => 'in_house',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.coach.update', $coach), [
            'first_name' => $coach->first_name,
            'last_name' => $coach->last_name,
            'email' => $coach->email,
            'organization' => $coach->organization,
            'phone' => $coach->phone,
            'sport' => $coach->sport,
            'status' => 'active',
            'payment_mode' => 'check',
        ]);

        $response->assertRedirect();
        $this->assertEquals('check', $coach->fresh()->payment_mode);
        $this->assertTrue($coach->fresh()->isCheckPayment());
    }

    public function test_sales_rep_cannot_change_coach_payment_mode(): void
    {
        $rep = User::factory()->create(['role' => 'sales_rep']);
        $coach = User::factory()->create([
            'role' => 'coach',
            'status' => 'active',
            'sales_rep_id' => $rep->id,
            'organization' => 'Platinum Knights',
            'phone' => '12428236214',
            'sport' => 'Track & Field',
            'payment_mode' => 'in_house',
        ]);

        $this->actingAs($rep)
            ->postJson(route('admin.coach.payment-mode', $coach), ['payment_mode' => 'check'])
            ->assertRedirect();

        $this->assertEquals('in_house', $coach->fresh()->payment_mode);

        $this->actingAs($rep)->post(route('admin.coach.update', $coach), [
            'first_name' => $coach->first_name,
            'last_name' => $coach->last_name,
            'email' => $coach->email,
            'organization' => $coach->organization,
            'phone' => $coach->phone,
            'sport' => $coach->sport,
            'status' => 'active',
            'payment_mode' => 'check',
        ]);

        $this->assertEquals('in_house', $coach->fresh()->payment_mode);
    }

    public function test_storeless_coach_with_pay_by_check_can_finalize_direct_order_without_stripe(): void
    {
        $coach = User::factory()->create([
            'role' => 'coach',
            'status' => 'active',
            'organization' => 'Platinum Knights',
            'payment_mode' => 'check',
        ]);

        $order = ParentOrder::create([
            'user_id' => $coach->id,
            'order_type' => 'direct',
            'athlete_first_name' => 'Thomas',
            'athlete_last_name' => 'Curry',
            'parent_email' => $coach->email,
            'gender' => 'Male',
            'items_json' => [['name' => 'Knights Shirt', 'qty' => 2, 'unit_price' => 30.00, 'retail_price' => 30.00]],
            'status' => 'Draft',
            'subtotal' => 60.00,
            'total_retail_price' => 60.00,
        ]);

        $response = $this->actingAs($coach)->post(route('coach.direct-order.finalize'), [
            'shipping_address' => '123 Main St, Miami, FL 33101',
        ]);

        $response->assertRedirect(route('coach.dashboard'));
        $freshOrder = $order->fresh();
        $this->assertEquals('Submitted to Admin', $freshOrder->status);
        $this->assertEquals('not_applicable', $freshOrder->payment_status);
        $this->assertEquals(0.00, (float) $freshOrder->fee_amount);
        $this->assertNotNull($freshOrder->batch_id);
    }

    public function test_new_store_inherits_storeless_coach_payment_mode(): void
    {
        $coach = User::factory()->create([
            'role' => 'coach',
            'status' => 'active',
            'payment_mode' => 'online',
        ]);

        $response = $this->actingAs($coach)->post(route('coach.store.create'), [
            'name' => 'Platinum Knights Store',
            'sport' => 'Track & Field',
        ]);

        $response->assertRedirect();
        $store = $coach->teamStores()->first();
        $this->assertNotNull($store);
        $this->assertEquals('online', $store->payment_mode);
    }
}
