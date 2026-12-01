<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Models\Offer;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PosterFeedController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'type' => ['sometimes', 'in:all,job,offer'],
            'q' => ['sometimes', 'string', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $jobs = Job::query()
            ->active()
            ->selectRaw("'job' as type, id, business_name, job_role as title, job_type as category, salary as highlight, city, created_at, expires_at, null as media")
            ->toBase();

        $offers = Offer::query()
            ->active()
            ->selectRaw("'offer' as type, id, business_name, offer_details as title, offer_type as category, amount as highlight, city, created_at, expires_at, media")
            ->toBase();

        $feed = $jobs->unionAll($offers);
        $query = DB::query()->fromSub($feed, 'posters');

        if (($filters['type'] ?? 'all') !== 'all') {
            $query->where('type', $filters['type']);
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

        $perPage = 12;
        $page = (int) ($filters['page'] ?? 1);
        $total = (clone $query)->count();
        $posters = (clone $query)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get();

        foreach ($posters as $poster) {
            $media = is_string($poster->media) ? json_decode($poster->media, true) : [];
            $imagePath = is_array($media) ? ($media['images'][0] ?? null) : null;
            $poster->image_url = $imagePath ? Storage::disk('public')->url($imagePath) : null;
        }

        $posters = new LengthAwarePaginator(
            $posters,
            $total,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('poster-feed', [
            'posters' => $posters,
            'selectedType' => $filters['type'] ?? 'all',
            'search' => $search,
        ]);
    }
}
