<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\Offer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class JobApiMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_submission_stores_media_and_job_get_endpoints_return_it(): void
    {
        Storage::fake('public');

        $response = $this->post('/api/v1/jobs', [
            'temp_id' => 'job-with-media',
            'device_id' => 'job-device',
            'device_os' => 'android',
            'master_category' => 'Services',
            'business_name' => 'Cafe Mocha',
            'job_role' => 'Barista',
            'job_type' => 'full_time',
            'phone_number' => '9876543210',
            'latitude' => 28.5914,
            'longitude' => 77.4021,
            'city' => 'Noida',
            'plan_id' => 'plan-1',
            'images' => [UploadedFile::fake()->image('job.jpg')],
            'video' => UploadedFile::fake()->create('job.mp4', 100, 'video/mp4'),
        ]);

        $response->assertCreated();

        $imagePath = $response->json('media.images.0');
        $videoPath = $response->json('media.video');
        $this->assertStringStartsWith('jobs/images/', $imagePath);
        $this->assertStringStartsWith('jobs/videos/', $videoPath);
        Storage::disk('public')->assertExists($imagePath);
        Storage::disk('public')->assertExists($videoPath);

        $job = Job::findOrFail($response->json('id'));
        $job->update(['status' => 'approved', 'approved_at' => now()]);

        $this->getJson('/api/v1/jobs?latitude=28.5914&longitude=77.4021')
            ->assertOk()
            ->assertJsonPath('data.0.media.images.0', $imagePath)
            ->assertJsonPath('data.0.media.video', $videoPath);

        $this->getJson('/api/v1/jobs/search?device_id=job-device')
            ->assertOk()
            ->assertJsonPath('data.0.media.images.0', $imagePath)
            ->assertJsonPath('data.0.media.video', $videoPath);

        $this->getJson("/api/v1/jobs/{$job->id}")
            ->assertOk()
            ->assertJsonPath('media.images.0', $imagePath)
            ->assertJsonPath('media.video', $videoPath);
    }

    public function test_offer_list_includes_media_like_job_list(): void
    {
        Offer::create([
            'temp_id' => 'offer-with-media',
            'device_id' => 'offer-device',
            'device_os' => 'android',
            'master_category' => 'OFFER',
            'business_name' => 'Pizza House',
            'offer_details' => '50% off',
            'media' => ['images' => ['offers/images/pizza.jpg'], 'video' => null],
            'mobile_number' => '9876543211',
            'latitude' => 28.5914,
            'longitude' => 77.4021,
            'city' => 'Noida',
            'status' => 'approved',
            'approved_at' => now(),
            'plan_id' => 'plan-1',
        ]);

        $this->getJson('/api/v1/offers?latitude=28.5914&longitude=77.4021')
            ->assertOk()
            ->assertJsonPath('data.0.media.images.0', 'offers/images/pizza.jpg')
            ->assertJsonPath('data.0.media.video', null);
    }
}
