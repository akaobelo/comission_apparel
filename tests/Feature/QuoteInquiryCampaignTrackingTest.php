<?php

namespace Tests\Feature;

use App\Mail\NewLeadNotification;
use App\Models\QuoteRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuoteInquiryCampaignTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function createQuote(array $overrides = []): QuoteRequest
    {
        return QuoteRequest::create(array_merge([
            'first_name'        => 'Coach',
            'last_name'         => 'Tester',
            'position_title'    => 'Head Coach',
            'email'             => 'coach@example.com',
            'phone'             => '555-123-4567',
            'organization_name' => 'Default Track Club',
            'apparel_category'  => 'Track & Field',
            'estimated_quantity' => 25,
            'package_type'      => 'free_3d_mockup',
            'status'            => 'new',
            'lead_source'       => 'landing_page_free_mockup',
        ], $overrides));
    }

    public function test_campaign_category_detection_for_all_four_lead_types(): void
    {
        $website = $this->createQuote([
            'organization_name' => 'Bold City Heat Athletics',
            'lead_source'       => 'quote_form',
            'package_type'      => 'full_program',
            'utm_campaign'      => null,
        ]);

        $freeMockup = $this->createQuote([
            'organization_name' => 'The Hurdle Lab',
            'lead_source'       => 'landing_page_free_mockup',
            'utm_source'        => 'Facebook Ads',
            'utm_campaign'      => 'Website Lead Gen - Titans Track Club',
        ]);

        $canadian = $this->createQuote([
            'organization_name' => 'Toronto Sprint Club',
            'lead_source'       => 'landing_page_free_mockup',
            'utm_source'        => 'Facebook Ads',
            'utm_campaign'      => 'Lead Gen - Titans Track Club – Canadian Targeting',
        ]);

        $caribbean = $this->createQuote([
            'organization_name' => 'Kingston Flyers',
            'lead_source'       => 'landing_page_free_mockup',
            'utm_source'        => 'Facebook Ads',
            'utm_campaign'      => 'Lead Gen - Titans Track Club – Jamaican Targeting',
        ]);

        // Categories
        $this->assertSame(QuoteRequest::CAMPAIGN_WEBSITE, $website->campaignCategory());
        $this->assertSame(QuoteRequest::CAMPAIGN_FREE_MOCKUP, $freeMockup->campaignCategory());
        $this->assertSame(QuoteRequest::CAMPAIGN_CANADIAN, $canadian->campaignCategory());
        $this->assertSame(QuoteRequest::CAMPAIGN_CARIBBEAN, $caribbean->campaignCategory());

        // Labels & Colors
        $this->assertFalse($website->campaignBadgeMeta()['show_badge']);
        $this->assertSame('Website Quote Form', $website->campaignLabel());

        $this->assertTrue($freeMockup->campaignBadgeMeta()['show_badge']);
        $this->assertSame('Free Mockup Ad Lead', $freeMockup->campaignLabel());
        $this->assertStringContainsString('bg-purple-100', $freeMockup->campaignBadgeMeta()['badge_classes']);
        $this->assertStringContainsString('bg-purple-50', $freeMockup->campaignBadgeMeta()['box_classes']);

        $this->assertTrue($canadian->campaignBadgeMeta()['show_badge']);
        $this->assertSame('Canadian Campaign Ad', $canadian->campaignLabel());
        $this->assertStringContainsString('bg-red-100', $canadian->campaignBadgeMeta()['badge_classes']);
        $this->assertStringContainsString('bg-red-50', $canadian->campaignBadgeMeta()['box_classes']);

        $this->assertTrue($caribbean->campaignBadgeMeta()['show_badge']);
        $this->assertSame('Caribbean Campaign Ad', $caribbean->campaignLabel());
        $this->assertStringContainsString('bg-blue-100', $caribbean->campaignBadgeMeta()['badge_classes']);
        $this->assertStringContainsString('bg-blue-50', $caribbean->campaignBadgeMeta()['box_classes']);

        // Counts
        $counts = QuoteRequest::campaignCounts();
        $this->assertSame([
            'all'                              => 4,
            QuoteRequest::CAMPAIGN_WEBSITE     => 1,
            QuoteRequest::CAMPAIGN_FREE_MOCKUP => 1,
            QuoteRequest::CAMPAIGN_CANADIAN    => 1,
            QuoteRequest::CAMPAIGN_CARIBBEAN   => 1,
        ], $counts);
    }

    public function test_admin_dashboard_filters_and_renders_badges_and_counts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->createQuote([
            'organization_name' => 'Bold City Heat Athletics',
            'lead_source'       => 'quote_form',
            'package_type'      => 'full_program',
            'utm_campaign'      => null,
        ]);
        $this->createQuote([
            'organization_name' => 'The Hurdle Lab',
            'lead_source'       => 'landing_page_free_mockup',
            'utm_source'        => 'Facebook Ads',
            'utm_campaign'      => 'Website Lead Gen - Titans Track Club',
        ]);
        $this->createQuote([
            'organization_name' => 'Toronto Sprint Club',
            'lead_source'       => 'landing_page_free_mockup',
            'utm_source'        => 'Facebook Ads',
            'utm_campaign'      => 'Lead Gen - Titans Track Club – Canadian Targeting',
        ]);
        $this->createQuote([
            'organization_name' => 'Kingston Flyers',
            'lead_source'       => 'landing_page_free_mockup',
            'utm_source'        => 'Facebook Ads',
            'utm_campaign'      => 'Lead Gen - Titans Track Club – Jamaican Targeting',
        ]);

        // Unfiltered dashboard shows all 4 leads and their color-coded badges
        $allResp = $this->actingAs($admin)->get(route('admin.dashboard', ['tab' => 'quote_inquiries']));
        $allResp->assertOk();
        $allResp->assertSee('Bold City Heat Athletics');
        $allResp->assertSee('The Hurdle Lab');
        $allResp->assertSee('Toronto Sprint Club');
        $allResp->assertSee('Kingston Flyers');
        $allResp->assertSee('Canadian Campaign Ad');
        $allResp->assertSee('Caribbean Campaign Ad');
        $allResp->assertSee('Free Mockup Ad Lead');

        // Filter: Canadian Campaign Ad
        $caResp = $this->actingAs($admin)->get(route('admin.dashboard', [
            'tab'            => 'quote_inquiries',
            'quote_campaign' => QuoteRequest::CAMPAIGN_CANADIAN,
        ]));
        $caResp->assertOk();
        $caResp->assertSee('Toronto Sprint Club');
        $caResp->assertDontSee('Kingston Flyers');
        $caResp->assertDontSee('Bold City Heat Athletics');
        $caResp->assertDontSee('The Hurdle Lab');

        // Filter: Caribbean Campaign Ad
        $caribResp = $this->actingAs($admin)->get(route('admin.dashboard', [
            'tab'            => 'quote_inquiries',
            'quote_campaign' => QuoteRequest::CAMPAIGN_CARIBBEAN,
        ]));
        $caribResp->assertOk();
        $caribResp->assertSee('Kingston Flyers');
        $caribResp->assertDontSee('Toronto Sprint Club');
        $caribResp->assertDontSee('Bold City Heat Athletics');
        $caribResp->assertDontSee('The Hurdle Lab');

        // Filter: Free Mockup Ad (excludes Canadian & Caribbean)
        $fmResp = $this->actingAs($admin)->get(route('admin.dashboard', [
            'tab'            => 'quote_inquiries',
            'quote_campaign' => QuoteRequest::CAMPAIGN_FREE_MOCKUP,
        ]));
        $fmResp->assertOk();
        $fmResp->assertSee('The Hurdle Lab');
        $fmResp->assertDontSee('Toronto Sprint Club');
        $fmResp->assertDontSee('Kingston Flyers');
        $fmResp->assertDontSee('Bold City Heat Athletics');

        // Filter: Website Quote Form
        $webResp = $this->actingAs($admin)->get(route('admin.dashboard', [
            'tab'            => 'quote_inquiries',
            'quote_campaign' => QuoteRequest::CAMPAIGN_WEBSITE,
        ]));
        $webResp->assertOk();
        $webResp->assertSee('Bold City Heat Athletics');
        $webResp->assertDontSee('Toronto Sprint Club');
        $webResp->assertDontSee('Kingston Flyers');
        $webResp->assertDontSee('The Hurdle Lab');
    }

    public function test_csv_export_respects_campaign_filter_and_outputs_campaign_labels(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->createQuote([
            'organization_name' => 'Toronto Sprint Club',
            'lead_source'       => 'landing_page_free_mockup',
            'utm_campaign'      => 'Lead Gen - Titans Track Club – Canadian Targeting',
        ]);
        $this->createQuote([
            'organization_name' => 'Kingston Flyers',
            'lead_source'       => 'landing_page_free_mockup',
            'utm_campaign'      => 'Lead Gen - Titans Track Club – Jamaican Targeting',
        ]);

        // Unfiltered CSV contains both with distinct Lead Source labels
        $csvAll = $this->actingAs($admin)->get(route('admin.quotes.export'));
        $csvAll->assertOk();
        $this->assertStringContainsString('Canadian Campaign Ad', $csvAll->getContent());
        $this->assertStringContainsString('Caribbean Campaign Ad', $csvAll->getContent());

        // Filtered CSV contains only Caribbean
        $csvCarib = $this->actingAs($admin)->get(route('admin.quotes.export', [
            'quote_campaign' => QuoteRequest::CAMPAIGN_CARIBBEAN,
        ]));
        $csvCarib->assertOk();
        $this->assertStringContainsString('Kingston Flyers', $csvCarib->getContent());
        $this->assertStringNotContainsString('Toronto Sprint Club', $csvCarib->getContent());
    }

    public function test_new_lead_notification_email_uses_campaign_label(): void
    {
        $canadian = $this->createQuote([
            'organization_name' => 'Toronto Sprint Club',
            'utm_campaign'      => 'Lead Gen - Titans Track Club – Canadian Targeting',
        ]);
        $caribbean = $this->createQuote([
            'organization_name' => 'Kingston Flyers',
            'utm_campaign'      => 'Lead Gen - Titans Track Club – Jamaican Targeting',
        ]);

        $caMail = new NewLeadNotification($canadian);
        $this->assertStringContainsString('New Canadian Campaign Ad Lead', $caMail->envelope()->subject);

        $caribMail = new NewLeadNotification($caribbean);
        $this->assertStringContainsString('New Caribbean Campaign Ad Lead', $caribMail->envelope()->subject);
    }

    public function test_main_quote_form_captures_and_persists_utm_campaign_parameters(): void
    {
        $getResp = $this->get(route('quote.show', [
            'utm_source'   => 'Facebook Ads',
            'utm_campaign' => 'Lead Gen - Titans Track Club – Jamaican Targeting',
        ]));
        $getResp->assertOk();
        $getResp->assertSee('name="utm_campaign" value="Lead Gen - Titans Track Club – Jamaican Targeting"', false);
        $getResp->assertSee('name="utm_source" value="Facebook Ads"', false);

        $postResp = $this->post(route('quote.store'), [
            'first_name'         => 'Kerith',
            'last_name'          => 'Graham',
            'position_title'     => 'Head Coach',
            'email'              => 'kerith@example.com',
            'email_confirmation' => 'kerith@example.com',
            'phone'              => '8762148585',
            'organization_name'  => 'Supreme Athletes',
            'apparel_category'   => 'Track & Field',
            'estimated_quantity' => 12,
            'package_type'       => 'full_program_bundle',
            'utm_source'         => 'Facebook Ads',
            'utm_medium'         => 'paid',
            'utm_campaign'       => 'Lead Gen - Titans Track Club – Jamaican Targeting',
            'utm_content'        => 'Carousel Ad',
        ]);
        $postResp->assertRedirect(route('quote.success'));

        $quote = QuoteRequest::where('organization_name', 'Supreme Athletes')->firstOrFail();
        $this->assertSame('Facebook Ads', $quote->utm_source);
        $this->assertSame('Lead Gen - Titans Track Club – Jamaican Targeting', $quote->utm_campaign);
        $this->assertSame(QuoteRequest::CAMPAIGN_CARIBBEAN, $quote->campaignCategory());
        $this->assertSame('Caribbean Campaign Ad', $quote->campaignLabel());
    }
}
