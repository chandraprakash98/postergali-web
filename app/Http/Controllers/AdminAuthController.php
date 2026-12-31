<?php

namespace App\Http\Controllers;

use App\Models\AdSubcategory;
use App\Models\BatchRunLog;
use App\Models\BonusCoupon;
use App\Models\CreditLedger;
use App\Models\CreditSetting;
use App\Models\Customer;
use App\Models\Referral;
use App\Models\User;
use App\Models\Job;
use App\Models\Offer;
use App\Models\Plan;
use App\Models\PosterSetting;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\UgcReport;
use App\Models\CouponIncentive;
use App\Services\PaymentService;
use App\Services\CreditLedgerService;

use Carbon\Carbon;
use App\Services\PostergaliAlphaBatchService;
use App\Constants\NotificationContent;
use App\Services\FirebaseNotificationService;
use App\Services\FcmTokenResolver;
use App\Services\PosterPostingLimitService;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification as FcmNotification;

class AdminAuthController extends Controller
{
    public function showLogin()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:6',
        ], [
            'email.required' => 'Email is required',
            'email.email' => 'Please enter a valid email',
            'password.required' => 'Password is required',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return back()->withErrors(['email' => 'Invalid credentials'])->withInput();
        }

        if (!$user->is_admin) {
            return back()->withErrors(['email' => 'Unauthorized access'])->withInput();
        }

        Auth::login($user, $request->boolean('remember'));

        return redirect()->route('admin.dashboard')->with('success', 'Welcome back!');
    }

    public function storeNotification(Request $request)
    {
        $data = $request->validate([
            'device_id' => 'nullable|string|max:255',
            'fcm_tocken' => 'nullable|string|max:255',
            'mobile' => 'nullable|string|max:20',
        ]);

        if (empty($data['device_id']) && empty($data['fcm_tocken']) && empty($data['mobile'])) {
            return response()->json([
                'message' => 'Please provide at least one of device_id, fcm_tocken, or mobile.',
            ], 422);
        }

        $notification = Notification::create($data);

        return response()->json([
            'message' => 'Notification record stored successfully.',
            'notification' => $notification,
        ], 201);
    }

    private function renderDashboard(string $active, array $data = [])
    {
        return view('admin.dashboard', array_merge([
            'active'      => $active,
            'stats'       => $this->getStats(),
            'batchStatus' => $this->getBatchStatus(),
        ], $data));
    }

    public function dashboard()
    {
        return $this->renderDashboard('all', ['allAds' => $this->getAllAds()]);
    }

    public function allAds()
    {
        return $this->renderDashboard('all', ['allAds' => $this->getAllAds()]);
    }

    public function showAd(string $type, int $id)
    {
        if (!in_array($type, ['job', 'offer'])) {
            abort(404);
        }

        $model = $type === 'job' ? Job::findOrFail($id) : Offer::findOrFail($id);
        $plan = Plan::find($model->plan_id) ?: $model->plan;

        return view('admin.ad-details', [
            'type'               => $type,
            'ad'                 => $model,
            'plan'               => $plan,
            'jobSubcategories'   => AdSubcategory::namesForType('job'),
            'offerSubcategories' => AdSubcategory::namesForType('offer'),
        ]);
    }

    public function updateAdStatus(Request $request, string $type, int $id)
    {
        if (!in_array($type, ['job', 'offer'])) {
            abort(404);
        }

        $action = $request->input('action', 'status');

        if ($action === 'status') {
            $model = $type === 'job' ? Job::findOrFail($id) : Offer::findOrFail($id);
            $data = $request->validate([
                'status' => 'required|in:approved,rejected',
                'comment' => 'nullable|string|max:255',
                'subcategory' => 'nullable|string|max:100',
                'expires_at' => 'nullable|date',
            ]);

            $subcategory = trim((string) ($data['subcategory'] ?? ''));
            if ($subcategory === '') {
                $subcategory = trim((string) $model->subcategory);
            }

            if ($subcategory === '') {
                return back()
                    ->withErrors(['subcategory' => 'Please select a subcategory before approving or rejecting.'])
                    ->withInput();
            }

            $model->status = $data['status'];
            if (!empty($data['subcategory'])) {
                $model->subcategory = $data['subcategory'];
            }
            if ($type === 'job') {
                $model->status_comment = $data['comment'] ?? null;
            } else {
                $model->status_note = $data['comment'] ?? null;
            }
            $model->reviewed_by = Auth::user()->name;

            $planDuration = Plan::find($model->plan_id)?->duration ?? '1 day';
            if ($data['status'] === 'approved') {
                $model->approved_at = $model->approved_at ?: now();
                if (!empty($data['expires_at'])) {
                    $model->expires_at = Carbon::parse($data['expires_at'])->endOfDay();
                } else {
                    $model->expires_at = $this->calculateExpiryFromDuration($model->approved_at, $planDuration);
                }
            } else {
                $model->approved_at = null;
                $model->expires_at = null;
            }

            DB::transaction(function () use ($model, $data, $type, $id) {
                $model->save();

                if ($data['status'] === 'approved') {
                    $this->handleReferralCredit($model);
                    $this->handleCouponIncentive($model, $type);
                    return;
                }

                $mobile = $type === 'job' ? $model->phone_number : $model->mobile_number;
                app(PaymentService::class)->refundRejectedPoster($mobile, $id, $model->master_category, $type);
            });

            // Send FCM Notification using customer's fcm token from customers table (do not use model device_id)
            try {
                $phoneNumber = $type === 'job' ? $model->phone_number : $model->mobile_number;
                $customer = null;

                if (!empty($phoneNumber)) {
                    $normalizedPhone = preg_replace('/[^0-9]/', '', (string) $phoneNumber);
                    if ($normalizedPhone !== '') {
                        $customer = Customer::where('mobile', $normalizedPhone)
                            ->orWhere('mobile', (string) $phoneNumber)
                            ->first();
                    }
                }

                if (!$customer) {
                    $paymentCustomerId = Payment::where('job_or_offer_id', $model->id)
                        ->whereNotNull('customer_id')
                        ->value('customer_id');

                    if ($paymentCustomerId) {
                        $customer = Customer::where('customer_id', $paymentCustomerId)->first();
                    }
                }

                $fcmToken = $customer && !empty($customer->fcm) ? trim($customer->fcm) : null;

                if (empty($fcmToken) && !empty($phoneNumber)) {
                    $variants = (new PosterPostingLimitService())->getPhoneVariants($phoneNumber);
                    if (!empty($variants)) {
                        $fcmToken = Customer::whereIn('mobile', $variants)
                            ->whereNotNull('fcm')
                            ->where('fcm', '!=', '')
                            ->value('fcm');
                    }
                }

                if (empty($fcmToken)) {
                    Log::warning("Customer FCM token not found in customers table for ad #{$model->id} (phone: " . ($phoneNumber ?? 'unknown') . ")");
                } else {
                    $lang = Customer::normalizeLanguage($customer?->language ?? 'en');
                    $content = $data['status'] === 'approved'
                        ? NotificationContent::adApproved($lang)
                        : NotificationContent::adRejected($data['comment'] ?? null, $lang);

                    $title = $content['title'];
                    $body  = $content['body'];

                    $firebaseService = new FirebaseNotificationService();
                    $firebaseService->sendToToken($fcmToken, $title, $body, [
                        'ad_id' => (string) $model->id,
                        'type' => $type,
                        'status' => $data['status'],
                        'timestamp' => now()->toIso8601String(),
                    ]);

                    Log::info("FCM notification sent successfully using customer FCM token for ad #{$model->id}");
                }
            } catch (\Throwable $e) {
                Log::error("FCM send failed for ad #{$model->id}: " . $e->getMessage());
            }
        } else {
            // subcategory-only update (no notifications)
            $data = $request->validate([
                'subcategory' => 'nullable|string|max:100',
            ]);

            $model = $type === 'job' ? Job::findOrFail($id) : Offer::findOrFail($id);
            if (isset($data['subcategory'])) {
                $model->subcategory = $data['subcategory'];
                $model->save();
            }
        }

        return redirect()->route('admin.ad.show', ['type' => $type, 'id' => $id])->with('success', 'Ad updated successfully.');
    }

    public function pendingAds()
    {
        $jobs = Job::where('status', 'pending')->get()->map(fn($job) => [
            'id' => 'JOB-' . str_pad($job->id, 3, '0', STR_PAD_LEFT),
            'business_name' => $job->business_name,
            'phone' => $job->phone_number,
            'city' => $job->city,
            'status' => 'Pending Verification',
            'date' => $job->created_at ? $job->created_at->format('M d, Y') : 'N/A',
            'created_at' => $job->created_at ?? now(),
            'type' => 'Job',
            'model_id' => $job->id,
        ]);

        $offers = Offer::where('status', 'pending')->get()->map(fn($offer) => [
            'id' => 'OFF-' . str_pad($offer->id, 3, '0', STR_PAD_LEFT),
            'business_name' => $offer->business_name,
            'phone' => $offer->mobile_number,
            'city' => $offer->city,
            'status' => 'Pending Verification',
            'date' => $offer->created_at ? $offer->created_at->format('M d, Y') : 'N/A',
            'created_at' => $offer->created_at ?? now(),
            'type' => 'Offer',
            'model_id' => $offer->id,
        ]);

        $allAds = $jobs->concat($offers)->sortByDesc('created_at')->values();

        return $this->renderDashboard('pending', ['allAds' => $allAds]);
    }

    public function liveAds()
    {
        $jobs = $this->liveAdsQuery(Job::query())->get()->map(fn($job) => [
            'id' => 'JOB-' . str_pad($job->id, 3, '0', STR_PAD_LEFT),
            'business_name' => $job->business_name,
            'phone' => $job->phone_number,
            'city' => $job->city,
            'status' => 'Live',
            'date' => $job->created_at ? $job->created_at->format('M d, Y') : 'N/A',
            'created_at' => $job->created_at ?? now(),
            'type' => 'Job',
            'model_id' => $job->id,
        ]);

        $offers = $this->liveAdsQuery(Offer::query())->get()->map(fn($offer) => [
            'id' => 'OFF-' . str_pad($offer->id, 3, '0', STR_PAD_LEFT),
            'business_name' => $offer->business_name,
            'phone' => $offer->mobile_number,
            'city' => $offer->city,
            'status' => 'Live',
            'date' => $offer->created_at ? $offer->created_at->format('M d, Y') : 'N/A',
            'created_at' => $offer->created_at ?? now(),
            'type' => 'Offer',
            'model_id' => $offer->id,
        ]);

        $allAds = $jobs->concat($offers)->sortByDesc('created_at')->values();

        return $this->renderDashboard('live', ['allAds' => $allAds]);
    }

    public function expiredAds()
    {
        $jobs = $this->expiredAdsQuery(Job::query())->get()->map(fn($job) => [
            'id' => 'JOB-' . str_pad($job->id, 3, '0', STR_PAD_LEFT),
            'business_name' => $job->business_name,
            'phone' => $job->phone_number,
            'city' => $job->city,
            'status' => 'Expired',
            'date' => $job->created_at ? $job->created_at->format('M d, Y') : 'N/A',
            'created_at' => $job->created_at ?? now(),
            'type' => 'Job',
            'model_id' => $job->id,
        ]);

        $offers = $this->expiredAdsQuery(Offer::query())->get()->map(fn($offer) => [
            'id' => 'OFF-' . str_pad($offer->id, 3, '0', STR_PAD_LEFT),
            'business_name' => $offer->business_name,
            'phone' => $offer->mobile_number,
            'city' => $offer->city,
            'status' => 'Expired',
            'date' => $offer->created_at ? $offer->created_at->format('M d, Y') : 'N/A',
            'created_at' => $offer->created_at ?? now(),
            'type' => 'Offer',
            'model_id' => $offer->id,
        ]);

        $allAds = $jobs->concat($offers)->sortByDesc('created_at')->values();

        return $this->renderDashboard('expired', ['allAds' => $allAds]);
    }

    public function rejectedAds()
    {
        $jobs = Job::where('status', 'rejected')->get()->map(fn($job) => [
            'id' => 'JOB-' . str_pad($job->id, 3, '0', STR_PAD_LEFT),
            'business_name' => $job->business_name,
            'phone' => $job->phone_number,
            'city' => $job->city,
            'status' => 'Rejected',
            'date' => $job->created_at ? $job->created_at->format('M d, Y') : 'N/A',
            'created_at' => $job->created_at ?? now(),
            'type' => 'Job',
            'model_id' => $job->id,
        ]);

        $offers = Offer::where('status', 'rejected')->get()->map(fn($offer) => [
            'id' => 'OFF-' . str_pad($offer->id, 3, '0', STR_PAD_LEFT),
            'business_name' => $offer->business_name,
            'phone' => $offer->mobile_number,
            'city' => $offer->city,
            'status' => 'Rejected',
            'date' => $offer->created_at ? $offer->created_at->format('M d, Y') : 'N/A',
            'created_at' => $offer->created_at ?? now(),
            'type' => 'Offer',
            'model_id' => $offer->id,
        ]);

        $allAds = $jobs->concat($offers)->sortByDesc('created_at')->values();

        return $this->renderDashboard('rejected', ['allAds' => $allAds]);
    }

    public function pricingInfo()
    {
        $plans = Plan::orderBy('price')->get();
        return $this->renderDashboard('pricing', ['plans' => $plans]);
    }

    public function createPlan()
    {
        return view('admin.plans.form', ['plan' => null]);
    }

    public function storePlan(Request $request)
    {
        $data = $request->validate([
            'plan_title' => ['required', 'string', 'max:255'],
            'duration' => ['required', 'string', 'max:100'],
            'price' => ['required', 'numeric', 'min:0'],
        ]);

        Plan::create($data);

        return redirect()->route('admin.pricingInfo')->with('success', 'Plan created successfully.');
    }

    public function editPlan(Plan $plan)
    {
        return view('admin.plans.form', ['plan' => $plan]);
    }

    public function updatePlan(Request $request, Plan $plan)
    {
        $data = $request->validate([
            'plan_title' => ['required', 'string', 'max:255'],
            'duration' => ['required', 'string', 'max:100'],
            'price' => ['required', 'numeric', 'min:0'],
        ]);

        $plan->update($data);

        return redirect()->route('admin.pricingInfo')->with('success', 'Plan updated successfully.');
    }

    public function influencers()
    {
        $influencers = BonusCoupon::orderBy('influencer_name')->get();
        return $this->renderDashboard('influencers', ['influencers' => $influencers]);
    }

    public function analytics(Request $request)
    {
        $customers = $this->influencerOnboardingQuery($request)
            ->orderByDesc('c.created_at')
            ->orderBy('c.customer_id')
            ->paginate(25)
            ->withQueryString();

        return $this->renderDashboard('analytics', [
            'customers' => $customers,
            'influencerCoupons' => BonusCoupon::orderBy('influencer_name')->get([
                'influencer_bonus_coupon_id',
                'influencer_name',
            ]),
        ]);
    }

    public function exportAnalytics(Request $request)
    {
        $customers = $this->influencerOnboardingQuery($request)
            ->orderByDesc('c.created_at')
            ->orderBy('c.customer_id');

        $filename = 'influencer-onboardings-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($customers): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('Unable to open the CSV output stream.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Customer ID',
                'Mobile',
                'Coupon Code',
                'Influencer Name',
                'Coupon Status',
                'Onboarded At',
            ], ',', '"', '');

            $customers->chunk(500, function ($rows) use ($output): void {
                foreach ($rows as $customer) {
                    fputcsv($output, [
                        $this->spreadsheetSafeValue($customer->customer_id),
                        $this->spreadsheetSafeValue($customer->mobile),
                        $this->spreadsheetSafeValue($customer->coupon_code),
                        $this->spreadsheetSafeValue($customer->influencer_name),
                        $this->spreadsheetSafeValue($customer->coupon_status),
                        $this->spreadsheetSafeValue($customer->onboarded_at),
                    ], ',', '"', '');
                }
            });

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function influencerOnboardingQuery(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'coupon_code' => ['nullable', 'string', 'max:255'],
        ]);

        $query = DB::table('customers as c')
            ->leftJoin('bonus_coupons as bc', 'bc.influencer_bonus_coupon_id', '=', 'c.influencer_bonus_coupon_id')
            ->select([
                'c.customer_id',
                'c.mobile',
                'c.influencer_bonus_coupon_id as coupon_code',
                'bc.influencer_name',
                'bc.bonus_coupon_status as coupon_status',
                'c.created_at as onboarded_at',
            ])
            ->whereNotNull('c.influencer_bonus_coupon_id')
            ->whereRaw("TRIM(c.influencer_bonus_coupon_id) <> ''");

        if (!empty($filters['q'])) {
            $search = trim($filters['q']);
            $query->where(function ($builder) use ($search): void {
                $builder->where('c.customer_id', 'like', "%{$search}%")
                    ->orWhere('c.mobile', 'like', "%{$search}%")
                    ->orWhere('c.influencer_bonus_coupon_id', 'like', "%{$search}%")
                    ->orWhere('bc.influencer_name', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['coupon_code'])) {
            $query->where('c.influencer_bonus_coupon_id', $filters['coupon_code']);
        }

        return $query;
    }

    private function spreadsheetSafeValue(mixed $value): string
    {
        $value = (string) ($value ?? '');

        return preg_match('/^[\t\r\n ]*[=+\-@]/', $value) ? "'" . $value : $value;
    }

    public function createInfluencer()
    {
        return view('admin.influencers.form', ['influencer' => null]);
    }

    public function storeInfluencer(Request $request)
    {
        $data = $request->validate([
            'influencer_name' => ['required', 'string', 'max:255'],
            'influencer_bonus_coupon_id' => ['required', 'string', 'max:255', 'unique:bonus_coupons,influencer_bonus_coupon_id'],
            'bonus_coupon_poster_credit' => ['required', 'numeric', 'min:0'],
            'bonus_coupon_status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        BonusCoupon::create($data);

        return redirect()->route('admin.influencers')->with('success', 'Influencer created successfully.');
    }

    public function editInfluencer(BonusCoupon $bonusCoupon)
    {
        return view('admin.influencers.form', ['influencer' => $bonusCoupon]);
    }

    public function updateInfluencer(Request $request, BonusCoupon $bonusCoupon)
    {
        $data = $request->validate([
            'influencer_name' => ['required', 'string', 'max:255'],
            'influencer_bonus_coupon_id' => [
                'required',
                'string',
                'max:255',
                Rule::unique('bonus_coupons', 'influencer_bonus_coupon_id')->ignore($bonusCoupon->id),
            ],
            'bonus_coupon_poster_credit' => ['required', 'numeric', 'min:0'],
            'bonus_coupon_status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $bonusCoupon->update($data);

        return redirect()->route('admin.influencers')->with('success', 'Influencer updated successfully.');
    }

    public function deleteInfluencer(BonusCoupon $bonusCoupon)
    {
        $bonusCoupon->delete();

        return redirect()->route('admin.influencers')->with('success', 'Influencer deleted successfully.');
    }

    public function referrals()
    {
        $referrals = Referral::orderBy('created_at', 'desc')->get();
        return $this->renderDashboard('referrals', ['referrals' => $referrals]);
    }

    public function ugcReports()
    {
        $reports = UgcReport::latest()->paginate(25);
        $jobIds = $reports->getCollection()
            ->where('content_type', 'job')
            ->pluck('content_id');
        $offerIds = $reports->getCollection()
            ->where('content_type', 'offer')
            ->pluck('content_id');

        $jobs = Job::whereIn('id', $jobIds)->get()->keyBy('id');
        $offers = Offer::whereIn('id', $offerIds)->get()->keyBy('id');

        $reports->getCollection()->each(function (UgcReport $report) use ($jobs, $offers): void {
            $posters = $report->content_type === 'job' ? $jobs : $offers;
            $report->setAttribute('poster', $posters->get($report->content_id));
        });

        return $this->renderDashboard('reports', ['reports' => $reports]);
    }

    public function creditSettings()
    {
        $settings = CreditSetting::getSettings();
        return $this->renderDashboard('credit-settings', ['creditSettings' => $settings]);
    }

    public function updateCreditSettings(Request $request)
    {
        $data = $request->validate([
            'signup_credit'   => ['required', 'numeric', 'min:0', 'max:1000000'],
            'referral_credit' => ['required', 'numeric', 'min:0', 'max:1000000'],
        ]);

        $settings = CreditSetting::getSettings();
        $settings->update([
            'signup_credit'   => $data['signup_credit'],
            'referral_credit' => $data['referral_credit'],
            'updated_by'      => Auth::user()->name ?? 'Admin',
        ]);

        return redirect()->route('admin.creditSettings')->with('success', 'Credit configuration amounts updated successfully.');
    }

    public function posterLimitSettings()
    {
        $settings = PosterSetting::query()->latest('id')->first();

        return $this->renderDashboard('poster-limit-settings', [
            'dailyPosterLimit' => $settings?->daily_limit_per_phone
                ?? config('posters.daily_limit_per_phone', 2),
        ]);
    }

    public function updatePosterLimitSettings(Request $request)
    {
        $data = $request->validate([
            'daily_limit_per_phone' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ]);

        $settings = PosterSetting::query()->latest('id')->first() ?? new PosterSetting();
        $settings->fill([
            'daily_limit_per_phone' => $data['daily_limit_per_phone'],
            'updated_by' => Auth::user()->name ?? 'Admin',
        ])->save();

        return redirect()->route('admin.posterLimitSettings')
            ->with('success', 'Daily poster limit updated successfully.');
    }

    private function getAllAds()
    {
        $jobs = Job::all()->map(fn($job) => [
            'id' => 'JOB-' . str_pad($job->id, 3, '0', STR_PAD_LEFT),
            'business_name' => $job->business_name,
            'phone' => $job->phone_number,
            'city' => $job->city,
            'status' => $this->displayAdStatus($job),
            'date' => $job->created_at ? $job->created_at->format('M d, Y') : 'N/A',
            'created_at' => $job->created_at ?? now(),
            'type' => 'Job',
            'model_id' => $job->id,
        ]);

        $offers = Offer::all()->map(fn($offer) => [
            'id' => 'OFF-' . str_pad($offer->id, 3, '0', STR_PAD_LEFT),
            'business_name' => $offer->business_name,
            'phone' => $offer->mobile_number,
            'city' => $offer->city,
            'status' => $this->displayAdStatus($offer),
            'date' => $offer->created_at ? $offer->created_at->format('M d, Y') : 'N/A',
            'created_at' => $offer->created_at ?? now(),
            'type' => 'Offer',
            'model_id' => $offer->id,
        ]);

        return $jobs->concat($offers)->sortByDesc('created_at')->values();
    }

    private function getStats()
    {
        $pendingJobs = Job::where('status', 'pending')->count();
        $pendingOffers = Offer::where('status', 'pending')->count();
        $liveJobs = $this->liveAdsQuery(Job::query())->count();
        $liveOffers = $this->liveAdsQuery(Offer::query())->count();
        $rejectedJobs = Job::where('status', 'rejected')->count();
        $rejectedOffers = Offer::where('status', 'rejected')->count();
        $expiredJobs = $this->expiredAdsQuery(Job::query())->count();
        $expiredOffers = $this->expiredAdsQuery(Offer::query())->count();

        return [
            'pending' => $pendingJobs + $pendingOffers,
            'pending_jobs' => $pendingJobs,
            'pending_offers' => $pendingOffers,
            'live' => $liveJobs + $liveOffers,
            'live_jobs' => $liveJobs,
            'live_offers' => $liveOffers,
            'rejected' => $rejectedJobs + $rejectedOffers,
            'rejected_jobs' => $rejectedJobs,
            'rejected_offers' => $rejectedOffers,
            'expired' => $expiredJobs + $expiredOffers,
            'expired_jobs' => $expiredJobs,
            'expired_offers' => $expiredOffers,
        ];
    }

    private function liveAdsQuery(Builder $query): Builder
    {
        return $query
            ->where('status', 'approved')
            ->where(function (Builder $query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }

    private function expiredAdsQuery(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->where('status', 'expired')
                ->orWhere(function (Builder $query) {
                    $query->where('status', 'approved')
                        ->whereNotNull('expires_at')
                        ->where('expires_at', '<=', now());
                });
        });
    }

    private function displayAdStatus(Job|Offer $ad): string
    {
        if ($ad->status === 'approved' && $ad->expires_at && $ad->expires_at->lte(now())) {
            return 'Expired';
        }

        return ucfirst($ad->status);
    }

    private function handleReferralCredit($model): void
    {
        $phoneNumber = null;

        if ($model instanceof Job) {
            $phoneNumber = $model->phone_number;
        } elseif ($model instanceof Offer) {
            $phoneNumber = $model->mobile_number;
        }

        if (empty($phoneNumber)) {
            return;
        }

        $normalizedPhone = preg_replace('/[^0-9]/', '', (string) $phoneNumber);
        if ($normalizedPhone === '') {
            return;
        }

        $referral = Referral::where('referral_mobile', $normalizedPhone)->first();
        if (!$referral) {
            return;
        }

        $referrerCustomer = Customer::where('mobile', preg_replace('/[^0-9]/', '', (string) $referral->referrer_mobile))->first();
        if (!$referrerCustomer) {
            return;
        }

        if (strtolower((string) $referral->status) === 'success') {
            return;
        }

        $referralReward = CreditSetting::getReferralCredit();
        $ledgerEntry = app(CreditLedgerService::class)->credit(
            customerId: $referrerCustomer->customer_id,
            amount: $referralReward,
            description: 'Referral reward credit',
            category: CreditLedger::CATEGORY_BONUS,
            referenceType: 'referral',
            referenceId: (string) $referral->id,
            idempotencyKey: "referral-reward:{$referral->id}",
        );

        $referral->status = 'Success';
        $referral->save();

        // Dispatch congratulations push notification to the referrer customer
        $this->sendReferralRewardNotification($referrerCustomer, (float) $ledgerEntry->balance_after, $referralReward);
    }

    /**
     * Dispatch FCM notification to referrer customer upon successful referral reward.
     */
    private function sendReferralRewardNotification(Customer $referrerCustomer, float $newBalance, float|int $rewardAmount = 100): void
    {
        try {
            $token = (new FcmTokenResolver())->resolve($referrerCustomer->mobile, $referrerCustomer->device_id ?? null);
            if (!$token && !empty($referrerCustomer->fcm)) {
                $token = $referrerCustomer->fcm;
            }

            if ($token) {
                $firebaseService = new FirebaseNotificationService();
                $lang    = Customer::normalizeLanguage($referrerCustomer->language ?? 'en');
                $content = NotificationContent::referralReward($rewardAmount, $lang);
                $title   = $content['title'];
                $body    = $content['body'];

                $firebaseService->sendToToken($token, $title, $body, [
                    'type'          => 'referral_credit',
                    'customer_id'   => (string) $referrerCustomer->customer_id,
                    'credits_added' => (string) $rewardAmount,
                    'balance'       => (string) $newBalance,
                ]);

                Log::info("Referral reward FCM sent to customer #{$referrerCustomer->customer_id} (amount: {$rewardAmount})");
            } else {
                Log::info("No FCM token found for referrer customer #{$referrerCustomer->customer_id}");
            }
        } catch (\Throwable $e) {
            Log::warning("Failed to send referral reward notification: {$e->getMessage()}");
        }
    }

    /**
     * Handle coupon incentive creation upon poster approval if customer used an active coupon.
     */
    private function handleCouponIncentive($model, string $type): void
    {
        $phoneNumber = null;
        if ($model instanceof Job) {
            $phoneNumber = $model->phone_number;
        } elseif ($model instanceof Offer) {
            $phoneNumber = $model->mobile_number;
        }

        $customer = null;
        if (!empty($phoneNumber)) {
            $normalizedPhone = preg_replace('/[^0-9]/', '', (string) $phoneNumber);
            if ($normalizedPhone !== '') {
                $customer = Customer::where('mobile', $normalizedPhone)
                    ->orWhere('mobile', (string) $phoneNumber)
                    ->first();
            }
        }

        if (!$customer) {
            $paymentCustomerId = Payment::where('job_or_offer_id', $model->id)
                ->whereNotNull('customer_id')
                ->value('customer_id');

            if ($paymentCustomerId) {
                $customer = Customer::where('customer_id', $paymentCustomerId)->first();
            }
        }

        if (!$customer) {
            return;
        }

        // Step 1 — Check Coupon Code
        $couponCode = trim((string) ($customer->influencer_bonus_coupon_id ?? ''));
        if ($couponCode === '') {
            return;
        }

        // 3. Duplicate Protection
        $alreadyRecorded = CouponIncentive::where('ad_id', $model->id)
            ->where('customer_id', $customer->customer_id)
            ->exists();

        if ($alreadyRecorded) {
            return;
        }

        // Step 3 — Calculate poster_count
        $latestIncentive = CouponIncentive::where('customer_id', $customer->customer_id)
            ->latest('id')
            ->lockForUpdate()
            ->first();

        $posterCount = $latestIncentive ? ((int) $latestIncentive->poster_count + 1) : 1;

        // Step 4 — Determine payment_method
        $payment = Payment::where('job_or_offer_id', $model->id)
            ->where('customer_id', $customer->customer_id)
            ->where(function ($query) use ($model, $type) {
                if (!empty($model->master_category)) {
                    $query->where('item_type', $model->master_category)
                        ->orWhere('item_type', $type);
                } else {
                    $query->where('item_type', $type);
                }
            })
            ->latest('id')
            ->first();

        if (!$payment) {
            $payment = Payment::where('job_or_offer_id', $model->id)
                ->where('customer_id', $customer->customer_id)
                ->latest('id')
                ->first();
        }

        if (!$payment) {
            $payment = Payment::where('job_or_offer_id', $model->id)
                ->latest('id')
                ->first();
        }

        $paymentMethod = 'free';
        if ($payment) {
            $paymentType = strtoupper(trim((string) ($payment->payment_type ?? '')));
            $creditMode = strtolower(trim((string) ($payment->credit_mode ?? '')));
            $razorpayAmount = (float) ($payment->razorpay_amount ?? 0);

            if ($paymentType === 'FULL_UPI' || $paymentType === 'SEMI' || $creditMode === 'full_upi' || $creditMode === 'semi' || $razorpayAmount > 0) {
                $paymentMethod = 'paid';
            } else {
                $paymentMethod = 'free';
            }
        }

        // Step 2 — Create Coupon-Incentive Record
        CouponIncentive::create([
            'influencer_bonus_coupon_id' => $couponCode,
            'ad_id'                      => $model->id,
            'customer_id'                => $customer->customer_id,
            'mobile_number'              => (string) ($customer->mobile ?: $phoneNumber),
            'usage_date'                 => now()->toDateString(),
            'payment_method'             => $paymentMethod,
            'poster_count'               => $posterCount,
            'incentive_processed_date'   => null,
        ]);

        Log::info("Coupon incentive recorded for customer {$customer->customer_id}, ad #{$model->id}, poster_count {$posterCount}, method {$paymentMethod}");
    }

    private function calculateExpiryFromDuration($approvedAt, string $duration)
    {
        $approvedAt = $approvedAt instanceof \Carbon\Carbon ? $approvedAt : Carbon::parse($approvedAt);
        $value = trim(strtolower($duration));

        if ($value === 'today' || $value === 'same day' || $value === '0' || $value === '0 day' || $value === '0 days') {
            $expiry = $approvedAt->copy();
        } elseif (preg_match('/^(\d+)\s*(day|days|d)$/', $value, $matches)) {
            $expiry = $approvedAt->copy()->addDays((int) $matches[1]);
        } elseif (preg_match('/^(\d+)\s*(week|weeks|w)$/', $value, $matches)) {
            $expiry = $approvedAt->copy()->addWeeks((int) $matches[1]);
        } elseif (preg_match('/^(\d+)\s*(month|months|m)$/', $value, $matches)) {
            $expiry = $approvedAt->copy()->addMonths((int) $matches[1]);
        } elseif (preg_match('/^(\d+)\s*(year|years|y)$/', $value, $matches)) {
            $expiry = $approvedAt->copy()->addYears((int) $matches[1]);
        } elseif (is_numeric($value)) {
            $expiry = $approvedAt->copy()->addDays((int) $value);
        } else {
            $numericValue = (int) filter_var($value, FILTER_SANITIZE_NUMBER_INT);
            if ($numericValue > 0) {
                $expiry = $approvedAt->copy()->addDays($numericValue);
            } else {
                $expiry = $approvedAt->copy()->addDay();
            }
        }

        return $expiry->endOfDay();
    }

    private function getBatchStatus(): array
    {
        return (new PostergaliAlphaBatchService())->getStatus();
    }

    public function batchStatus()
    {
        return response()->json($this->getBatchStatus());
    }

    public function batchMonitor()
    {
        return view('admin.batch-monitor', [
            'active'      => 'batch',
            'batchStatus' => $this->getBatchStatus(),
            'stats'       => $this->getStats(),
        ]);
    }

    public function logout()
    {
        Auth::logout();
        return redirect()->route('admin.login')->with('success', 'Logged out successfully');
    }
}
