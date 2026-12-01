<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Models\Offer;
use App\Services\LocationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PosterFeedController extends Controller
{
    public function index()
    {
        return view('poster-feed');
    }

    public function nearby(Request $request)
    {
        $filters = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius' => ['sometimes', 'numeric', 'min:1', 'max:50'],
            'type' => ['sometimes', 'in:all,job,offer'],
        ]);

        $latitude = (float) $filters['latitude'];
        $longitude = (float) $filters['longitude'];
        $radius = (float) ($filters['radius'] ?? 10);
        $type = $filters['type'] ?? 'all';
        $posters = collect();

        if ($type === 'all' || $type === 'job') {
            $jobs = Job::nearby($latitude, $longitude, $radius)
                ->active()
                ->addSelect('phone_number')
                ->get()
                ->map(fn (Job $job) => [
                    'type' => 'job',
                    'id' => $job->id,
                    'business_name' => $job->business_name,
                    'title' => $job->job_role,
                    'category' => $job->job_type,
                    'highlight' => $job->salary,
                    'city' => $job->city,
                    'latitude' => (float) $job->latitude,
                    'longitude' => (float) $job->longitude,
                    'phone' => $job->phone_number,
                    'distance_km' => LocationService::calculateDistance(
                        $latitude,
                        $longitude,
                        (float) $job->latitude,
                        (float) $job->longitude
                    ),
                ]);

            $posters = $posters->concat($jobs);
        }

        if ($type === 'all' || $type === 'offer') {
            $offers = Offer::nearby($latitude, $longitude, $radius)
                ->active()
                ->addSelect('mobile_number', 'media', 'amount')
                ->get()
                ->map(function (Offer $offer) use ($latitude, $longitude) {
                    $imagePath = $offer->media['images'][0] ?? null;

                    return [
                        'type' => 'offer',
                        'id' => $offer->id,
                        'business_name' => $offer->business_name,
                        'title' => $offer->offer_details,
                        'category' => $offer->offer_type,
                        'highlight' => $offer->amount,
                        'city' => $offer->city,
                        'latitude' => (float) $offer->latitude,
                        'longitude' => (float) $offer->longitude,
                        'phone' => $offer->mobile_number,
                        'image_url' => $imagePath ? Storage::disk('public')->url($imagePath) : null,
                        'distance_km' => LocationService::calculateDistance(
                            $latitude,
                            $longitude,
                            (float) $offer->latitude,
                            (float) $offer->longitude
                        ),
                    ];
                });

            $posters = $posters->concat($offers);
        }

        return response()->json([
            'data' => $posters
                ->filter(fn (array $poster) => $poster['distance_km'] <= $radius)
                ->sortBy('distance_km')
                ->values(),
            'radius_km' => $radius,
        ]);
    }
}
