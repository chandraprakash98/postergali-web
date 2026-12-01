<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\Offer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosterFeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_nearby_feed_returns_jobs_and_offers_with_call_and_map_details(): void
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

        $response = $this->getJson('/poster-feed/nearby?latitude=18.5204&longitude=73.8567&radius=10');

        $response->assertOk();
        $response->assertJsonCount(2, 'data');
        $response->assertJsonFragment([
            'type' => 'job',
            'business_name' => 'Corner Cafe',
            'phone' => '777777777',
        ]);
        $response->assertJsonFragment([
            'type' => 'offer',
            'business_name' => 'Raj Electronics',
            'phone' => '888888888',
        ]);
    }

    public function test_nearby_feed_filters_by_poster_type_and_location_radius(): void
    {
        Job::create([
            'device_id' => 'nearby-job-device',
            'device_os' => 'android',
            'master_category' => 'Services',
            'business_name' => 'Nearby Cafe',
            'job_role' => 'Cafe Assistant',
            'phone_number' => '777777777',
            'latitude' => 18.5204,
            'longitude' => 73.8567,
            'city' => 'Pune',
            'approved_at' => now(),
            'expires_at' => now()->addDays(5),
            'status' => 'approved',
            'plan_id' => 'plan-1',
        ]);

        Job::create([
            'device_id' => 'outside-radius-job-device',
            'device_os' => 'android',
            'master_category' => 'Services',
            'business_name' => 'Outside Radius Cafe',
            'job_role' => 'Barista',
            'phone_number' => '666666666',
            'latitude' => 18.5604,
            'longitude' => 73.8967,
            'city' => 'Pune',
            'approved_at' => now(),
            'expires_at' => now()->addDays(5),
            'status' => 'approved',
            'plan_id' => 'plan-1',
        ]);

        Offer::create([
            'device_id' => 'nearby-offer-device',
            'device_os' => 'android',
            'master_category' => 'Shopping',
            'business_name' => 'Nearby Store',
            'offer_details' => 'Local sale',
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

        $response = $this->getJson('/poster-feed/nearby?latitude=18.5204&longitude=73.8567&radius=5&type=job');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.type', 'job');
        $response->assertJsonPath('data.0.business_name', 'Nearby Cafe');
        $response->assertJsonMissing(['business_name' => 'Outside Radius Cafe']);
    }

    public function test_feed_page_shows_location_controls_and_poster_action_dialog(): void
    {
        $response = $this->get(route('poster-feed'));

        $response->assertOk();
        $response->assertSee('Use my location');
        $response->assertSee('navigator.geolocation', false);
        $response->assertSee('Open in Maps');
        $response->assertSee('Call poster');
        $response->assertDontSee("What's happening around you?");
    }
}
