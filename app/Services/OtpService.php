<?php

namespace App\Services;

use App\Exceptions\OtpProviderException;
use App\Models\OtpVerification;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class OtpService
{
    public function send(string $mobile, ?string $appHashKey = null): ?OtpVerification
    {
        $testBypass = $this->testBypassCredentials();
        if ($testBypass !== null && hash_equals($testBypass['mobile'], $mobile)) {
            return null;
        }

        $code = $this->generateCode();
        $expiresAt = now()->addMinutes((int) config('otp.expiry_minutes', 5));

        $message = "Postergali - Use OTP {$code} to complete your verification. Please do not share this OTP with anyone.\nUNITYGRID PVT LTD";
        if ($appHashKey !== null) {
            $message .= "\n{$appHashKey}";
        }

        $requestData = [
            'uname' => config('services.bulk_sms.username'),
            'pass' => config('services.bulk_sms.password'),
            'send' => config('services.bulk_sms.sender'),
            'dest' => $mobile,
            'msg' => $message,
        ];

        Log::info('OTP provider request started.', [
            'url' => config('services.bulk_sms.url'),
            'username' => $requestData['uname'],
            'sender' => $requestData['send'],
            'destination' => $requestData['dest'],
            'message' => preg_replace('/\b\d{4}\b/', '[REDACTED]', $message),
        ]);

        $response = $this->client()->get(config('services.bulk_sms.url'), $requestData);
        $responseBody = $response->json();

        Log::info('OTP provider response received.', [
            'status' => $response->status(),
            'body' => is_array($responseBody) ? $responseBody : $response->body(),
        ]);

        if ($response->failed() || $response->json('isSuccess') !== true) {
            $providerMessage = $response->json('returnMessage');
            $providerMessage = is_string($providerMessage) && trim($providerMessage) !== ''
                ? $providerMessage
                : 'OTP provider rejected the message.';

            throw new OtpProviderException($providerMessage);
        }

        return OtpVerification::create([
            'mobile' => $mobile,
            'code_hash' => Hash::make($code),
            'expires_at' => $expiresAt,
            'provider_token' => $response->json('data'),
        ]);
    }

    public function verify(string $mobile, string $code): bool
    {
        $testBypass = $this->testBypassCredentials();
        if ($testBypass !== null && hash_equals($testBypass['mobile'], $mobile)) {
            return hash_equals($testBypass['code'], $code);
        }

        return DB::transaction(function () use ($mobile, $code): bool {
            $verification = OtpVerification::where('mobile', $mobile)
                ->whereNull('verified_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (!$verification || $verification->expires_at->isPast() || $verification->attempts >= (int) config('otp.max_attempts', 5)) {
                return false;
            }

            $verification->increment('attempts');

            if (!Hash::check($code, $verification->code_hash)) {
                return false;
            }

            $verification->forceFill(['verified_at' => now()])->save();

            return true;
        });
    }

    /**
     * @return array{mobile: string, code: string}|null
     */
    private function testBypassCredentials(): ?array
    {
        if (!config('otp.test_bypass_enabled', false)) {
            return null;
        }

        $mobile = preg_replace('/\D/', '', (string) config('otp.test_bypass_mobile', ''));
        $code = (string) config('otp.test_bypass_code', '');

        if (!preg_match('/^\d{7,15}$/', $mobile) || !preg_match('/^\d{4}$/', $code)) {
            throw new RuntimeException('OTP test bypass is enabled but its phone number or code is invalid.');
        }

        return ['mobile' => $mobile, 'code' => $code];
    }

    protected function generateCode(): string
    {
        return str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    }

    protected function client(): PendingRequest
    {
        return Http::acceptJson()
            ->connectTimeout((int) config('services.bulk_sms.timeout', 10))
            ->timeout((int) config('services.bulk_sms.timeout', 10));
    }
}