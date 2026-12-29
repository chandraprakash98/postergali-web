<?php

namespace Tests\Feature;

use App\Models\BonusCoupon;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InfluencerOnboardingAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_analytics_page_shows_attributed_customers_and_applies_filters(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $activeCoupon = $this->createCoupon('CREATOR10', 'Creator One', 'active');
        $inactiveCoupon = $this->createCoupon('CREATOR20', 'Creator Two', 'inactive');

        Customer::create([
            'customer_id' => 'CUSTOMER_ACTIVE',
            'mobile' => '9876500001',
            'influencer_bonus_coupon_id' => $activeCoupon->influencer_bonus_coupon_id,
        ]);
        Customer::create([
            'customer_id' => 'CUSTOMER_INACTIVE',
            'mobile' => '9876500002',
            'influencer_bonus_coupon_id' => $inactiveCoupon->influencer_bonus_coupon_id,
        ]);
        Customer::create([
            'customer_id' => 'CUSTOMER_NO_COUPON',
            'mobile' => '9876500003',
        ]);

        $this->actingAs($admin)
            ->get('/analytics?coupon_code=CREATOR20&q=9876500002')
            ->assertOk()
            ->assertSee('CUSTOMER_INACTIVE')
            ->assertSee('Creator Two')
            ->assertDontSee('CUSTOMER_ACTIVE')
            ->assertDontSee('CUSTOMER_NO_COUPON');
    }

    public function test_analytics_export_is_excel_compatible_and_uses_report_filters(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $coupon = $this->createCoupon('EXPORT10', 'Export Creator', 'active');

        Customer::create([
            'customer_id' => 'CUSTOMER_EXPORT',
            'mobile' => '=2+2',
            'influencer_bonus_coupon_id' => $coupon->influencer_bonus_coupon_id,
        ]);
        Customer::create([
            'customer_id' => 'CUSTOMER_EXCLUDED',
            'mobile' => '9876500010',
            'influencer_bonus_coupon_id' => 'OTHER10',
        ]);

        $response = $this->actingAs($admin)->get('/analytics/export?coupon_code=EXPORT10');

        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('"Customer ID",Mobile,"Coupon Code"', $csv);
        $this->assertStringContainsString('CUSTOMER_EXPORT', $csv);
        $this->assertStringContainsString("'=2+2", $csv);
        $this->assertStringNotContainsString('CUSTOMER_EXCLUDED', $csv);
    }

    public function test_analytics_requires_admin_authentication(): void
    {
        $this->get('/analytics')->assertRedirect('/admin/login');
    }

    public function test_analytics_is_not_linked_from_the_admin_sidebar(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertDontSee('href="'.route('analytics').'"', false);
    }

    private function createCoupon(string $code, string $name, string $status): BonusCoupon
    {
        return BonusCoupon::create([
            'influencer_name' => $name,
            'influencer_bonus_coupon_id' => $code,
            'bonus_coupon_poster_credit' => 250,
            'bonus_coupon_status' => $status,
        ]);
    }
}
