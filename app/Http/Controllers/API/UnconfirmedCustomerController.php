<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\UnconfirmedCustomer;
use Illuminate\Http\Request;

class UnconfirmedCustomerController extends Controller
{
    public function store(Request $request)
    {
        $hasIntent = $request->has('intent');
        $hasLanguage = $request->has('language') || $request->has('lang');
        $hasFcm = $request->has('fcm') || $request->has('fcm_token');
        $hasStatus = $request->has('status');

        $request->merge([
            'deviceId' => $request->input(
                'deviceId',
                $request->input('device_id', $request->input('mobiledeviceId', $request->input('mobileDeviceId')))
            ),
            'fcm' => $request->input('fcm', $request->input('fcm_token')),
            'language' => $request->input('language', $request->input('lang')),
        ]);

        $validated = $request->validate([
            'deviceId' => ['required', 'string', 'max:255'],
            'intent' => ['nullable', 'string', 'max:255'],
            'language' => ['nullable', 'string', 'max:10'],
            'fcm' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:50'],
        ]);

        $attributes = [];
        if ($hasIntent) {
            $attributes['intent'] = $validated['intent'] ?? null;
        }
        if ($hasLanguage) {
            $attributes['language'] = UnconfirmedCustomer::normalizeLanguage($validated['language'] ?? null);
        }
        if ($hasFcm) {
            $attributes['fcm'] = $validated['fcm'] ?? null;
        }
        if ($hasStatus) {
            $attributes['status'] = !empty($validated['status'])
                ? strtolower(trim($validated['status']))
                : UnconfirmedCustomer::STATUS_UNCONFIRMED;
        }

        $record = UnconfirmedCustomer::firstOrNew([
            'deviceId' => $validated['deviceId'],
        ]);

        if (!$record->exists) {
            $attributes = array_merge([
                'language' => 'en',
                'status' => UnconfirmedCustomer::STATUS_UNCONFIRMED,
            ], $attributes);
        }

        $record->fill($attributes);
        $record->save();

        return response()->json([
            'success' => true,
            'created' => $record->wasRecentlyCreated,
            'data' => $record,
        ], $record->wasRecentlyCreated ? 201 : 200);
    }
}
