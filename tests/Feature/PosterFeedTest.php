<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\Offer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosterFeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_feed_returns_jobs_and_offers_with_call_and_map_details(): void
    {
        Job::create([
            'temp_id' => 'T002',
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
            'temp_id' => 'T003',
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

        $response = $this->getJson('/poster-feed/posts');

        $response->assertOk();
        $response->assertJsonCount(2, 'data');
        $response->assertJsonPath('pagination.total', 2);
        $response->assertJsonFragment([
            'type' => 'job',
            'tempId' => 'T002',
            'business_name' => 'Corner Cafe',
            'phone' => '777777777',
        ]);
        $response->assertJsonFragment([
            'type' => 'offer',
            'tempId' => 'T003',
            'business_name' => 'Raj Electronics',
            'phone' => '888888888',
        ]);
    }

    public function test_feed_filters_by_poster_type_and_search_text_without_location(): void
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
            'device_id' => 'far-away-job-device',
            'device_os' => 'android',
            'master_category' => 'Services',
            'business_name' => 'Far Away Cafe',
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

        $response = $this->getJson('/poster-feed/posts?type=job');

        $response->assertOk();
        $response->assertJsonCount(2, 'data');
        $response->assertJsonPath('data.0.type', 'job');
        $response->assertJsonFragment(['business_name' => 'Nearby Cafe']);
        $response->assertJsonFragment(['business_name' => 'Far Away Cafe']);

        $searchResponse = $this->getJson('/poster-feed/posts?q=Nearby');
        $searchResponse->assertOk();
        $searchResponse->assertJsonCount(2, 'data');
        $searchResponse->assertJsonMissing(['business_name' => 'Far Away Cafe']);
    }

    public function test_feed_paginates_all_posters(): void
    {
        for ($index = 1; $index <= 25; $index++) {
            Job::create([
                'device_id' => "pagination-device-{$index}",
                'device_os' => 'android',
                'master_category' => 'Services',
                'business_name' => "Business {$index}",
                'job_role' => "Role {$index}",
                'phone_number' => '777777777',
                'latitude' => 18.5204,
                'longitude' => 73.8567,
                'city' => 'Pune',
                'approved_at' => now(),
                'expires_at' => now()->addDays(5),
                'status' => 'approved',
                'plan_id' => 'plan-1',
            ]);
        }

        $firstPage = $this->getJson('/poster-feed/posts?page=1');
        $firstPage->assertOk();
        $firstPage->assertJsonCount(24, 'data');
        $firstPage->assertJsonPath('pagination.has_more', true);

        $secondPage = $this->getJson('/poster-feed/posts?page=2');
        $secondPage->assertOk();
        $secondPage->assertJsonCount(1, 'data');
        $secondPage->assertJsonPath('pagination.has_more', false);
    }

    public function test_feed_page_shows_poster_filters_and_action_dialog_without_requesting_location(): void
    {
        $response = $this->get(route('poster-feed'));

        $response->assertOk();
        $response->assertSee('All posters');
        $response->assertSee('Load more posters');
        $response->assertDontSee('Use my location');
        $response->assertDontSee('navigator.geolocation', false);
        $response->assertSee('dialogPosterPreview');
        $response->assertSee('dialogLocation');
        $response->assertSee('Open in Maps');
        $response->assertSee('Call');
        $response->assertSee('Poster Wall');
    }
}
