<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\Offer;
use App\Models\Plan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPosterStatusDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_dashboard_counts_and_lists_all_poster_statuses_correctly(): void
    {
        Carbon::setTestNow('2026-12-31 12:00:00');
        $admin = User::factory()->create(['is_admin' => true]);
        $plan = Plan::create([
            'plan_title' => 'Basic Plan',
            'duration' => '30 days',
            'price' => 499,
        ]);

        foreach (['pending', 'rejected', 'expired'] as $status) {
            $this->createJob($plan, ucfirst($status) . ' Job Poster', $status);
            $this->createOffer($plan, ucfirst($status) . ' Offer Poster', $status);
        }

        $this->createJob($plan, 'Live Job Poster', 'approved', now()->addDay());
        $this->createOffer($plan, 'Live Offer Poster', 'approved', now()->addDay());
        $this->createJob($plan, 'Overdue Job Poster', 'approved', now()->subDay());
        $this->createOffer($plan, 'Overdue Offer Poster', 'approved', now()->subDay());

        $postersByStatus = [
            'pending' => ['Pending Job Poster', 'Pending Offer Poster'],
            'live' => ['Live Job Poster', 'Live Offer Poster'],
            'rejected' => ['Rejected Job Poster', 'Rejected Offer Poster'],
            'expired' => [
                'Expired Job Poster',
                'Expired Offer Poster',
                'Overdue Job Poster',
                'Overdue Offer Poster',
            ],
        ];
        $routes = [
            'pending' => 'admin.pendingAds',
            'live' => 'admin.liveAds',
            'rejected' => 'admin.rejectedAds',
            'expired' => 'admin.expiredAds',
        ];
        $allPosters = array_merge(...array_values($postersByStatus));
        $breakdownsByStatus = [
            'pending' => ['1 job', '1 offer'],
            'live' => ['1 job', '1 offer'],
            'rejected' => ['1 job', '1 offer'],
            'expired' => ['2 jobs', '2 offers'],
        ];

        foreach ($routes as $status => $route) {
            $response = $this->actingAs($admin)->get(route($route))->assertOk();
            $content = $response->getContent();

            foreach ($postersByStatus[$status] as $businessName) {
                $response->assertSee($businessName);
            }
            foreach (array_diff($allPosters, $postersByStatus[$status]) as $businessName) {
                $response->assertDontSee($businessName);
            }

            $expectedCount = count($postersByStatus[$status]);
            $this->assertSame(
                $expectedCount,
                substr_count($content, '<tr data-type='),
                "{$status} list should render every matching poster."
            );
            $response->assertSee("Showing {$expectedCount} ad" . ($expectedCount === 1 ? '' : 's'));
            foreach ($breakdownsByStatus[$status] as $breakdown) {
                $response->assertSee($breakdown);
            }

            preg_match_all('/<div class="stat-number">(\d+)<\/div>/', $content, $matches);
            $this->assertSame(['2', '2', '2', '4'], $matches[1], 'Status summary counts should match stored posters.');
        }

        $allAdsResponse = $this->actingAs($admin)->get(route('admin.allAds'))->assertOk();
        $this->assertSame(10, substr_count($allAdsResponse->getContent(), '<tr data-type='));
        $allAdsResponse->assertSee('Showing 10 ads')
            ->assertSee('Overdue Job Poster')
            ->assertSee('Overdue Offer Poster');
    }

    public function test_empty_status_list_shows_zero_count_and_empty_message(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('admin.rejectedAds'))
            ->assertOk()
            ->assertSee('Showing 0 ads')
            ->assertSee('No ads found')
            ->assertSee('class="empty-state" style="display:block;"', false)
            ->assertDontSee('class="stat-breakdown"', false);
    }

    public function test_zero_job_or_offer_breakdown_is_hidden(): void
    {
        Carbon::setTestNow('2026-12-31 12:00:00');
        $admin = User::factory()->create(['is_admin' => true]);
        $plan = Plan::create([
            'plan_title' => 'Basic Plan',
            'duration' => '30 days',
            'price' => 499,
        ]);
        $this->createJob($plan, 'Rejected Job Poster', 'rejected');

        $this->actingAs($admin)
            ->get(route('admin.rejectedAds'))
            ->assertOk()
            ->assertSee('1 job')
            ->assertDontSee('0 offers')
            ->assertDontSee(' · ');
    }

    private function createJob(Plan $plan, string $businessName, string $status, ?Carbon $expiresAt = null): void
    {
        Job::create([
            'device_id' => 'job-' . strtolower(str_replace(' ', '-', $businessName)),
            'device_os' => 'android',
            'master_category' => 'Services',
            'business_name' => $businessName,
            'job_role' => 'Developer',
            'job_type' => 'full_time',
            'phone_number' => '9876543210',
            'latitude' => 28.6139,
            'longitude' => 77.2090,
            'city' => 'New Delhi',
            'status' => $status,
            'approved_at' => $status === 'approved' ? now()->subDays(30) : null,
            'expires_at' => $expiresAt,
            'plan_id' => (string) $plan->id,
        ]);
    }

    private function createOffer(Plan $plan, string $businessName, string $status, ?Carbon $expiresAt = null): void
    {
        Offer::create([
            'device_id' => 'offer-' . strtolower(str_replace(' ', '-', $businessName)),
            'device_os' => 'android',
            'master_category' => 'Services',
            'business_name' => $businessName,
            'offer_details' => 'Local offer',
            'mobile_number' => '9876543210',
            'latitude' => 28.6139,
            'longitude' => 77.2090,
            'city' => 'New Delhi',
            'status' => $status,
            'approved_at' => $status === 'approved' ? now()->subDays(30) : null,
            'expires_at' => $expiresAt,
            'plan_id' => (string) $plan->id,
        ]);
    }
}
