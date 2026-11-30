<?php

return [
    'expiry_minutes' => (int) env('OTP_EXPIRY_MINUTES', 5),
    'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 5),
    'test_bypass_enabled' => (bool) env('OTP_TEST_BYPASS_ENABLED', false),
    'test_bypass_mobile' => env('OTP_TEST_BYPASS_MOBILE'),
    'test_bypass_code' => env('OTP_TEST_BYPASS_CODE'),
];