<?php

namespace Tests\Feature;

use App\Models\OtpVerification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OtpApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sends_an_otp_through_the_configured_provider(): void
    {
        Http::fake([
            '*' => Http::response([
                'isSuccess' => true,
                'returnMessage' => 'You have sucessfully uploaded 1 no',
                'token' => null,
                'data' => '7982553609-provider-token',
            ]),
        ]);

        $response = $this->postJson('/api/v1/auth/otp/send', ['mobile' => '+91 79825-53609']);

        $response->assertOk()->assertJson([
            'success' => true,
            'message' => 'OTP sent successfully.',
        ]);
        $this->assertDatabaseHas('otp_verifications', [
            'mobile' => '917982553609',
            'provider_token' => '7982553609-provider-token',
        ]);
        Http::assertSent(function ($request): bool {
            $data = $request->data();

            return str_starts_with($request->url(), config('services.bulk_sms.url'))
                && $data['dest'] === '917982553609'
                && preg_match('/^Postergali - Use OTP \d{4} to complete your verification\. Please do not share this OTP with anyone\.\nUNITYGRID PVT LTD$/', $data['msg']) === 1;
        });
    }

    public function test_it_does_not_add_the_app_hash_key_to_the_sms_message(): void
    {
        Http::fake([
            '*' => Http::response(['isSuccess' => true], 200),
        ]);

        $this->postJson('/api/v1/auth/otp/send', [
            'mobile' => '7982553609',
            'appHashKey' => 'FA+9qCX9VSu',
        ])->assertOk();

        Http::assertSent(function ($request): bool {
            $message = $request->data()['msg'];

            return str_ends_with($message, "\nUNITYGRID PVT LTD")
                && !str_contains($message, 'FA+9qCX9VSu');
        });
    }

    public function test_it_does_not_store_an_otp_when_provider_rejects_it(): void
    {
        Http::fake(['*' => Http::response([
            'isSuccess' => false,
            'returnMessage' => 'Invalid sender ID',
        ], 200)]);

        $response = $this->postJson('/api/v1/auth/otp/send', ['mobile' => '7982553609']);

        $response->assertStatus(502)->assertJson([
            'success' => false,
            'message' => 'Invalid sender ID',
        ]);
        $this->assertDatabaseCount('otp_verifications', 0);
    }

    public function test_it_verifies_an_otp_once_and_rejects_invalid_codes(): void
    {
        OtpVerification::create([
            'mobile' => '7982553609',
            'code_hash' => Hash::make('2626'),
            'expires_at' => now()->addMinutes(5),
        ]);

        $this->postJson('/api/v1/auth/otp/verify', [
            'mobile' => '7982553609',
            'otp' => '1111',
        ])->assertStatus(422)->assertJsonValidationErrors(['otp']);

        $this->postJson('/api/v1/auth/otp/verify', [
            'mobile' => '7982553609',
            'otp' => '2626',
        ])->assertOk()->assertJson(['success' => true]);

        $this->postJson('/api/v1/auth/otp/verify', [
            'mobile' => '7982553609',
            'otp' => '2626',
        ])->assertStatus(422)->assertJsonValidationErrors(['otp']);
    }

    public function test_configured_test_bypass_skips_sending_and_only_accepts_its_fixed_code(): void
    {
        config([
            'otp.test_bypass_enabled' => true,
            'otp.test_bypass_mobile' => '7778889999',
            'otp.test_bypass_code' => '1234',
        ]);
        Http::fake();

        $this->postJson('/api/v1/auth/otp/send', ['mobile' => '7778889999'])
            ->assertOk()
            ->assertJson(['success' => true, 'message' => 'OTP sent successfully.']);

        Http::assertNothingSent();
        $this->assertDatabaseCount('otp_verifications', 0);

        $existingVerification = OtpVerification::create([
            'mobile' => '7778889999',
            'code_hash' => Hash::make('9999'),
            'expires_at' => now()->addMinutes(5),
        ]);

        $this->postJson('/api/v1/auth/otp/verify', [
            'mobile' => '7778889999',
            'otp' => '9999',
        ])->assertStatus(422)->assertJsonValidationErrors(['otp']);

        $this->postJson('/api/v1/auth/otp/verify', [
            'mobile' => '7778889999',
            'otp' => '1234',
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseCount('customers', 1);
        $this->assertNull($existingVerification->fresh()->verified_at);
    }

    public function test_test_bypass_is_inactive_unless_explicitly_enabled(): void
    {
        config([
            'otp.test_bypass_enabled' => false,
            'otp.test_bypass_mobile' => '7778889999',
            'otp.test_bypass_code' => '1234',
        ]);
        Http::fake([
            '*' => Http::response([
                'isSuccess' => true,
                'data' => 'test-provider-token',
            ]),
        ]);

        $this->postJson('/api/v1/auth/otp/send', ['mobile' => '7778889999'])->assertOk();

        Http::assertSent(fn ($request): bool => $request->data()['dest'] === '7778889999');
        $this->assertDatabaseHas('otp_verifications', [
            'mobile' => '7778889999',
            'provider_token' => 'test-provider-token',
        ]);
    }
}