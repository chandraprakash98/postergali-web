<?php

namespace Tests\Feature;

use App\Models\BonusCoupon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BonusCouponValidationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_true_for_an_active_coupon_and_false_for_other_codes(): void
    {
        BonusCoupon::create([
            'influencer_bonus_coupon_id' => 'ACTIVE25',
            'bonus_coupon_poster_credit' => 250,
            'bonus_coupon_status' => 'active',
            'influencer_name' => 'Test Influencer',
        ]);
        BonusCoupon::create([
            'influencer_bonus_coupon_id' => 'INACTIVE25',
            'bonus_coupon_poster_credit' => 250,
            'bonus_coupon_status' => 'inactive',
            'influencer_name' => 'Test Influencer',
        ]);

        $activeResponse = $this->getJson('/api/v1/coupons/validate?coupanCode=ACTIVE25');
        $activeResponse->assertOk();
        $this->assertSame('true', $activeResponse->getContent());

        $inactiveResponse = $this->getJson('/api/v1/coupons/validate?coupanCode=INACTIVE25');
        $inactiveResponse->assertOk();
        $this->assertSame('false', $inactiveResponse->getContent());

        $unknownResponse = $this->getJson('/api/v1/coupons/validate?coupanCode=UNKNOWN');
        $unknownResponse->assertOk();
        $this->assertSame('false', $unknownResponse->getContent());
    }

    public function test_it_requires_the_coupan_code_parameter(): void
    {
        $this->getJson('/api/v1/coupons/validate')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['coupanCode']);
    }
}
