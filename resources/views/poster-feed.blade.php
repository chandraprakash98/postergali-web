<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Poster Feed | PosterGali</title>
    <meta name="description" content="Explore local jobs, offers and business promotions on the PosterGali poster feed.">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('css/styles.css') }}?v={{ time() }}">
    <link rel="stylesheet" href="{{ asset('css/desktop.css') }}?v={{ time() }}" media="(min-width: 901px)">
    <link rel="stylesheet" href="{{ asset('css/poster-feed.css') }}?v={{ time() }}">
</head>
<body class="poster-feed-page">
    <nav class="navbar" id="navbar">
        <div class="logo-wrap">
            <a href="{{ url('/') }}" aria-label="PosterGali Home">
                <img class="logo-image" src="{{ asset('images/logo.png') }}" alt="PosterGali">
            </a>
        </div>
        <div class="nav-links">
            <a href="{{ url('/') }}#hero">Home</a>
            <a href="{{ url('/') }}#why-postergali">Features</a>
            <a href="{{ route('poster-feed') }}" aria-current="page">Poster Feed</a>
            <a href="{{ url('/') }}#faq">FAQ</a>
            <a href="{{ url('/') }}#company">Company</a>
            <a href="{{ url('/') }}#contact">Contact</a>
        </div>
        <div class="nav-actions">
            <a href="https://play.google.com/store/apps/details?id=com.postergali.postergali" class="btn-download" target="_blank" rel="noopener noreferrer">Download Now</a>
            <button class="menu-toggle" id="menuToggle" aria-label="Toggle navigation menu" type="button" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>
        </div>
    </nav>

    <div class="mobile-nav-drawer" id="mobileNavDrawer" role="dialog" aria-modal="true" aria-label="Navigation menu">
        <div class="drawer-overlay" id="drawerOverlay"></div>
        <div class="drawer-panel">
            <div class="drawer-header">
                <img class="logo-image" src="{{ asset('images/logo.png') }}" alt="PosterGali">
                <button class="drawer-close" id="drawerClose" aria-label="Close navigation menu">&times;</button>
            </div>
            <div class="drawer-links">
                <a href="{{ url('/') }}#hero">Home</a>
                <a href="{{ url('/') }}#why-postergali">Features</a>
                <a href="{{ route('poster-feed') }}">Poster Feed</a>
                <a href="{{ url('/') }}#faq">FAQ</a>
                <a href="{{ url('/') }}#company">Company</a>
                <a href="{{ url('/') }}#contact">Contact</a>
            </div>
            <a href="https://play.google.com/store/apps/details?id=com.postergali.postergali" class="drawer-download-btn" target="_blank" rel="noopener noreferrer">Download Now</a>
        </div>
    </div>

    <main>
        <section class="feed-hero">
            <div class="feed-hero-inner">
                <span class="feed-eyebrow">YOUR NEIGHBOURHOOD, ON THE WALL</span>
                <h1>What's happening <span>around you?</span></h1>
                <p>Discover local jobs, special offers and businesses posting in your community.</p>
            </div>
        </section>

        <section class="feed-content" aria-label="Local poster feed">
            <div class="feed-toolbar">
                <div class="feed-filters" aria-label="Filter posters">
                    @foreach (['all' => 'All posters', 'job' => 'Jobs', 'offer' => 'Offers'] as $type => $label)
                        <a class="feed-filter {{ $selectedType === $type ? 'is-selected' : '' }}"
                           href="{{ route('poster-feed', array_filter(['type' => $type, 'q' => $search ?: null])) }}"
                           @if ($selectedType === $type) aria-current="page" @endif>
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
                <form class="feed-search" action="{{ route('poster-feed') }}" method="get" role="search">
                    <input type="hidden" name="type" value="{{ $selectedType }}">
                    <label class="sr-only" for="posterSearch">Search posters</label>
                    <input id="posterSearch" name="q" type="search" value="{{ $search }}" placeholder="Search jobs, offers, or city">
                    <button type="submit" aria-label="Search posters">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
                    </button>
                </form>
            </div>

            @if ($posters->count())
                <div class="poster-grid">
                    @foreach ($posters as $poster)
                        @php($isJob = $poster->type === 'job')
                        <article class="feed-poster-card {{ $isJob ? 'poster-job' : 'poster-offer' }}">
                            <div class="poster-art">
                                @if ($poster->image_url)
                                    <img class="poster-photo" src="{{ $poster->image_url }}" alt="">
                                @endif
                                <span class="poster-type">{{ $isJob ? 'NOW HIRING' : 'LOCAL OFFER' }}</span>
                                <p class="poster-business">{{ $poster->business_name }}</p>
                                <h2>{{ $poster->title }}</h2>
                                @if ($poster->highlight)
                                    <p class="poster-highlight">
                                        @if ($isJob)
                                            Salary {{ is_numeric($poster->highlight) ? '₹' . number_format((float) $poster->highlight) : $poster->highlight }}
                                        @else
                                            {{ $poster->highlight }}
                                        @endif
                                    </p>
                                @endif
                                <div class="poster-art-bottom">
                                    <span>{{ $poster->category ?: ($isJob ? 'Job opportunity' : 'Special offer') }}</span>
                                    <span>{{ $poster->city }}</span>
                                </div>
                            </div>
                            <div class="feed-poster-meta">
                                <span>{{ $isJob ? 'Job' : 'Offer' }} · {{ $poster->city }}</span>
                                <span>{{ \Illuminate\Support\Carbon::parse($poster->created_at)->diffForHumans() }}</span>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($posters->hasPages())
                    <nav class="feed-pagination" aria-label="Poster feed pages">
                        @if ($posters->onFirstPage())
                            <span class="feed-page-link is-disabled">Previous</span>
                        @else
                            <a class="feed-page-link" href="{{ $posters->previousPageUrl() }}">Previous</a>
                        @endif
                        <span class="feed-page-count">Page {{ $posters->currentPage() }} of {{ $posters->lastPage() }}</span>
                        @if ($posters->hasMorePages())
                            <a class="feed-page-link" href="{{ $posters->nextPageUrl() }}">Next</a>
                        @else
                            <span class="feed-page-link is-disabled">Next</span>
                        @endif
                    </nav>
                @endif
            @else
                <div class="feed-empty-state">
                    @if ($search)
                        <div class="empty-icon" aria-hidden="true">⌕</div>
                        <h2>No posters match your search</h2>
                        <p>Try a different business, job, offer, or city.</p>
                        <a href="{{ route('poster-feed', ['type' => $selectedType]) }}">Clear search</a>
                    @else
                        <div class="empty-state-heading">
                            <span class="empty-icon" aria-hidden="true">✦</span>
                            <div>
                                <h2>Fresh posters are on the way</h2>
                                <p>Here are a couple of sample posters to show how local posts come to life.</p>
                            </div>
                        </div>
                        <div class="poster-grid sample-grid">
                            @if ($selectedType !== 'offer')
                                <article class="feed-poster-card poster-job sample-poster">
                                    <div class="poster-art">
                                        <span class="poster-type">WE'RE HIRING</span>
                                        <p class="poster-business">Cornerstone Cafe</p>
                                        <h2>JOIN OUR TEAM</h2>
                                        <p class="poster-highlight">Cafe Assistant</p>
                                        <div class="poster-art-bottom"><span>Full time</span><span>Your neighbourhood</span></div>
                                    </div>
                                    <div class="feed-poster-meta"><span>Sample job poster</span><span>Example</span></div>
                                </article>
                            @endif
                            @if ($selectedType !== 'job')
                                <article class="feed-poster-card poster-offer sample-poster">
                                    <div class="poster-art">
                                        <span class="poster-type">SAMPLE OFFER</span>
                                        <p class="poster-business">Raj Electronics</p>
                                        <h2>SALE SALE<br>SALE</h2>
                                        <p class="poster-highlight">Best deals on electronics and appliances.</p>
                                        <div class="poster-art-bottom"><span>Limited time</span><span>Your neighbourhood</span></div>
                                    </div>
                                    <div class="feed-poster-meta"><span>Sample offer poster</span><span>Example</span></div>
                                </article>
                            @endif
                        </div>
                        <a class="feed-download-cta" href="https://play.google.com/store/apps/details?id=com.postergali.postergali" target="_blank" rel="noopener noreferrer">Get PosterGali and post locally</a>
                    @endif
                </div>
            @endif
        </section>
    </main>

    <footer class="feed-footer">
        <a href="{{ url('/') }}">PosterGali</a>
        <span>Discover what's happening around you.</span>
    </footer>

    <script>
        const menuToggle = document.getElementById('menuToggle');
        const mobileNavDrawer = document.getElementById('mobileNavDrawer');
        const closeDrawer = () => {
            mobileNavDrawer.classList.remove('open');
            menuToggle.setAttribute('aria-expanded', 'false');
        };

        menuToggle.addEventListener('click', () => {
            const isOpen = mobileNavDrawer.classList.toggle('open');
            menuToggle.setAttribute('aria-expanded', String(isOpen));
        });
        document.getElementById('drawerClose').addEventListener('click', closeDrawer);
        document.getElementById('drawerOverlay').addEventListener('click', closeDrawer);
    </script>
</body>
</html>
