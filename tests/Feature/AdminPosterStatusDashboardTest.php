<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPosterStatusDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_rejected_and_expired_ads_are_listed_separately(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $plan = Plan::create([
            'plan_title' => 'Basic Plan',
            'duration' => '30 days',
            'price' => 499,
        ]);

        $poster = [
            'device_id' => 'status-dashboard-device',
            'device_os' => 'android',
            'master_category' => 'Services',
            'job_role' => 'Developer',
            'job_type' => 'full_time',
            'phone_number' => '9876543210',
            'latitude' => 28.6139,
            'longitude' => 77.2090,
            'city' => 'New Delhi',
            'plan_id' => (string) $plan->id,
        ];

        Job::create($poster + [
            'business_name' => 'Rejected Poster Business',
            'status' => 'rejected',
        ]);
        Job::create($poster + [
            'business_name' => 'Expired Poster Business',
            'status' => 'expired',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.rejectedAds'))
            ->assertOk()
            ->assertSee('Rejected Poster Business')
            ->assertDontSee('Expired Poster Business')
            ->assertSee('Rejected Ads');

        $this->actingAs($admin)
            ->get(route('admin.expiredAds'))
            ->assertOk()
            ->assertSee('Expired Poster Business')
            ->assertDontSee('Rejected Poster Business')
            ->assertSee('Expired Ads');
    }
}
