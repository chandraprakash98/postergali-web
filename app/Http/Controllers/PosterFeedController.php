<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Models\Offer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PosterFeedController extends Controller
{
    public function index()
    {
        return view('poster-feed');
    }

    public function posts(Request $request)
    {
        $filters = $request->validate([
            'type' => ['sometimes', 'in:all,job,offer'],
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $type = $filters['type'] ?? 'all';
        $jobs = Job::query()
            ->active()
            ->selectRaw("'job' as type, id, temp_id as tempId, business_name, job_role as title, job_type as category, salary as highlight, city, latitude, longitude, phone_number as phone, created_at, null as media")
            ->toBase();

        $offers = Offer::query()
            ->active()
            ->selectRaw("'offer' as type, id, temp_id as tempId, business_name, offer_details as title, offer_type as category, null as highlight, city, latitude, longitude, mobile_number as phone, created_at, media")
            ->toBase();

        $query = DB::query()->fromSub($jobs->unionAll($offers), 'posters');

        if ($type !== 'all') {
            $query->where('type', $type);
        }

        $search = trim($filters['q'] ?? '');
        if ($search !== '') {
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery
                    ->where('business_name', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        $perPage = 24;
        $page = (int) ($filters['page'] ?? 1);
        $total = (clone $query)->count();
        $posters = (clone $query)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->orderByDesc('type')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get();

        foreach ($posters as $poster) {
            $media = is_string($poster->media) ? json_decode($poster->media, true) : [];
            $imagePath = is_array($media) ? ($media['images'][0] ?? null) : null;
            $poster->image_url = $imagePath ? Storage::disk('public')->url($imagePath) : null;
            unset($poster->media);
        }

        return response()->json([
            'data' => $posters,
            'pagination' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => max(1, (int) ceil($total / $perPage)),
                'has_more' => $page * $perPage < $total,
            ],
        ]);
    }
}
