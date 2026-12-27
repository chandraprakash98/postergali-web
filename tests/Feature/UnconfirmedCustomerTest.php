<?php

namespace Tests\Feature;

use App\Models\UnconfirmedCustomer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnconfirmedCustomerTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_unconfirmed_customer_endpoint_creates_record(): void
    {
        $response = $this->postJson('/api/v1/unconfirmed-customers', [
            'deviceId' => 'device-123',
            'intent' => 'poster_login',
            'language' => 'hi',
            'fcm' => 'fcm-token-123',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('created', true)
            ->assertJsonPath('data.deviceId', 'device-123')
            ->assertJsonPath('data.status', 'unconfirmed')
            ->assertJsonPath('data.language', 'hi');

        $this->assertDatabaseHas('unconfirmedCustomer', [
            'deviceId' => 'device-123',
            'intent' => 'poster_login',
            'language' => 'hi',
            'fcm' => 'fcm-token-123',
            'status' => 'unconfirmed',
        ]);
    }

    public function test_create_endpoint_upserts_existing_device_and_preserves_missing_fields(): void
    {
        UnconfirmedCustomer::create([
            'deviceId' => 'device-456',
            'intent' => 'view_poster',
            'language' => 'hi',
            'fcm' => 'old-token',
            'status' => 'unconfirmed',
        ]);

        $this->postJson('/api/v1/unconfirmed-customers', [
            'deviceId' => 'device-456',
            'status' => 'confirmed',
        ])
            ->assertOk()
            ->assertJsonPath('created', false)
            ->assertJsonPath('data.status', 'confirmed');

        $this->assertDatabaseHas('unconfirmedCustomer', [
            'deviceId' => 'device-456',
            'intent' => 'view_poster',
            'language' => 'hi',
            'fcm' => 'old-token',
            'status' => 'confirmed',
        ]);
    }

    public function test_mobile_device_id_is_required(): void
    {
        $this->postJson('/api/v1/unconfirmed-customers', [
            'intent' => 'poster_login',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('deviceId');
    }
}
