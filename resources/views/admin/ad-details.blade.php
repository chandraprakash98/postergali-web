<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ad Details - Postergali</title>
    <style>
        * { box-sizing: border-box; margin:0; padding:0 }

        :root{
            --bg: #f4efe6;
            --sidebar: #9b342b;
            --accent: #e58b6a;
            --panel: #fffdf8;
            --muted: #79706b;
            --success: #2f8f6b;
            --danger: #d9534f;
        }

        body{ font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Noto Sans', sans-serif; background:var(--bg); color:var(--muted); }

        .container{ display:flex; min-height:100vh; }

        .sidebar{ width:240px; background:var(--sidebar); color:#fff; padding:28px 22px; position:fixed; height:100vh; overflow-y:auto; }
        .logo{ margin-bottom:30px; }
        .logo img{ display:block; width:176px; max-width:100%; height:auto; }
        .menu-items{ display:flex; flex-direction:column; gap:14px; }
        .menu-item{ color: rgba(255,255,255,0.95); text-decoration:none; padding:12px 14px; border-radius:10px; display:flex; gap:12px; align-items:center; font-weight:600; }
        .menu-item:hover{ background: rgba(255,255,255,0.06); }
        .menu-item.active{ background: rgba(255,255,255,0.12); }
        .settings-menu > summary{ list-style:none; cursor:pointer; }
        .settings-menu > summary::-webkit-details-marker{ display:none; }
        .settings-chevron{ margin-left:auto; transition:transform .2s ease; }
        .settings-menu[open] .settings-chevron{ transform:rotate(180deg); }
        .settings-submenu{ display:flex; flex-direction:column; gap:4px; margin:4px 0 0 18px; padding-left:10px; border-left:1px solid rgba(255,255,255,0.2); }
        .settings-submenu .menu-item{ padding:9px 10px; font-size:13px; }

        .main-panel{ flex:1; margin-left:240px; }
        .page-header{ padding:24px 40px; display:flex; justify-content:space-between; align-items:center; gap:16px; }
        .page-title{ font-size:28px; font-weight:800; color:#2f2a26 }
        .page-subtitle{ color:#8b8179; }
        .back-link{ color:#4f463f; text-decoration:none; font-weight:700 }

        .status-pill{ padding:10px 18px; border-radius:999px; font-size:13px; font-weight:700; background:#fff7e6; color:#b77400 }

        .content{ padding:0 40px 40px }
        .grid{ display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:20px; margin-bottom:24px }

        .card{ background:var(--panel); border-radius:20px; padding:24px; box-shadow: 0 12px 30px rgba(43,30,24,0.05); }
        .card-header{ display:flex; align-items:center; gap:12px; margin-bottom:18px }
        .card-icon{ width:40px; height:40px; border-radius:12px; display:grid; place-items:center; background:#f3f1ee; color:var(--muted); font-size:18px }
        .card-title{ font-size:14px; font-weight:800; color:#2f2a26 }
        .card-body{ color:#4f463f; font-size:13px; line-height:1.8 }
        .card-body strong{ display:block; color:#2f2a26; margin-bottom:4px }

        .media-list{ display:grid; grid-template-columns:repeat(auto-fill,minmax(180px,1fr)); gap:14px }
        .media-item{ overflow:hidden; background:#f9f7f3; border-radius:12px; border:1px solid rgba(47,34,30,0.04); color:#2f2a26 }
        .media-preview{ position:relative; aspect-ratio:4 / 3; background:#ebe7e0 }
        .media-preview img,.media-preview video{ width:100%; height:100%; display:block; object-fit:cover }
        .media-preview video{ background:#211d1a }
        .media-caption{ display:flex; align-items:center; justify-content:space-between; gap:8px; padding:10px 12px }
        .media-name{ overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:12px; font-weight:700 }
        .media-action{ flex:0 0 auto; width:32px; height:32px; border:0; border-radius:8px; display:grid; place-items:center; background:#fdecea; color:var(--danger); cursor:pointer; font-size:18px }
        .media-viewer{ display:none; position:fixed; inset:0; z-index:10000; align-items:center; justify-content:center; padding:24px; background:rgba(19,15,13,0.88) }
        .media-viewer.active{ display:flex }
        .media-viewer-content{ position:relative; max-width:min(1200px,95vw); max-height:90vh; display:flex; align-items:center; justify-content:center }
        .media-viewer-content img,.media-viewer-content video{ display:block; max-width:95vw; max-height:90vh; object-fit:contain }
        .media-viewer-close{ position:fixed; top:20px; right:24px; width:40px; height:40px; border:0; border-radius:50%; background:#fff; color:#2f2a26; font-size:24px; cursor:pointer }

        .status-card{ grid-column:span 2 }
        .form-row{ display:grid; gap:16px; grid-template-columns:180px 1fr; margin-bottom:18px; align-items:center }
        .radio-group{ display:flex; gap:16px; flex-wrap:wrap }
        .radio-field{ display:flex; align-items:center; gap:8px; background:#fffdf8; padding:12px 16px; border-radius:999px; border:1px solid rgba(47,34,30,0.04); cursor:pointer }
        .radio-field input{ accent-color:var(--accent) }

        textarea{ width:100%; min-height:130px; border-radius:16px; border:1px solid rgba(47,34,30,0.04); padding:16px; font-family:inherit; font-size:14px; resize:vertical; color:#2f2a26 }

        .form-footer{ display:flex; justify-content:flex-end; margin-top:12px }
        .button-primary{ background:var(--accent); color:#fff; border:none; padding:12px 24px; border-radius:12px; font-size:14px; font-weight:700 }
        .button-primary:hover{ filter:brightness(0.98) }

        .success-banner{ background:#daf5dd; color:#166534; padding:18px 24px; border-radius:16px; margin-bottom:20px; border:1px solid #a7f3d0 }

        @media (max-width:1024px){ .grid{ grid-template-columns:1fr } .sidebar{ position:relative; height:auto } .main-panel{ margin-left:0 } }
        @media (max-width:640px){ .page-header{ flex-direction:column; align-items:flex-start } .form-row{ grid-template-columns:1fr } }

        .loading-overlay{ display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(38,30,27,0.56); backdrop-filter:blur(3px); z-index:9999; justify-content:center; align-items:center }
        .loading-overlay.active{ display:flex }
        .loading-content{ width:min(280px, calc(100vw - 40px)); display:flex; flex-direction:column; align-items:center; gap:18px; padding:28px; border-radius:18px; background:#fffdf8; box-shadow:0 18px 50px rgba(0,0,0,.2) }
        .loading-logo{ width:170px; height:auto; animation:logoPulse 1.4s ease-in-out infinite }
        .loading-shimmer{ width:100%; height:7px; overflow:hidden; border-radius:999px; background:#f0e9e2 }
        .loading-shimmer::after{ content:""; display:block; width:45%; height:100%; border-radius:inherit; background:linear-gradient(90deg, transparent, var(--accent), transparent); animation:shimmer 1.2s ease-in-out infinite }
        .loading-text{ color:#4f463f; font-size:14px; font-weight:700; text-align:center }
        .admin-toast{ position:fixed; left:50%; bottom:28px; z-index:10001; transform:translate(-50%, 12px); padding:10px 16px; border-radius:9px; background:#302b27; color:#fff; font-size:13px; font-weight:600; box-shadow:0 8px 24px rgba(0,0,0,.2); opacity:0; pointer-events:none; transition:opacity .18s ease, transform .18s ease }
        .admin-toast.visible{ opacity:1; transform:translate(-50%, 0) }
        @keyframes shimmer{ to{ transform:translateX(230%) } }
        @keyframes logoPulse{ 50%{ opacity:.65 } }
        @media (prefers-reduced-motion: reduce){ .loading-logo,.loading-shimmer::after{ animation:none } }
    </style>
</head>
<body>
    <div class="container">
        <div class="sidebar">
            <div class="logo">
                <img src="{{ asset('images/primarylogo.png') }}" alt="PosterGali">
            </div>
            <div class="menu-items">
                <a href="{{ route('admin.allAds') }}" class="menu-item {{ ($active ?? '') === 'all' ? 'active' : '' }}">
                    <span class="menu-icon">📋</span>
                    All Ads
                </a>
                <a href="{{ route('admin.pendingAds') }}" class="menu-item {{ ($active ?? '') === 'pending' ? 'active' : '' }}">
                    <span class="menu-icon">⏳</span>
                    Pending Ads
                </a>
                <a href="{{ route('admin.liveAds') }}" class="menu-item {{ ($active ?? '') === 'live' ? 'active' : '' }}">
                    <span class="menu-icon">✓</span>
                    Live Ads
                </a>
                <a href="{{ route('admin.rejectedAds') }}" class="menu-item {{ ($active ?? '') === 'rejected' ? 'active' : '' }}">
                    <span class="menu-icon">✕</span>
                    Rejected Ads
                </a>
                <a href="{{ route('admin.expiredAds') }}" class="menu-item {{ ($active ?? '') === 'expired' ? 'active' : '' }}">
                    <span class="menu-icon">✕</span>
                    Expired Ads
                </a>
                <details class="settings-menu">
                    <summary class="menu-item settings-menu-toggle">
                        <span class="menu-icon">⚙️</span>
                        Settings
                        <span class="settings-chevron" aria-hidden="true">⌄</span>
                    </summary>
                    <div class="settings-submenu">
                        <a href="{{ route('admin.pricingInfo') }}" class="menu-item">
                            <span class="menu-icon">💰</span>
                            Pricing Info
                        </a>
                        <a href="{{ route('admin.referrals') }}" class="menu-item">
                            <span class="menu-icon">🤝</span>
                            Referrals
                        </a>
                        <a href="{{ route('admin.influencers') }}" class="menu-item">
                            <span class="menu-icon">🌟</span>
                            Influencers
                        </a>
                        <a href="{{ route('admin.ugcReports') }}" class="menu-item">
                            <span class="menu-icon">🚩</span>
                            UGC Reports
                        </a>
                        <a href="{{ route('analytics') }}" class="menu-item">
                            <span class="menu-icon">📈</span>
                            Analytics
                        </a>
                        <a href="{{ route('admin.creditSettings') }}" class="menu-item">
                            <span class="menu-icon">💳</span>
                            Credit Settings
                        </a>
                        <a href="{{ route('admin.posterLimitSettings') }}" class="menu-item">
                            <span class="menu-icon">📊</span>
                            Poster Limit
                        </a>
                    </div>
                </details>
            </div>
        </div>

        <div class="main-panel">
            <div class="page-header">
                <div class="page-title-wrapper">
                    <a href="{{ route('admin.dashboard') }}" class="back-link">← Back to Dashboard</a>
                    <h1 class="page-title">Ad Details</h1>
                    <p class="page-subtitle">Complete information for {{ strtoupper($type === 'job' ? 'JOB' : 'OFF') }}{{ str_pad($ad->id, 3, '0', STR_PAD_LEFT) }}</p>
                </div>

                <span class="status-pill">
                    @if($ad->status === 'pending')
                        Pending Verification
                    @elseif($ad->status === 'approved')
                        Approved
                    @elseif($ad->status === 'rejected')
                        Rejected
                    @else
                        {{ ucfirst($ad->status) }}
                    @endif
                </span>
            </div>

            <div class="content">
                @if(session('success'))
                    <div class="success-banner">{{ session('success') }}</div>
                @endif

                <div class="grid">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-icon">🏢</div>
                            <div>
                                <div class="card-title">Business Information</div>
                            </div>
                        </div>
                        <div class="card-body">
                            <strong>Business Name</strong>
                            <span>{{ $ad->business_name }}</span>
                            <strong>AD ID</strong>
                            <span>{{ $type === 'job' ? 'JOB-' : 'OFF-' }}{{ str_pad($ad->id, 3, '0', STR_PAD_LEFT) }}</span>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <div class="card-icon">📍</div>
                            <div>
                                <div class="card-title">Location</div>
                            </div>
                        </div>
                        <div class="card-body">
                            <strong>City</strong>
                            <span>{{ $ad->city }}</span>
                            <strong>Lat Long</strong>
                            <span>{{ $ad->latitude }}, {{ $ad->longitude }}</span>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <div class="card-icon">📱</div>
                            <div>
                                <div class="card-title">Device Details</div>
                            </div>
                        </div>
                        <div class="card-body">
                            <strong>Device ID</strong>
                            <span>{{ $ad->device_id }}</span>
                            <strong>Phone</strong>
                            <span>{{ $type === 'job' ? $ad->phone_number : $ad->mobile_number }}</span>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <div class="card-icon">💳</div>
                            <div>
                                <div class="card-title">Plan Info</div>
                            </div>
                        </div>
                        <div class="card-body">
                            <strong>Selected Plan</strong>
                            <span>{{ $plan?->plan_title ?? ($ad->plan_id ? 'Plan #' . $ad->plan_id : 'N/A') }}</span>
                            <strong>Ad Duration</strong>
                            <span>{{ $plan?->duration ?? ($ad->plan_id ? 'Plan ID ' . $ad->plan_id : 'N/A') }}</span>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <div class="card-icon">🕒</div>
                            <div>
                                <div class="card-title">Poster Duration</div>
                            </div>
                        </div>
                        <div class="card-body">
                            <strong>Date Posted</strong>
                            <span>{{ $ad->created_at?->format('d F Y, h:i A') ?? 'N/A' }}</span>
                            <strong>Ad Expires By</strong>
                            <span>{{ $ad->expires_at?->format('d F Y, h:i A') ?? 'N/A' }}</span>
                        </div>
                    </div>

                    @if($type === 'job')
                        <div class="card">
                            <div class="card-header">
                                <div class="card-icon">🧾</div>
                                <div>
                                    <div class="card-title">Poster Details</div>
                                </div>
                            </div>
                            <div class="card-body">
                                <strong>Sub Category</strong>
                                <select name="subcategory" form="details-form" onchange="document.getElementById('details-action').value='subcategory'; document.getElementById('details-form').submit()" style="width:100%; padding:12px 14px; border:1px solid #d1d5db; border-radius:12px; margin-bottom:16px; font-size:14px;">
                                    <option value="">Select sub category...</option>
                                    @foreach($jobSubcategories as $option)
                                        <option value="{{ $option }}" {{ $ad->subcategory === $option ? 'selected' : '' }}>{{ $option }}</option>
                                    @endforeach
                                </select>

                                <strong>Job Type</strong>
                                <span>{{ $ad->job_type ?? 'N/A' }}</span>
                                <strong>Job Role</strong>
                                <span>{{ $ad->job_role }}</span>
                                <strong>Salary</strong>
                                <span>₹{{ number_format($ad->salary ?? 0) }}</span>
                            </div>
                        </div>
                    @else
                        <div class="card">
                            <div class="card-header">
                                <div class="card-icon">🧾</div>
                                <div>
                                    <div class="card-title">Poster Details</div>
                                </div>
                            </div>
                            <div class="card-body">
                                <strong>Sub Category</strong>
                                <select name="subcategory" form="details-form" onchange="document.getElementById('details-action').value='subcategory'; document.getElementById('details-form').submit()" style="width:100%; padding:12px 14px; border:1px solid #d1d5db; border-radius:12px; margin-bottom:16px; font-size:14px;">
                                    <option value="">Select sub category...</option>
                                    @foreach($offerSubcategories as $option)
                                        <option value="{{ $option }}" {{ $ad->subcategory === $option ? 'selected' : '' }}>{{ $option }}</option>
                                    @endforeach
                                </select>
                                <strong>Offer Type</strong>
                                <span>{{ $ad->offer_type ?? 'N/A' }}</span>
                                <strong>Ad Description</strong>
                                <span>{{ $ad->offer_details }}</span>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header">
                                <div class="card-icon">🖼️</div>
                                <div>
                                    <div class="card-title">Media</div>
                                </div>
                            </div>
                            <div class="card-body">
                                @php
                                    $mediaItems = [];
                                    $storedMedia = $ad->media;

                                    if (is_array($storedMedia) && array_key_exists('images', $storedMedia)) {
                                        foreach ($storedMedia['images'] ?? [] as $image) {
                                            $mediaItems[] = $image;
                                        }

                                        if (!empty($storedMedia['video'])) {
                                            $mediaItems[] = $storedMedia['video'];
                                        }
                                    } elseif (is_array($storedMedia)) {
                                        $mediaItems = $storedMedia;
                                    }
                                @endphp

                                @if(count($mediaItems) > 0)
                                    <div class="media-list">
                                        @foreach($mediaItems as $mediaItem)
                                            @php
                                                if (is_string($mediaItem)) {
                                                    $mediaPath = $mediaItem;
                                                    $mediaName = basename(parse_url($mediaItem, PHP_URL_PATH) ?? $mediaItem);
                                                } elseif (is_array($mediaItem)) {
                                                    $mediaPath = $mediaItem['url'] ?? $mediaItem['path'] ?? $mediaItem['name'] ?? null;
                                                    $mediaName = basename(parse_url($mediaPath ?? '', PHP_URL_PATH) ?? ($mediaItem['name'] ?? json_encode($mediaItem)));
                                                } else {
                                                    $mediaPath = null;
                                                    $mediaName = 'Media attachment';
                                                }

                                                $normalizedMediaPath = $mediaPath ? ltrim($mediaPath, '/') : null;
                                                $mediaUrl = $mediaPath && filter_var($mediaPath, FILTER_VALIDATE_URL)
                                                    ? $mediaPath
                                                    : ($normalizedMediaPath
                                                        ? asset(strpos($normalizedMediaPath, 'storage/') === 0 ? $normalizedMediaPath : 'storage/' . $normalizedMediaPath)
                                                        : null);
                                                $mediaExtension = strtolower(pathinfo(parse_url($mediaPath ?? '', PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
                                                $mediaType = in_array($mediaExtension, ['mp4', 'webm', 'ogg', 'mov', 'm4v'], true) ? 'video' : 'image';
                                            @endphp
                                            <div class="media-item">
                                                @if($mediaUrl)
                                                    <div class="media-preview">
                                                        @if($mediaType === 'video')
                                                            <video src="{{ $mediaUrl }}" controls playsinline preload="metadata"></video>
                                                        @else
                                                            <img src="{{ $mediaUrl }}" alt="{{ $mediaName }}" loading="lazy">
                                                        @endif
                                                    </div>
                                                    <div class="media-caption">
                                                        <span class="media-name" title="{{ $mediaName }}">{{ $mediaName }}</span>
                                                        <button type="button" class="media-action" title="Open {{ $mediaType }} fullscreen" aria-label="Open {{ $mediaType }} fullscreen" onclick="openMediaViewer('{{ $mediaUrl }}', '{{ $mediaType }}', '{{ addslashes($mediaName) }}')">⛶</button>
                                                    </div>
                                                @else
                                                    <div class="media-caption"><span class="media-name">{{ $mediaName }}</span></div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <span>No media attached</span>
                                @endif
                            </div>
                        </div>
                    @endif

                    <div class="card status-card">
                        <form id="details-form" action="{{ route('admin.ad.status', ['type' => $type, 'id' => $ad->id]) }}" method="POST">
                            <input type="hidden" name="action" id="details-action" value="">
                            @csrf
                            <div class="card-header">
                                <div class="card-icon">📝</div>
                                <div>
                                    <div class="card-title">Poster Status</div>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="form-row">
                                    <div>Approval</div>
                                    <div class="radio-group">
                                        <label class="radio-field">
                                            <input type="radio" name="status" value="approved" {{ $ad->status === 'approved' ? 'checked' : '' }} {{ $ad->status === 'rejected' ? 'disabled' : '' }}>
                                            Approve
                                        </label>
                                        <label class="radio-field">
                                            <input type="radio" name="status" value="rejected" {{ $ad->status === 'rejected' ? 'checked' : '' }}>
                                            Reject
                                        </label>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div>Comment</div>
                                    <div>
                                        <textarea name="comment" placeholder="Message text goes here">{{ $type === 'job' ? $ad->status_comment : $ad->status_note }}</textarea>
                                    </div>
                                </div>

                                <div class="form-footer">
                                    <button type="submit" class="button-primary">Confirm</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-content">
            <img class="loading-logo" src="{{ asset('images/primarylogo.png') }}" alt="">
            <div class="loading-shimmer"></div>
            <div class="loading-text">Processing your request...</div>
        </div>
    </div>
    <div class="admin-toast" id="adminToast" role="status" aria-live="polite"></div>

    <div class="media-viewer" id="mediaViewer" role="dialog" aria-modal="true" aria-label="Media viewer" onclick="closeMediaViewer(event)">
        <button type="button" class="media-viewer-close" title="Close media viewer" aria-label="Close media viewer" onclick="closeMediaViewer()">&times;</button>
        <div class="media-viewer-content" id="mediaViewerContent"></div>
    </div>

    <script>
        function openMediaViewer(url, type, name) {
            const viewer = document.getElementById('mediaViewer');
            const content = document.getElementById('mediaViewerContent');
            content.innerHTML = type === 'video'
                ? `<video src="${url}" controls autoplay aria-label="${name}"></video>`
                : `<img src="${url}" alt="${name}">`;
            viewer.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeMediaViewer(event) {
            if (event && event.target !== event.currentTarget) return;
            const viewer = document.getElementById('mediaViewer');
            document.getElementById('mediaViewerContent').innerHTML = '';
            viewer.classList.remove('active');
            document.body.style.overflow = '';
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') closeMediaViewer();
        });

        const loadingOverlay = document.getElementById('loadingOverlay');
        const detailsForm = document.getElementById('details-form');
        const subcategorySelect = document.querySelector('select[name="subcategory"][form="details-form"]');
        const statusInputs = detailsForm.querySelectorAll('input[name="status"]');
        let toastTimer;

        function showToast(message) {
            const toast = document.getElementById('adminToast');
            toast.textContent = message;
            toast.classList.add('visible');
            window.clearTimeout(toastTimer);
            toastTimer = window.setTimeout(() => toast.classList.remove('visible'), 2400);
        }

        function requireSubcategory(event) {
            if (subcategorySelect && subcategorySelect.value.trim()) return true;

            event.preventDefault();
            event.stopImmediatePropagation();
            showToast('Please select a subcategory');
            return false;
        }

        detailsForm.addEventListener('click', (event) => {
            if (event.target.closest('.radio-field')) {
                requireSubcategory(event);
            }
        });

        statusInputs.forEach((input) => {
            input.addEventListener('keydown', (event) => {
                if (event.key === ' ' || event.key === 'Enter') {
                    requireSubcategory(event);
                }
            });
        });

        detailsForm.addEventListener('submit', (event) => {
            const action = document.getElementById('details-action');
            if (action.value === 'subcategory') {
                loadingOverlay.classList.add('active');
                return;
            }

            if (!requireSubcategory(event)) {
                return;
            }

            action.value = 'status';
            loadingOverlay.classList.add('active');
        });

        document.querySelectorAll('a[href]').forEach((link) => {
            link.addEventListener('click', (event) => {
                if (!event.defaultPrevented && !event.metaKey && !event.ctrlKey && !event.shiftKey && link.target !== '_blank') {
                    loadingOverlay.classList.add('active');
                }
            });
        });
    </script>
</body>
</html>