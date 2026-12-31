<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Postergali</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        :root{
            --bg: #f4efe6;
            --sidebar: #9b342b;
            --accent: #e58b6a;
            --panel: #fffdf8;
            --muted: #79706b;
            --success: #2f8f6b;
            --danger: #d9534f;
        }

        body{
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Noto Sans', sans-serif;
            background: var(--bg);
            color: var(--muted);
        }

        .container{ display:flex; min-height:100vh; }

        .sidebar{ width:240px; background:var(--sidebar); color:#fff; padding:28px 22px; position:fixed; height:100vh; overflow-y:auto; display:flex; flex-direction:column; }
        .logo{ font-size:20px; font-weight:800; margin-bottom:30px; }
        .logo .menu-icon{ background:#fff; color:var(--sidebar); padding:8px; border-radius:8px; display:inline-block; }
        .menu-items{ display:flex; flex-direction:column; gap:14px; flex:1; }
        .sidebar-footer{ margin-top:auto; padding-top:20px; border-top:1px solid rgba(255,255,255,0.12); display:flex; flex-direction:column; gap:14px; }
        .menu-item{ color: rgba(255,255,255,0.95); text-decoration:none; padding:12px 14px; border-radius:10px; display:flex; gap:12px; align-items:center; font-weight:600; }
        .menu-item:hover{ background: rgba(255,255,255,0.06); }
        .menu-item.active{ background: rgba(255,255,255,0.12); }
        .settings-menu > summary{ list-style:none; cursor:pointer; }
        .settings-menu > summary::-webkit-details-marker{ display:none; }
        .settings-chevron{ margin-left:auto; transition:transform .2s ease; }
        .settings-menu[open] .settings-chevron{ transform:rotate(180deg); }
        .settings-submenu{ display:flex; flex-direction:column; gap:4px; margin:4px 0 0 18px; padding-left:10px; border-left:1px solid rgba(255,255,255,0.2); }
        .settings-submenu .menu-item{ padding:9px 10px; font-size:13px; }
        /* Batch status mini-widget */
        .batch-widget{ background: rgba(0,0,0,0.18); border-radius:10px; padding:10px 12px; font-size:12px; color:rgba(255,255,255,0.85); display:flex; flex-direction:column; gap:5px; }
        .batch-widget-row{ display:flex; align-items:center; justify-content:space-between; gap:6px; }
        .batch-widget-label{ color:rgba(255,255,255,0.5); font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:0.4px; }
        .batch-widget-val{ font-weight:700; color:#fff; font-size:12px; }
        .batch-run-dot{ width:7px; height:7px; border-radius:50%; display:inline-block; flex-shrink:0; }
        .batch-run-dot.running{ background:#4ade80; box-shadow:0 0 0 0 rgba(74,222,128,0.7); animation:bpulse 1.8s infinite; }
        .batch-run-dot.stopped{ background:#f87171; }
        @keyframes bpulse{ 0%{box-shadow:0 0 0 0 rgba(74,222,128,0.7);} 70%{box-shadow:0 0 0 6px rgba(74,222,128,0);} 100%{box-shadow:0 0 0 0 rgba(74,222,128,0);} }

        .main-content{ flex:1; margin-left:240px; }
        .topbar{ padding:28px 40px; display:flex; justify-content:space-between; align-items:center; gap:24px; }
        .page-heading{ display:flex; flex-direction:column; gap:4px; max-width:55%; }
        .page-heading h2{ font-size:22px; color:#302b27; margin:0; font-weight:800; }
        .page-heading p{ color:#8b8179; margin:0; }
        .user-section{ display:flex; gap:16px; align-items:center; color:var(--muted); }
        .logout-btn{ background: var(--accent); color:#fff; border:none; padding:8px 14px; border-radius:20px; cursor:pointer; font-weight:700; }

        .content{ padding:30px 40px 80px; }
        .page-title{ font-size:22px; color:#302b27; margin-bottom:6px; }
        .page-subtitle{ color:#8b8179; margin-bottom:20px; }
        .view-btn{ background: var(--success); color:#fff; padding:8px 10px; min-width:80px; display:inline-flex; align-items:center; justify-content:center; border-radius:20px; text-decoration:none; font-weight:700; white-space:nowrap; }

        .stats-grid{ display:grid; grid-template-columns:repeat(4,1fr); gap:18px; margin-bottom:28px; }
        .stat-card{ background:var(--panel); padding:20px; border-radius:14px; display:flex; justify-content:space-between; align-items:center; box-shadow: 0 6px 18px rgba(43,30,24,0.04); }
        .stat-info h3{ color:#8b8179; font-size:12px; text-transform:uppercase; letter-spacing:1px; }
        .stat-number{ font-size:26px; color:#2f2a26; font-weight:800; }
        .stat-breakdown{ margin-top:4px; color:#8b8179; font-size:12px; font-weight:600; }
        .stat-icon{ width:54px; height:54px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:22px; }
        .stat-icon.pending{ background:#fff7e6; color:#b77400; }
        .stat-icon.live{ background:#eaf7ef; color:var(--success); }
        .stat-icon.rejected{ background:#fdecea; color:var(--danger); }
        .stat-icon.expired{ background:#fdecea; color:var(--danger); }

        .table-section{ background: transparent; }
        .table-header{ padding:12px 18px 18px 18px; display:flex; justify-content:space-between; align-items:center; }
        .table-header h3{ font-size:16px; color:#2f2a26; font-weight:800; }
        .table-count{ color:#8b8179; font-size:13px; font-weight:700; }

        .type-toggle{ display:flex; align-items:center; gap:8px; }
        .type-toggle .pill{ background: var(--panel); border-radius:999px; padding:6px; display:flex; gap:6px; align-items:center; }
        .type-toggle button{ background:transparent; border:none; padding:8px 14px; border-radius:999px; cursor:pointer; font-weight:700; color:var(--muted); }
        .type-toggle button.active{ background: var(--accent); color:#fff; }

        table{ width:100%; border-collapse:separate; border-spacing:0 10px; }
        thead th{ background: transparent; color:#9a8f86; text-align:left; padding:10px 18px; font-size:12px; font-weight:700; text-transform:uppercase; }
        tbody tr{ background: var(--panel); border-radius:10px; box-shadow: 0 6px 12px rgba(43,30,24,0.03); }
        tbody tr td:first-child{ border-top-left-radius:10px; border-bottom-left-radius:10px; }
        tbody tr td:last-child{ border-top-right-radius:10px; border-bottom-right-radius:10px; }
        td{ padding:14px 18px; vertical-align:middle; color:#4f463f; }

        .status-badge{ padding:6px 12px; border-radius:999px; font-weight:700; font-size:12px; }
        .status-pending{ background:#fff7e6; color:#b77400; }
        .status-live{ background:#eaf7ef; color:var(--success); }
        .status-rejected{ background:#fdecea; color:var(--danger); }
        .status-expired{ background:#fdecea; color:var(--danger); }
        .status-active{ background:#eaf7ef; color:var(--success); }
        .status-success{ background:#eaf7ef; color:var(--success); }

        .view-btn{ background: var(--success); color:#fff; padding:8px 14px; border-radius:20px; text-decoration:none; font-weight:700; }

        .empty-state{ padding:40px 18px; text-align:center; color:#8b8179; display:none; }

        .credit-settings-grid{ display:grid; grid-template-columns:repeat(3, 1fr); gap:18px; margin-bottom:24px; }
        .analytics-filters{ display:grid; grid-template-columns:minmax(220px,2fr) minmax(220px,1fr) auto; gap:12px; align-items:end; background:var(--panel); padding:18px; border-radius:14px; margin-bottom:18px; box-shadow:0 6px 18px rgba(43,30,24,0.04); }
        .analytics-filters label{ display:block; font-size:11px; font-weight:800; letter-spacing:.5px; text-transform:uppercase; color:#8b8179; margin-bottom:6px; }
        .analytics-filters input,.analytics-filters select{ width:100%; min-height:40px; padding:8px 10px; border:1px solid #ded5cc; border-radius:8px; background:#fff; color:#302b27; }
        .analytics-actions{ display:flex; gap:8px; align-items:center; }
        .analytics-table-wrap{ overflow-x:auto; }
        .analytics-count{ color:#79706b; font-size:13px; font-weight:700; padding:0 18px 8px; }
        @media (max-width: 1100px){ .analytics-filters{ grid-template-columns:repeat(2,minmax(140px,1fr)); } }
        @media (max-width: 650px){ .analytics-filters{ grid-template-columns:1fr; } .analytics-actions{ flex-wrap:wrap; } }
        .logo{ display:flex; align-items:center; margin-bottom:30px; }
        .logo img{ display:block; width:176px; max-width:100%; height:auto; }
        .loading-overlay{ display:none; position:fixed; inset:0; z-index:9999; align-items:center; justify-content:center; background:rgba(38,30,27,.56); backdrop-filter:blur(3px); }
        .loading-overlay.active{ display:flex; }
        .loading-content{ width:min(280px, calc(100vw - 40px)); display:flex; flex-direction:column; align-items:center; gap:18px; padding:28px; border-radius:18px; background:var(--panel); box-shadow:0 18px 50px rgba(0,0,0,.2); }
        .loading-logo{ width:170px; height:auto; animation:logoPulse 1.4s ease-in-out infinite; }
        .loading-shimmer{ width:100%; height:7px; overflow:hidden; border-radius:999px; background:#f0e9e2; }
        .loading-shimmer::after{ content:""; display:block; width:45%; height:100%; border-radius:inherit; background:linear-gradient(90deg, transparent, var(--accent), transparent); animation:shimmer 1.2s ease-in-out infinite; }
        .loading-text{ color:#4f463f; font-size:14px; font-weight:700; }
        @keyframes shimmer{ to{ transform:translateX(230%); } }
        @keyframes logoPulse{ 50%{ opacity:.65; } }
        @media (prefers-reduced-motion: reduce){ .loading-logo,.loading-shimmer::after{ animation:none; } }
        @media (max-width: 900px){ .stats-grid, .credit-settings-grid{ grid-template-columns:1fr; } .main-content{ margin-left:0; } .sidebar{ display:none; } }
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo">
                <img src="{{ asset('images/primarylogo.png') }}" alt="PosterGali">
            </div>
            @php($settingsMenuActive = in_array(($active ?? ''), ['pricing', 'referrals', 'influencers', 'reports', 'analytics', 'credit-settings', 'poster-limit-settings'], true))
            <div class="menu-items">
                <a href="{{ route('admin.allAds') }}" class="menu-item {{ ($active ?? 'all') === 'all' ? 'active' : '' }}">
                    <span class="menu-icon">📋</span>
                    All Ads
                </a>
                <a href="{{ route('admin.pendingAds') }}" class="menu-item {{ ($active ?? null) === 'pending' ? 'active' : '' }}">
                    <span class="menu-icon">⏳</span>
                    Pending Ads
                </a>
                <a href="{{ route('admin.liveAds') }}" class="menu-item {{ ($active ?? null) === 'live' ? 'active' : '' }}">
                    <span class="menu-icon">✓</span>
                    Live Ads
                </a>
                <a href="{{ route('admin.rejectedAds') }}" class="menu-item {{ ($active ?? null) === 'rejected' ? 'active' : '' }}">
                    <span class="menu-icon">✕</span>
                    Rejected Ads
                </a>
                <a href="{{ route('admin.expiredAds') }}" class="menu-item {{ ($active ?? null) === 'expired' ? 'active' : '' }}">
                    <span class="menu-icon">✕</span>
                    Expired Ads
                </a>
                <details class="settings-menu" {{ $settingsMenuActive ? 'open' : '' }}>
                    <summary class="menu-item settings-menu-toggle {{ $settingsMenuActive ? 'active' : '' }}">
                        <span class="menu-icon">⚙️</span>
                        Settings
                        <span class="settings-chevron" aria-hidden="true">⌄</span>
                    </summary>
                    <div class="settings-submenu">
                        <a href="{{ route('admin.pricingInfo') }}" class="menu-item {{ ($active ?? null) === 'pricing' ? 'active' : '' }}">
                            <span class="menu-icon">💰</span>
                            Pricing Info
                        </a>
                        <a href="{{ route('admin.referrals') }}" class="menu-item {{ ($active ?? null) === 'referrals' ? 'active' : '' }}">
                            <span class="menu-icon">🤝</span>
                            Referrals
                        </a>
                        <a href="{{ route('admin.influencers') }}" class="menu-item {{ ($active ?? null) === 'influencers' ? 'active' : '' }}">
                            <span class="menu-icon">🌟</span>
                            Influencers
                        </a>
                        <a href="{{ route('admin.ugcReports') }}" class="menu-item {{ ($active ?? null) === 'reports' ? 'active' : '' }}">
                            <span class="menu-icon">🚩</span>
                            UGC Reports
                        </a>
                        <a href="{{ route('analytics') }}" class="menu-item {{ ($active ?? null) === 'analytics' ? 'active' : '' }}">
                            <span class="menu-icon">📈</span>
                            Analytics
                        </a>
                        <a href="{{ route('admin.creditSettings') }}" class="menu-item {{ ($active ?? null) === 'credit-settings' ? 'active' : '' }}">
                            <span class="menu-icon">💳</span>
                            Credit Settings
                        </a>
                        <a href="{{ route('admin.posterLimitSettings') }}" class="menu-item {{ ($active ?? null) === 'poster-limit-settings' ? 'active' : '' }}">
                            <span class="menu-icon">📊</span>
                            Poster Limit
                        </a>
                    </div>
                </details>
            </div>
            <div class="sidebar-footer">
                {{-- Batch Status Mini Widget --}}
                <div class="batch-widget" id="batch-widget">
                    <div class="batch-widget-row">
                        <span class="batch-widget-label">🔔 Batch</span>
                        <span class="batch-widget-val" id="bw-name" style="font-family:monospace;font-size:11px;">postergali-alpha</span>
                    </div>
                    <div class="batch-widget-row">
                        <span class="batch-widget-label">Engine</span>
                        <span style="display:inline-flex;align-items:center;gap:5px;">
                            <span class="batch-run-dot running" id="bw-dot"></span>
                            <span class="batch-widget-val" id="bw-running">Running</span>
                        </span>
                    </div>
                    <div class="batch-widget-row">
                        <span class="batch-widget-label">Schedule</span>
                        <span class="batch-widget-val" id="bw-schedule" style="font-size:11px;">6:00 AM IST</span>
                    </div>
                    <div class="batch-widget-row">
                        <span class="batch-widget-label">Notifs Sent</span>
                        <span class="batch-widget-val" id="bw-sent">—</span>
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.logout') }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="logout-btn">Logout</button>
                </form>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="topbar">
                <div class="page-heading">
                    @if(($active ?? 'all') === 'reports')
                        <h2>UGC Reports</h2>
                        <p>Review reported posters and their submitted reasons</p>
                    @elseif(($active ?? 'all') === 'referrals')
                        <h2>Referrals</h2>
                        <p>Referral records from the referral table</p>
                    @elseif(($active ?? 'all') === 'influencers')
                        <h2>Influencers</h2>
                        <p>Manage influencer promo codes and registration credits</p>
                    @elseif(($active ?? 'all') === 'analytics')
                        <h2>Influencer Onboarding Analytics</h2>
                        <p>Customer signups attributed to influencer credit coupons</p>
                    @elseif(($active ?? 'all') === 'pricing')
                        <h2>Pricing Info</h2>
                        <p>Manage subscription plans</p>
                    @elseif(($active ?? 'all') === 'credit-settings')
                        <h2>Credit Settings</h2>
                        <p>Configure automated credit balance allocations</p>
                    @elseif(($active ?? 'all') === 'poster-limit-settings')
                        <h2>Poster Limit</h2>
                        <p>Configure how many posters each phone number can create per day</p>
                    @else
                        <h2>Dashboard</h2>
                        <p>Overview of all ad listings</p>
                    @endif
                </div>
                @if(!in_array(($active ?? 'all'), ['referrals', 'influencers', 'analytics', 'pricing', 'reports', 'credit-settings', 'poster-limit-settings'], true))
                    <div class="type-toggle">
                        <div class="pill">
                            <button id="toggle-jobs" class="active">Jobs</button>
                            <button id="toggle-offers">Offers</button>
                        </div>
                    </div>
                @endif
            </div>

            <div class="content">
                @if (session('success'))
                    <div style="background:#eaf7ef; color:#2f8f6b; padding:14px 18px; border-radius:10px; margin-bottom:20px; font-weight:700; border: 1px solid #c2ebd4; display:flex; align-items:center; gap:8px;">
                        <span>✓</span>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div style="background:#fff1f1; border:1px solid #f7c2c2; color:#b91c1c; padding:14px 18px; border-radius:10px; margin-bottom:20px;">
                        <ul style="margin:0; padding-left:18px;">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if(($active ?? 'all') === 'analytics')
                    <div class="table-section">
                        <form method="GET" action="{{ route('analytics') }}" class="analytics-filters">
                            <div>
                                <label for="analytics-search">Search</label>
                                <input id="analytics-search" type="search" name="q" value="{{ request('q') }}" placeholder="Customer ID, mobile, coupon or influencer">
                            </div>
                            <div>
                                <label for="analytics-coupon">Coupon</label>
                                <select id="analytics-coupon" name="coupon_code">
                                    <option value="">All coupons</option>
                                    @foreach($influencerCoupons as $coupon)
                                        <option value="{{ $coupon->influencer_bonus_coupon_id }}" @selected(request('coupon_code') === $coupon->influencer_bonus_coupon_id)>
                                            {{ $coupon->influencer_name }} — {{ $coupon->influencer_bonus_coupon_id }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="analytics-actions">
                                <button type="submit" class="view-btn" style="border:0; cursor:pointer;">Filter</button>
                                <a href="{{ route('analytics') }}" class="view-btn" style="background:#8b8179;">Reset</a>
                            </div>
                        </form>

                        <div class="table-header">
                            <h3>Influencer Coupon Signups</h3>
                            <a href="{{ route('analytics.export', request()->query()) }}" class="view-btn">Export Excel CSV</a>
                        </div>
                        <div class="analytics-count">{{ number_format($customers->total()) }} matching onboarded users</div>

                        @if($customers->isNotEmpty())
                            <div class="analytics-table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Customer ID</th>
                                            <th>Mobile</th>
                                            <th>Coupon Code</th>
                                            <th>Influencer</th>
                                            <th>Coupon Status</th>
                                            <th>Onboarded At</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($customers as $customer)
                                            <tr>
                                                <td>{{ $customer->customer_id }}</td>
                                                <td>{{ $customer->mobile }}</td>
                                                <td>{{ $customer->coupon_code }}</td>
                                                <td>{{ $customer->influencer_name ?: '—' }}</td>
                                                <td>
                                                    @if($customer->coupon_status)
                                                        <span class="status-badge {{ strtolower($customer->coupon_status) === 'active' ? 'status-active' : 'status-expired' }}">{{ ucfirst($customer->coupon_status) }}</span>
                                                    @else
                                                        <span class="status-badge status-expired">Coupon record missing</span>
                                                    @endif
                                                </td>
                                                <td>{{ \Carbon\Carbon::parse($customer->onboarded_at)->format('M d, Y H:i') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div style="padding:12px 18px;">{{ $customers->links() }}</div>
                        @else
                            <div class="empty-state" style="display:block;">
                                <p>No influencer coupon signups match these filters.</p>
                            </div>
                        @endif
                    </div>

                @elseif(($active ?? 'all') === 'reports')
                    <div class="table-section">
                        <div class="table-header">
                            <h3>Reported Posters</h3>
                        </div>

                        @if($reports->count() > 0)
                            <table>
                                <thead>
                                    <tr>
                                        <th>REPORTED AT</th>
                                        <th>POSTER</th>
                                        <th>REASON</th>
                                        <th>DETAILS</th>
                                        <th>AUTHOR ID</th>
                                        <th>ACTION</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($reports as $report)
                                        <tr>
                                            <td>{{ $report->created_at->format('M d, Y H:i') }}</td>
                                            <td>
                                                {{ strtoupper($report->content_type) }} #{{ $report->content_id }}
                                                @if($report->poster)
                                                    <br><small>{{ $report->poster->business_name }}</small>
                                                @else
                                                    <br><small>Poster no longer exists</small>
                                                @endif
                                            </td>
                                            <td>{{ $report->reason }}</td>
                                            <td>{{ $report->details ?: '—' }}</td>
                                            <td>{{ $report->author_id ?: '—' }}</td>
                                            <td>
                                                @if($report->poster)
                                                    <a href="{{ route('admin.ad.show', ['type' => $report->content_type, 'id' => $report->content_id]) }}" class="view-btn">Review Poster</a>
                                                @else
                                                    —
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <div style="padding: 12px 18px;">{{ $reports->links() }}</div>
                        @else
                            <div class="empty-state" style="display:block;">
                                <p>No reported posters found</p>
                            </div>
                        @endif
                    </div>

                @elseif(($active ?? 'all') === 'referrals')
                    <div class="table-section">
                        <div class="table-header">
                            <h3>All Referrals</h3>
                        </div>

                        @if(isset($referrals) && count($referrals) > 0)
                            <table>
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>REFERRAL NAME</th>
                                        <th>REFERRAL MOBILE</th>
                                        <th>REFERRER NAME</th>
                                        <th>REFERRER MOBILE</th>
                                        <th>STATUS</th>
                                        <th>CREATED AT</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($referrals as $referral)
                                        <tr>
                                            <td>#{{ $referral->id }}</td>
                                            <td>{{ $referral->referral_name }}</td>
                                            <td>{{ $referral->referral_mobile }}</td>
                                            <td>{{ $referral->referrer_name }}</td>
                                            <td>{{ $referral->referrer_mobile }}</td>
                                            <td>
                                                <span class="status-badge status-{{ strtolower(str_replace(' ', '-', $referral->status ?? 'unknown')) }}">
                                                    {{ ucfirst($referral->status ?? 'Unknown') }}
                                                </span>
                                            </td>
                                            <td>{{ $referral->created_at ? $referral->created_at->format('M d, Y') : 'N/A' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <div class="empty-state">
                                <p>No referrals found</p>
                            </div>
                        @endif
                    </div>

                @elseif(($active ?? 'all') === 'influencers')
                    <div class="table-section">
                        <div class="table-header">
                            <h3>Influencer Promo Codes</h3>
                            <a href="{{ route('admin.influencers.create') }}" class="view-btn" style="text-decoration:none;">➕ Add Influencer</a>
                        </div>

                        @if(isset($influencers) && $influencers->isNotEmpty())
                            <table>
                                <thead>
                                    <tr>
                                        <th>INFLUENCER</th>
                                        <th>PROMO CODE</th>
                                        <th>POSTER CREDITS</th>
                                        <th>STATUS</th>
                                        <th>ACTION</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($influencers as $influencer)
                                        <tr>
                                            <td>{{ $influencer->influencer_name }}</td>
                                            <td>{{ $influencer->influencer_bonus_coupon_id }}</td>
                                            <td>{{ $influencer->bonus_coupon_poster_credit }}</td>
                                            <td>
                                                <span class="status-badge {{ strtolower($influencer->bonus_coupon_status) === 'active' ? 'status-active' : 'status-expired' }}">
                                                    {{ ucfirst($influencer->bonus_coupon_status) }}
                                                </span>
                                            </td>
                                            <td style="display:flex; gap:8px; align-items:center;">
                                                <a href="{{ route('admin.influencers.edit', $influencer) }}" class="view-btn" style="text-decoration:none;">✏️ Edit</a>
                                                <form method="POST" action="{{ route('admin.influencers.delete', $influencer) }}" onsubmit="return confirm('Delete this influencer promo code?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="view-btn" style="border:0; background:var(--danger); cursor:pointer;">Delete</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <div class="empty-state" style="display:block;">
                                <p>No influencers found</p>
                            </div>
                        @endif
                    </div>

                @elseif(($active ?? 'all') === 'credit-settings')
                    <div class="table-section" style="max-width: 780px;">
                        <div class="table-header" style="padding: 0 0 16px 0;">
                            <div>
                                <h3 style="font-size: 20px;">Credit Settings</h3>
                                <p style="color: #8b8179; font-size: 13px;">Configure the customer-check fallback and referral reward amounts</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('admin.creditSettings.update') }}">
                            @csrf
                            <div style="display: flex; flex-direction: column; gap: 14px; margin-bottom: 20px;">
                                <div style="background: var(--panel); border-radius: 12px; padding: 16px 20px; box-shadow: 0 4px 12px rgba(43,30,24,0.04); display: flex; align-items: center; justify-content: space-between; gap: 20px; border-left: 4px solid var(--accent);">
                                    <div style="flex: 1;">
                                        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                                            <span style="font-size: 16px;">🎁</span>
                                            <label for="signup_credit" style="font-size: 15px; font-weight: 800; color: #2f2a26; cursor: pointer;">
                                                Default Customer Check Credits
                                            </label>
                                        </div>
                                        <p style="font-size: 12px; color: #79706b; margin: 0; line-height: 1.4;">
                                            Initial wallet credits granted by the customer-check API when no active influencer coupon is applied. (Default: 1,000)
                                        </p>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 8px; flex-shrink: 0;">
                                        <input
                                            type="number"
                                            name="signup_credit"
                                            id="signup_credit"
                                            min="0"
                                            step="0.01"
                                            value="{{ old('signup_credit', $creditSettings->signup_credit ?? 1000) }}"
                                            required
                                            style="width: 120px; padding: 8px 12px; border-radius: 8px; border: 1px solid #d7cfc7; font-size: 15px; font-weight: 700; color: #2f2a26; background: #fff; text-align: right;"
                                        >
                                        <span style="font-size: 12px; font-weight: 700; color: #8b8179;">credits</span>
                                    </div>
                                </div>

                                <div style="background: var(--panel); border-radius: 12px; padding: 16px 20px; box-shadow: 0 4px 12px rgba(43,30,24,0.04); display: flex; align-items: center; justify-content: space-between; gap: 20px; border-left: 4px solid var(--sidebar);">
                                    <div style="flex: 1;">
                                        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                                            <span style="font-size: 16px;">🤝</span>
                                            <label for="referral_credit" style="font-size: 15px; font-weight: 800; color: #2f2a26; cursor: pointer;">
                                                Referral Reward Credits
                                            </label>
                                            <span style="font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; color: var(--sidebar); background: #fbeee8; padding: 2px 7px; border-radius: 5px;">On Ad Approval</span>
                                        </div>
                                        <p style="font-size: 12px; color: #79706b; margin: 0; line-height: 1.4;">
                                            Reward added to the referrer's wallet whenever their referred friend's ad is approved by Admin. (Default: 100)
                                        </p>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 8px; flex-shrink: 0;">
                                        <input
                                            type="number"
                                            name="referral_credit"
                                            id="referral_credit"
                                            min="0"
                                            step="0.01"
                                            value="{{ old('referral_credit', $creditSettings->referral_credit ?? 100) }}"
                                            required
                                            style="width: 120px; padding: 8px 12px; border-radius: 8px; border: 1px solid #d7cfc7; font-size: 15px; font-weight: 700; color: #2f2a26; background: #fff; text-align: right;"
                                        >
                                        <span style="font-size: 12px; font-weight: 700; color: #8b8179;">credits</span>
                                    </div>
                                </div>

                            </div>

                            <div style="display: flex; justify-content: flex-end; margin-bottom: 20px;">
                                <button type="submit" class="view-btn" style="padding: 10px 28px; font-size: 14px; cursor: pointer; border: none; background: var(--sidebar); border-radius: 8px; color: #fff; font-weight: 800;">
                                    💾 Save Credit Settings
                                </button>
                            </div>
                        </form>
                    </div>

                @elseif(($active ?? 'all') === 'poster-limit-settings')
                    <div class="table-section" style="max-width: 780px;">
                        <div class="table-header" style="padding: 0 0 16px 0;">
                            <div>
                                <h3 style="font-size: 20px;">Daily Poster Limit</h3>
                                <p style="color: #8b8179; font-size: 13px;">Set the maximum number of posters a phone number can create each day. Set to 0 for unlimited posting.</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('admin.posterLimitSettings.update') }}">
                            @csrf
                            <div style="background: var(--panel); border-radius: 12px; padding: 16px 20px; box-shadow: 0 4px 12px rgba(43,30,24,0.04); display: flex; align-items: center; justify-content: space-between; gap: 20px; border-left: 4px solid var(--accent);">
                                <div style="flex: 1;">
                                    <label for="daily_limit_per_phone" style="font-size: 15px; font-weight: 800; color: #2f2a26; cursor: pointer;">
                                        Posters per phone number per day
                                    </label>
                                    <p style="font-size: 12px; color: #79706b; margin: 4px 0 0; line-height: 1.4;">
                                        Applies according to the current limit mode: combined or per poster type.
                                    </p>
                                </div>
                                <div style="display: flex; align-items: center; gap: 8px; flex-shrink: 0;">
                                    <input
                                        type="number"
                                        name="daily_limit_per_phone"
                                        id="daily_limit_per_phone"
                                        min="0"
                                        max="2147483647"
                                        step="1"
                                        value="{{ old('daily_limit_per_phone', $dailyPosterLimit) }}"
                                        required
                                        style="width: 140px; padding: 8px 12px; border-radius: 8px; border: 1px solid #d7cfc7; font-size: 15px; font-weight: 700; color: #2f2a26; background: #fff; text-align: right;"
                                    >
                                </div>
                            </div>

                            <div style="display: flex; justify-content: flex-end; margin: 20px 0;">
                                <button type="submit" class="view-btn" style="padding: 10px 28px; font-size: 14px; cursor: pointer; border: none; background: var(--sidebar); border-radius: 8px; color: #fff; font-weight: 800;">
                                    💾 Save Poster Limit
                                </button>
                            </div>
                        </form>
                    </div>

                @elseif(($active ?? 'all') !== 'pricing')
                    <!-- Stats Grid -->
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-info">
                                <h3>Pending Verification</h3>
                                <div class="stat-number">{{ $stats['pending'] ?? 0 }}</div>
                                @if(($stats['pending_jobs'] ?? 0) > 0 || ($stats['pending_offers'] ?? 0) > 0)
                                    <div class="stat-breakdown">
                                        @if(($stats['pending_jobs'] ?? 0) > 0)
                                            <span>{{ $stats['pending_jobs'] }} {{ $stats['pending_jobs'] === 1 ? 'job' : 'jobs' }}</span>
                                        @endif
                                        @if(($stats['pending_jobs'] ?? 0) > 0 && ($stats['pending_offers'] ?? 0) > 0)
                                            <span> · </span>
                                        @endif
                                        @if(($stats['pending_offers'] ?? 0) > 0)
                                            <span>{{ $stats['pending_offers'] }} {{ $stats['pending_offers'] === 1 ? 'offer' : 'offers' }}</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                            <div class="stat-icon pending">⏳</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-info">
                                <h3>Live Ads</h3>
                                <div class="stat-number">{{ $stats['live'] ?? 0 }}</div>
                                @if(($stats['live_jobs'] ?? 0) > 0 || ($stats['live_offers'] ?? 0) > 0)
                                    <div class="stat-breakdown">
                                        @if(($stats['live_jobs'] ?? 0) > 0)
                                            <span>{{ $stats['live_jobs'] }} {{ $stats['live_jobs'] === 1 ? 'job' : 'jobs' }}</span>
                                        @endif
                                        @if(($stats['live_jobs'] ?? 0) > 0 && ($stats['live_offers'] ?? 0) > 0)
                                            <span> · </span>
                                        @endif
                                        @if(($stats['live_offers'] ?? 0) > 0)
                                            <span>{{ $stats['live_offers'] }} {{ $stats['live_offers'] === 1 ? 'offer' : 'offers' }}</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                            <div class="stat-icon live">✓</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-info">
                                <h3>Rejected Ads</h3>
                                <div class="stat-number">{{ $stats['rejected'] ?? 0 }}</div>
                                @if(($stats['rejected_jobs'] ?? 0) > 0 || ($stats['rejected_offers'] ?? 0) > 0)
                                    <div class="stat-breakdown">
                                        @if(($stats['rejected_jobs'] ?? 0) > 0)
                                            <span>{{ $stats['rejected_jobs'] }} {{ $stats['rejected_jobs'] === 1 ? 'job' : 'jobs' }}</span>
                                        @endif
                                        @if(($stats['rejected_jobs'] ?? 0) > 0 && ($stats['rejected_offers'] ?? 0) > 0)
                                            <span> · </span>
                                        @endif
                                        @if(($stats['rejected_offers'] ?? 0) > 0)
                                            <span>{{ $stats['rejected_offers'] }} {{ $stats['rejected_offers'] === 1 ? 'offer' : 'offers' }}</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                            <div class="stat-icon rejected">✕</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-info">
                                <h3>Expired Ads</h3>
                                <div class="stat-number">{{ $stats['expired'] ?? 0 }}</div>
                                @if(($stats['expired_jobs'] ?? 0) > 0 || ($stats['expired_offers'] ?? 0) > 0)
                                    <div class="stat-breakdown">
                                        @if(($stats['expired_jobs'] ?? 0) > 0)
                                            <span>{{ $stats['expired_jobs'] }} {{ $stats['expired_jobs'] === 1 ? 'job' : 'jobs' }}</span>
                                        @endif
                                        @if(($stats['expired_jobs'] ?? 0) > 0 && ($stats['expired_offers'] ?? 0) > 0)
                                            <span> · </span>
                                        @endif
                                        @if(($stats['expired_offers'] ?? 0) > 0)
                                            <span>{{ $stats['expired_offers'] }} {{ $stats['expired_offers'] === 1 ? 'offer' : 'offers' }}</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                            <div class="stat-icon expired">⌛</div>
                        </div>
                    </div>

                    <!-- Ads Table -->
                    <div class="table-section">
                        <div class="table-header">
                            <h3>
                                @if(($active ?? 'all') === 'pending')
                                    Pending Ads
                                @elseif(($active ?? null) === 'live')
                                    Live Ads
                                @elseif(($active ?? null) === 'rejected')
                                    Rejected Ads
                                @elseif(($active ?? null) === 'expired')
                                    Expired Ads
                                @else
                                    All Ads
                                @endif
                            </h3>
                            <span class="table-count">
                                Showing {{ count($allAds ?? []) }} ad{{ count($allAds ?? []) === 1 ? '' : 's' }}
                            </span>
                        </div>

                        @if(isset($allAds) && count($allAds) > 0)
                            <table>
                                <thead>
                                    <tr>
                                        <th>AD ID</th>
                                        <th>BUSINESS NAME</th>
                                        <th>PHONE NUMBER</th>
                                        <th>CITY</th>
                                        <th>AD STATUS</th>
                                        <th>DATE POSTED</th>
                                        <th>ACTION</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($allAds as $ad)
                                        <tr data-type="{{ strtolower($ad['type'] ?? 'ad') }}">
                                            <td>{{ $ad['id'] }}</td>
                                            <td>{{ $ad['business_name'] }}</td>
                                            <td>{{ $ad['phone'] }}</td>
                                            <td>{{ $ad['city'] }}</td>
                                            <td>
                                                <span class="status-badge status-{{ strtolower(str_replace(' ', '-', $ad['status'])) }}">
                                                    {{ $ad['status'] }}
                                                </span>
                                            </td>
                                            <td>{{ $ad['date'] }}</td>
                                            <td>
                                                <a href="{{ route('admin.ad.show', ['type' => strtolower($ad['type']), 'id' => $ad['model_id']]) }}" class="view-btn">👁️ View</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <div class="empty-state" style="display:block;">
                                <p>No ads found</p>
                            </div>
                        @endif
                        <div id="filter-empty" class="empty-state">No items match the selected filter</div>
                    </div>

                @else
                    <!-- Pricing Info Section -->
                    <div class="table-section">
                        <div class="table-header">
                            <h3>All Plans</h3>
                            <div style="display:flex; gap:10px; align-items:center;">
                                <a href="{{ route('admin.plans.create') }}" class="view-btn" style="text-decoration:none;">➕ Add Plan</a>
                                <span class="filter-icon">⚙️</span>
                            </div>
                        </div>

                        @if(isset($plans) && count($plans) > 0)
                            <table class="pricing-table">
                                <thead>
                                    <tr>
                                        <th>PLAN ID</th>
                                        <th>PLAN TITLE</th>
                                        <th>DURATION</th>
                                        <th>PRICE</th>
                                        <th>ACTION</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($plans as $plan)
                                        <tr>
                                            <td>PLAN{{ str_pad($plan->id, 3, '0', STR_PAD_LEFT) }}</td>
                                            <td>{{ $plan->plan_title }}</td>
                                            <td>{{ $plan->duration }}</td>
                                            <td>₹{{ $plan->price }}</td>
                                            <td>
                                                <a href="{{ route('admin.plans.edit', $plan->id) }}" class="view-btn" style="text-decoration:none;">✏️ Edit</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <div class="empty-state">
                                <p>No plans found</p>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
    <div class="loading-overlay" id="adminLoadingOverlay" aria-hidden="true">
        <div class="loading-content">
            <img class="loading-logo" src="{{ asset('images/primarylogo.png') }}" alt="">
            <div class="loading-shimmer"></div>
            <div class="loading-text">Loading...</div>
        </div>
    </div>
<script>
document.addEventListener('DOMContentLoaded', function(){
    const btnJobs = document.getElementById('toggle-jobs');
    const btnOffers = document.getElementById('toggle-offers');
    const rows = Array.from(document.querySelectorAll('tbody tr'));
    const empty = document.getElementById('filter-empty');

    function setActive(btn){
        if(!btnJobs || !btnOffers) return;
        btnJobs.classList.remove('active');
        btnOffers.classList.remove('active');
        if(btn) btn.classList.add('active');
    }

    function filter(type){
        let visible = 0;
        rows.forEach(r => {
            const t = (r.getAttribute('data-type') || '').toLowerCase();
            if(type === 'jobs'){
                if(t === 'job') { r.style.display = 'table-row'; visible++; } else { r.style.display = 'none'; }
            } else if(type === 'offers'){
                if(t === 'offer') { r.style.display = 'table-row'; visible++; } else { r.style.display = 'none'; }
            } else {
                r.style.display = 'table-row'; visible++;
            }
        });
        if(!empty) return;
        empty.style.display = visible > 0 ? 'none' : 'block';
    }

    // only enable filtering when the toggle exists
    if(btnJobs && btnOffers){
        setActive(btnJobs);
        filter('jobs');

        btnJobs.addEventListener('click', function(){ setActive(btnJobs); filter('jobs'); });
        btnOffers.addEventListener('click', function(){ setActive(btnOffers); filter('offers'); });
    }
});
</script>
<script>
(() => {
    const overlay = document.getElementById('adminLoadingOverlay');
    if (!overlay) return;

    const setOverlayActive = (active) => {
        overlay.classList.toggle('active', active);
        overlay.setAttribute('aria-hidden', String(!active));
    };

    window.addEventListener('pageshow', () => setOverlayActive(false));

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || link.target === '_blank') return;
        const url = new URL(link.href, window.location.href);
        if (url.origin === window.location.origin && url.href !== window.location.href) {
            setOverlayActive(true);
        }
    });

    document.addEventListener('submit', (event) => {
        if (!event.defaultPrevented) setOverlayActive(true);
    });
})();
</script>
<script>
// Batch status sidebar widget
(function() {
    function loadBatchStatus() {
        fetch('{{ route("admin.batch.status") }}', { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json())
            .then(d => {
                const name   = document.getElementById('bw-name');
                const dot    = document.getElementById('bw-dot');
                const run    = document.getElementById('bw-running');
                const sched  = document.getElementById('bw-schedule');
                const sent   = document.getElementById('bw-sent');

                if (name)  name.textContent  = d.batch_name  || 'postergali-alpha';
                if (sched) sched.textContent = d.schedule_human || '6:00 AM IST';
                if (sent)  sent.textContent  = d.total_sent  != null ? d.total_sent : '—';

                const running = d.enabled !== false;
                if (dot) { dot.className = 'batch-run-dot ' + (running ? 'running' : 'stopped'); }
                if (run) { run.textContent = running ? 'Running' : 'Stopped'; }
            })
            .catch(() => {}); // silently fail – widget shows defaults
    }
    loadBatchStatus();
})();
</script>
</body>
</html>
