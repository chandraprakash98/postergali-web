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
            <a href="{{ url('/') }}#hero" aria-label="PosterGali Home" style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 8px;">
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
            <a href="{{ url('/') }}#download" class="btn-download" style="text-decoration: none; display: inline-flex; align-items: center; justify-content: center;">Download Now</a>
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
            <a href="{{ url('/') }}#download" class="drawer-download-btn">Download Now</a>
        </div>
    </div>

    <main>
        <section class="feed-content" aria-label="Local poster feed">
            <div class="feed-toolbar">
                <div class="feed-heading-wrap">
                    <h1 class="feed-heading">Poster Feed</h1>
                    <div class="feed-filters" aria-label="Filter posters">
                        <button class="feed-filter is-selected" type="button" data-type="all" aria-pressed="true">All posters</button>
                        <button class="feed-filter" type="button" data-type="job" aria-pressed="false">Jobs</button>
                        <button class="feed-filter" type="button" data-type="offer" aria-pressed="false">Offers</button>
                    </div>
                </div>
                <form class="feed-search" id="posterSearchForm" role="search">
                    <label class="sr-only" for="posterSearch">Search posters</label>
                    <input id="posterSearch" type="search" placeholder="Search jobs, offers, or city">
                    <button type="submit" aria-label="Search posters">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
                    </button>
                </form>
            </div>

            <p class="feed-message" id="feedMessage" role="status">Loading posters…</p>
            <div class="poster-grid" id="posterGrid" aria-live="polite"></div>
            <button class="feed-load-more" id="loadMorePosters" type="button" hidden>Load more posters</button>
        </section>
    </main>

    <dialog class="poster-detail-dialog" id="posterDialog" aria-labelledby="dialogBusiness">
        <button class="poster-dialog-close" id="closePosterDialog" type="button" aria-label="Close poster details">&times;</button>
        <span class="poster-type" id="dialogType"></span>
        <h2 id="dialogBusiness"></h2>
        <p class="poster-dialog-title" id="dialogTitle"></p>
        <p class="poster-dialog-meta" id="dialogMeta"></p>
        <div class="poster-dialog-actions">
            <a class="poster-map-action" id="dialogMap" href="#" target="_blank" rel="noopener noreferrer">Open in Maps</a>
            <a class="poster-call-action" id="dialogCall" href="#">Call poster</a>
        </div>
    </dialog>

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

        const postsUrl = @json(route('poster-feed.posts'));
        const feedMessage = document.getElementById('feedMessage');
        const posterGrid = document.getElementById('posterGrid');
        const posterSearch = document.getElementById('posterSearch');
        const posterDialog = document.getElementById('posterDialog');
        const loadMoreButton = document.getElementById('loadMorePosters');
        let posters = [];
        let selectedType = 'all';
        let currentPage = 0;
        let hasMore = false;
        let activeRequest = null;
        let searchTimer = null;

        function addText(parent, tagName, className, value) {
            const element = document.createElement(tagName);
            element.className = className;
            element.textContent = value ?? '';
            parent.appendChild(element);
            return element;
        }

        function createPosterCard(poster, index) {
            const isJob = poster.type === 'job';
            const card = document.createElement('button');
            card.type = 'button';
            card.className = `feed-poster-card poster-${poster.type} poster-style-${index % 6}`;
            card.setAttribute('aria-label', `View ${isJob ? 'job' : 'offer'} from ${poster.business_name}`);
            card.addEventListener('click', () => showPosterDetails(poster));

            const art = document.createElement('span');
            art.className = 'poster-art';
            if (poster.image_url) {
                const image = document.createElement('img');
                image.className = 'poster-photo';
                image.src = poster.image_url;
                image.alt = '';
                art.appendChild(image);
            }

            addText(art, 'span', 'poster-type', isJob ? 'NOW HIRING' : 'LOCAL OFFER');
            addText(art, 'span', 'poster-business', poster.business_name);
            addText(art, 'span', 'poster-title', poster.title);
            if (isJob && poster.highlight) {
                const salary = Number(poster.highlight);
                const salaryText = Number.isFinite(salary)
                    ? `Salary ₹${new Intl.NumberFormat('en-IN').format(salary)}`
                    : `Salary ${poster.highlight}`;
                addText(art, 'span', 'poster-highlight', salaryText);
            } else if (poster.category) {
                addText(art, 'span', 'poster-highlight', poster.category.replaceAll('_', ' '));
            }

            const footer = document.createElement('span');
            footer.className = 'poster-art-bottom';
            addText(footer, 'span', isJob ? 'job-label' : 'offer-label', isJob ? 'JOB' : 'OFFER');
            addText(footer, 'span', 'poster-distance', poster.city);
            art.appendChild(footer);
            card.appendChild(art);

            const meta = document.createElement('span');
            meta.className = 'feed-poster-meta';
            addText(meta, 'span', 'poster-category', poster.category?.replaceAll('_', ' ') || (isJob ? 'Job opportunity' : 'Special offer'));
            addText(meta, 'span', 'poster-meta-location', poster.city);
            card.appendChild(meta);
            return card;
        }

        function showPosterDetails(poster) {
            const isJob = poster.type === 'job';
            document.getElementById('dialogType').textContent = isJob ? 'JOB POSTER' : 'OFFER POSTER';
            document.getElementById('dialogBusiness').textContent = poster.business_name;
            document.getElementById('dialogTitle').textContent = poster.title;
            document.getElementById('dialogMeta').textContent = `${isJob ? 'Job' : 'Offer'} · ${poster.city}`;
            document.getElementById('dialogMap').href =
                `https://www.google.com/maps/search/?api=1&query=${poster.latitude},${poster.longitude}`;

            const callLink = document.getElementById('dialogCall');
            const phone = String(poster.phone ?? '').replace(/[^\d+]/g, '');
            callLink.href = phone ? `tel:${phone}` : '#';
            callLink.hidden = !phone;
            posterDialog.showModal();
        }

        function renderPosters() {
            posterGrid.replaceChildren(...posters.map((poster, index) => createPosterCard(poster, index)));
            loadMoreButton.hidden = !hasMore;
            feedMessage.textContent = posters.length
                ? `Showing ${posters.length} poster${posters.length === 1 ? '' : 's'}.`
                : noPostersMessage();
        }

        function noPostersMessage() {
            return selectedType !== 'all' || posterSearch.value.trim()
                ? 'No posters match this search or filter.'
                : 'No active jobs or offers found.';
        }

        async function fetchPosters({ append = false } = {}) {
            activeRequest?.abort();
            const request = new AbortController();
            activeRequest = request;

            if (!append) {
                posters = [];
                currentPage = 0;
                posterGrid.replaceChildren();
            }

            feedMessage.textContent = append ? 'Loading more posters…' : 'Loading posters…';
            loadMoreButton.disabled = true;
            const params = new URLSearchParams({
                type: selectedType,
                page: String(append ? currentPage + 1 : 1),
            });
            const searchTerm = posterSearch.value.trim();
            if (searchTerm) params.set('q', searchTerm);

            try {
                const response = await fetch(`${postsUrl}?${params}`, {
                    headers: { Accept: 'application/json' },
                    signal: request.signal,
                });
                if (!response.ok) {
                    throw new Error(`Could not load posters (HTTP ${response.status}).`);
                }

                const result = await response.json();
                if (activeRequest !== request) return;

                posters = append ? posters.concat(result.data) : result.data;
                currentPage = result.pagination.current_page;
                hasMore = result.pagination.has_more;
                renderPosters();
                feedMessage.textContent = posters.length
                    ? `Showing ${posters.length} of ${result.pagination.total} poster${result.pagination.total === 1 ? '' : 's'}.`
                    : noPostersMessage();
            } catch (error) {
                if (error.name !== 'AbortError') {
                    console.error('Unable to fetch posters:', error);
                    feedMessage.textContent = error.message || 'Unable to load posters. Please try again.';
                }
            } finally {
                if (activeRequest === request) {
                    loadMoreButton.disabled = false;
                }
            }
        }

        document.getElementById('posterSearchForm').addEventListener('submit', (event) => {
            event.preventDefault();
            fetchPosters();
        });
        posterSearch.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => fetchPosters(), 250);
        });
        document.querySelectorAll('.feed-filter').forEach((button) => {
            button.addEventListener('click', () => {
                selectedType = button.dataset.type;
                document.querySelectorAll('.feed-filter').forEach((filter) => {
                    const isSelected = filter === button;
                    filter.classList.toggle('is-selected', isSelected);
                    filter.setAttribute('aria-pressed', String(isSelected));
                });
                fetchPosters();
            });
        });
        loadMoreButton.addEventListener('click', () => fetchPosters({ append: true }));
        document.getElementById('closePosterDialog').addEventListener('click', () => posterDialog.close());
        fetchPosters();
    </script>
</body>
</html>
