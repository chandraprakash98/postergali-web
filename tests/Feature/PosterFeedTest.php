<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\Offer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosterFeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_feed_combines_active_jobs_and_offers_and_filters_by_type(): void
    {
        Job::create([
            'device_id' => 'feed-job-device',
            'device_os' => 'android',
            'master_category' => 'Services',
            'business_name' => 'Corner Cafe',
            'job_role' => 'Cafe Assistant',
            'job_type' => 'full_time',
            'phone_number' => '777777777',
            'latitude' => 18.5204,
            'longitude' => 73.8567,
            'city' => 'Pune',
            'approved_at' => now(),
            'expires_at' => now()->addDays(5),
            'status' => 'approved',
            'plan_id' => 'plan-1',
        ]);

        Offer::create([
            'device_id' => 'feed-offer-device',
            'device_os' => 'android',
            'master_category' => 'Shopping',
            'business_name' => 'Raj Electronics',
            'offer_details' => 'Sale on appliances',
            'offer_type' => 'special_offer',
            'media' => ['images' => [], 'video' => null],
            'mobile_number' => '888888888',
            'latitude' => 18.5204,
            'longitude' => 73.8567,
            'city' => 'Pune',
            'approved_at' => now(),
            'expires_at' => now()->addDays(5),
            'status' => 'approved',
            'plan_id' => 'plan-1',
        ]);

        $feedResponse = $this->get(route('poster-feed'));
        $feedResponse->assertOk();
        $feedResponse->assertSee('Cafe Assistant');
        $feedResponse->assertSee('Sale on appliances');

        $jobsResponse = $this->get(route('poster-feed', ['type' => 'job']));
        $jobsResponse->assertOk();
        $jobsResponse->assertSee('Cafe Assistant');
        $jobsResponse->assertDontSee('Sale on appliances');

        $searchResponse = $this->get(route('poster-feed', ['q' => 'Raj']));
        $searchResponse->assertOk();
        $searchResponse->assertSee('Sale on appliances');
        $searchResponse->assertDontSee('Cafe Assistant');
    }

    public function test_empty_feed_displays_clearly_labeled_sample_posters(): void
    {
        $response = $this->get(route('poster-feed'));

        $response->assertOk();
        $response->assertSee('Fresh posters are on the way');
        $response->assertSee('Sample offer poster');
        $response->assertSee('Sample job poster');
    }
}
