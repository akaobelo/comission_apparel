<?php

namespace Tests\Feature;

use App\Models\QuoteRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentLeadHubTest extends TestCase
{
    use RefreshDatabase;

    protected function createRep(array $attrs = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'sales_rep',
            'first_name' => 'Alex',
            'last_name' => 'Agent',
        ], $attrs));
    }

    public function test_sales_rep_can_add_manual_lead_with_default_new_inquiry_status()
    {
        $rep = $this->createRep();

        $response = $this->actingAs($rep)->post(route('rep.inquiries.store'), [
            'name' => 'Coach Marcus Hill',
            'organization_name' => 'Metro Track Club',
            'apparel_category' => 'Track & Field',
            'lead_entry_date' => '2026-12-03',
            'lead_source' => 'Social Media',
            'email' => 'marcus@metrotrack.test',
            'phone' => '555-222-3333',
            'estimated_quantity' => '25-30',
            'package_type' => 'full_program_bundle',
            'target_delivery_date' => '2027-02-15',
            'design_vision' => 'Black and gold lightning theme',
        ]);

        $response->assertRedirect(route('rep.dashboard', ['tab' => 'inquiries']));

        $lead = QuoteRequest::first();
        $this->assertNotNull($lead);
        $this->assertEquals($rep->id, $lead->sales_rep_id);
        $this->assertEquals('New Inquiry', $lead->lead_status);
        $this->assertEquals('Social Media', $lead->lead_source);
        $this->assertEquals('Metro Track Club', $lead->organization_name);
        $this->assertEquals('25-30', $lead->raw_quantity);
        $this->assertEquals(25, $lead->estimated_quantity);
        $this->assertEquals('2026-12-03', $lead->lead_entry_date->format('Y-m-d'));
    }

    public function test_sales_rep_can_update_lead_status_via_ajax_and_cannot_update_others_lead()
    {
        $repA = $this->createRep(['first_name' => 'Rep', 'last_name' => 'Alpha']);
        $repB = $this->createRep(['first_name' => 'Rep', 'last_name' => 'Beta']);

        $lead = QuoteRequest::create([
            'first_name' => 'Sonya',
            'last_name' => 'Miller',
            'position_title' => 'Head Coach',
            'email' => 'sonya@stars.test',
            'phone' => '555-000-1111',
            'organization_name' => 'North Long Island High Stars',
            'apparel_category' => 'Track & Field',
            'estimated_quantity' => 70,
            'package_type' => 'full_program_bundle',
            'sales_rep_id' => $repA->id,
            'sales_rep' => 'Rep Alpha',
            'lead_status' => 'New Inquiry',
        ]);

        $res = $this->actingAs($repA)->postJson(route('rep.inquiries.lead-status', $lead), [
            'lead_status' => 'Designs Approved',
        ]);

        $res->assertOk()
            ->assertJson([
                'success' => true,
                'lead_status' => 'Designs Approved',
            ]);

        $this->assertEquals('Designs Approved', $lead->fresh()->lead_status);

        // Rep B must be blocked
        $this->actingAs($repB)->postJson(route('rep.inquiries.lead-status', $lead), [
            'lead_status' => 'Order Placed',
        ])->assertStatus(403);
    }

    public function test_sales_rep_can_add_comments_to_own_lead_only()
    {
        $repA = $this->createRep(['first_name' => 'Rep', 'last_name' => 'One']);
        $repB = $this->createRep(['first_name' => 'Rep', 'last_name' => 'Two']);

        $lead = QuoteRequest::create([
            'first_name' => 'Jason',
            'last_name' => 'Roach',
            'position_title' => 'Head Coach',
            'email' => 'jason@fastlane.test',
            'phone' => '555-123-9876',
            'organization_name' => 'I.G. Fastlane Athletics Club',
            'apparel_category' => 'Track & Field',
            'estimated_quantity' => 20,
            'package_type' => 'full_program_bundle',
            'sales_rep_id' => $repA->id,
            'sales_rep' => 'Rep One',
        ]);

        $res = $this->actingAs($repA)->postJson(route('rep.inquiries.comments.store', $lead), [
            'body' => 'Spoke with Coach Jason, sending 3D mockup by Friday.',
        ]);

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('comment.body', 'Spoke with Coach Jason, sending 3D mockup by Friday.');

        $this->assertEquals(1, $lead->comments()->count());

        // Rep B cannot comment on Rep A's lead
        $this->actingAs($repB)->postJson(route('rep.inquiries.comments.store', $lead), [
            'body' => 'Unauthorized note',
        ])->assertStatus(403);
    }

    public function test_expand_lead_page_loads_and_saves_all_edits()
    {
        $rep = $this->createRep();
        $otherRep = $this->createRep(['first_name' => 'Other', 'last_name' => 'Rep']);

        $lead = QuoteRequest::create([
            'first_name' => 'Coach',
            'last_name' => 'Bennett',
            'position_title' => 'Coach',
            'email' => 'bennett@rockhall.test',
            'phone' => '876-319-6853',
            'organization_name' => 'Rock Hall Primary School',
            'apparel_category' => 'Track & Field',
            'estimated_quantity' => 50,
            'package_type' => 'full_program_bundle',
            'lead_source' => 'Referral',
            'sales_rep_id' => $rep->id,
            'sales_rep' => 'Alex Agent',
        ]);

        $this->actingAs($rep)->get(route('rep.inquiries.show', $lead))
            ->assertOk()
            ->assertSee('Rock Hall Primary School')
            ->assertSee('Save Lead Changes');

        $this->actingAs($rep)->post(route('rep.inquiries.update', $lead), [
            'name' => 'Coach Leighton Bennett',
            'organization_name' => 'Rock Hall Primary Track',
            'position_title' => 'Athletic Director',
            'email' => 'leighton@rockhall.test',
            'phone' => '876-319-6853',
            'apparel_category' => 'Track & Field',
            'lead_entry_date' => '2026-11-29',
            'lead_source' => 'SEO',
            'lead_status' => 'Profile Created/Store Requested',
            'estimated_quantity' => '65',
            'package_type' => 'package_a',
            'target_delivery_date' => '2027-03-01',
            'design_vision' => 'Updated neon green and white kit',
        ])->assertRedirect(route('rep.inquiries.show', $lead));

        $lead->refresh();
        $this->assertEquals('Rock Hall Primary Track', $lead->organization_name);
        $this->assertEquals('SEO', $lead->lead_source);
        $this->assertEquals('Profile Created/Store Requested', $lead->lead_status);
        $this->assertEquals(65, $lead->estimated_quantity);
        $this->assertEquals('package_a', $lead->package_type);
        $this->assertEquals('Updated neon green and white kit', $lead->design_vision);

        // Other rep cannot view or edit
        $this->actingAs($otherRep)->get(route('rep.inquiries.show', $lead))->assertStatus(403);
        $this->actingAs($otherRep)->post(route('rep.inquiries.update', $lead), [
            'name' => 'Hacked',
            'apparel_category' => 'Track & Field',
            'lead_status' => 'New Inquiry',
        ])->assertStatus(403);
    }

    public function test_rep_dashboard_renders_agent_lead_hub_with_statuses_and_comments()
    {
        $rep = $this->createRep();

        $lead = QuoteRequest::create([
            'first_name' => 'Lemontisha',
            'last_name' => 'Taylor',
            'position_title' => 'Booster',
            'email' => 'taylor@wolf.test',
            'phone' => '242-375-7949',
            'organization_name' => 'Wolf Track',
            'apparel_category' => 'Track & Field',
            'estimated_quantity' => 20,
            'raw_quantity' => '10-25',
            'package_type' => 'free_3d_mockup',
            'sales_rep_id' => $rep->id,
            'sales_rep' => 'Alex Agent',
            'lead_status' => 'Contact Attempt #2',
        ]);

        $lead->comments()->create([
            'user_id' => $rep->id,
            'body' => 'Called and left voicemail #2.',
        ]);

        $this->actingAs($rep)->get(route('rep.dashboard', ['tab' => 'inquiries']))
            ->assertOk()
            ->assertSee('Add A New Lead')
            ->assertSee('Wolf Track')
            ->assertSee('Contact Attempt #2')
            ->assertSee('Called and left voicemail #2.');
    }
}
