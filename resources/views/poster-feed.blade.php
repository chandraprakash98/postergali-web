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
        <section class="feed-location-bar" aria-labelledby="feedTitle">
            <div>
                <span class="feed-eyebrow">POSTERGALI · NEARBY</span>
                <h1 id="feedTitle">Local posters</h1>
                <p id="locationMessage" role="status">Use your location to find jobs and offers around you.</p>
            </div>
            <div class="feed-location-controls">
                <label for="radiusSelect">Within</label>
                <select id="radiusSelect">
                    <option value="5">5 km</option>
                    <option value="10" selected>10 km</option>
                    <option value="20">20 km</option>
                    <option value="50">50 km</option>
                </select>
                <button class="feed-location-button" id="useLocation" type="button">Use my location</button>
            </div>
        </section>

        <section class="feed-content" aria-label="Local poster feed">
            <div class="feed-toolbar">
                <div class="feed-filters" aria-label="Filter posters">
                    <button class="feed-filter is-selected" type="button" data-type="all" aria-pressed="true">All posters</button>
                    <button class="feed-filter" type="button" data-type="job" aria-pressed="false">Jobs</button>
                    <button class="feed-filter" type="button" data-type="offer" aria-pressed="false">Offers</button>
                </div>
                <form class="feed-search" id="posterSearchForm" role="search">
                    <label class="sr-only" for="posterSearch">Search posters</label>
                    <input id="posterSearch" type="search" placeholder="Search jobs, offers, or city">
                    <button type="submit" aria-label="Search posters">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
                    </button>
                </form>
            </div>

            <p class="feed-message" id="feedMessage" role="status">Allow location access to load nearby posters.</p>
            <div class="poster-grid" id="posterGrid" aria-live="polite"></div>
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

        const nearbyUrl = @json(route('poster-feed.nearby'));
        const locationMessage = document.getElementById('locationMessage');
        const feedMessage = document.getElementById('feedMessage');
        const useLocationButton = document.getElementById('useLocation');
        const radiusSelect = document.getElementById('radiusSelect');
        const posterGrid = document.getElementById('posterGrid');
        const posterSearch = document.getElementById('posterSearch');
        const posterDialog = document.getElementById('posterDialog');
        let currentLocation = null;
        let posters = [];
        let selectedType = 'all';
        let searchTerm = '';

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
            addText(footer, 'span', 'poster-distance', `${Number(poster.distance_km).toFixed(1)} km · ${poster.city}`);
            art.appendChild(footer);
            card.appendChild(art);

            const meta = document.createElement('span');
            meta.className = 'feed-poster-meta';
            addText(meta, 'span', 'poster-category', poster.category?.replaceAll('_', ' ') || (isJob ? 'Job opportunity' : 'Special offer'));
            addText(meta, 'span', 'poster-meta-distance', `${Number(poster.distance_km).toFixed(1)} km away`);
            card.appendChild(meta);
            return card;
        }

        function showPosterDetails(poster) {
            const isJob = poster.type === 'job';
            document.getElementById('dialogType').textContent = isJob ? 'JOB POSTER' : 'OFFER POSTER';
            document.getElementById('dialogBusiness').textContent = poster.business_name;
            document.getElementById('dialogTitle').textContent = poster.title;
            document.getElementById('dialogMeta').textContent =
                `${isJob ? 'Job' : 'Offer'} · ${poster.city} · ${Number(poster.distance_km).toFixed(1)} km away`;
            document.getElementById('dialogMap').href =
                `https://www.google.com/maps/search/?api=1&query=${poster.latitude},${poster.longitude}`;

            const callLink = document.getElementById('dialogCall');
            const phone = String(poster.phone ?? '').replace(/[^\d+]/g, '');
            callLink.href = phone ? `tel:${phone}` : '#';
            callLink.hidden = !phone;
            posterDialog.showModal();
        }

        function renderPosters() {
            const query = searchTerm.toLocaleLowerCase();
            const filtered = posters.filter((poster) => {
                const matchesType = selectedType === 'all' || poster.type === selectedType;
                const searchableText = [
                    poster.business_name,
                    poster.title,
                    poster.category,
                    poster.city,
                ].filter(Boolean).join(' ').toLocaleLowerCase();
                return matchesType && searchableText.includes(query);
            });

            posterGrid.replaceChildren(...filtered.map(createPosterCard));
            if (posters.length && !filtered.length) {
                feedMessage.textContent = 'No nearby posters match your filters.';
            } else if (posters.length) {
                feedMessage.textContent = `Showing ${filtered.length} poster${filtered.length === 1 ? '' : 's'} within ${radiusSelect.value} km.`;
            }
        }

        async function fetchNearbyPosters() {
            if (!currentLocation) return;

            useLocationButton.disabled = true;
            feedMessage.textContent = 'Finding nearby jobs and offers…';
            const params = new URLSearchParams({
                latitude: currentLocation.latitude,
                longitude: currentLocation.longitude,
                radius: radiusSelect.value,
            });

            try {
                const response = await fetch(`${nearbyUrl}?${params}`, {
                    headers: { Accept: 'application/json' },
                });
                if (!response.ok) {
                    throw new Error(`Could not load nearby posters (HTTP ${response.status}).`);
                }

                const result = await response.json();
                posters = result.data;
                renderPosters();
                locationMessage.textContent = `Location enabled · searching within ${result.radius_km} km`;
                if (!posters.length) {
                    feedMessage.textContent = `No live jobs or offers found within ${result.radius_km} km. Try a wider radius.`;
                }
            } catch (error) {
                console.error('Unable to fetch nearby posters:', error);
                feedMessage.textContent = error.message || 'Unable to load nearby posters. Please try again.';
            } finally {
                useLocationButton.disabled = false;
            }
        }

        function requestLocation() {
            if (!navigator.geolocation) {
                locationMessage.textContent = 'Location is not supported by this browser.';
                return;
            }

            useLocationButton.disabled = true;
            locationMessage.textContent = 'Requesting your location…';
            navigator.geolocation.getCurrentPosition(
                async ({ coords }) => {
                    currentLocation = {
                        latitude: coords.latitude,
                        longitude: coords.longitude,
                    };
                    locationMessage.textContent = 'Location found. Loading nearby posters…';
                    await fetchNearbyPosters();
                },
                (error) => {
                    useLocationButton.disabled = false;
                    const messages = {
                        1: 'Location permission was denied. Allow location access in your browser to find nearby posters.',
                        2: 'Your location could not be determined. Check your device location settings and try again.',
                        3: 'Location request timed out. Please try again.',
                    };
                    locationMessage.textContent = messages[error.code] || 'Unable to get your location. Please try again.';
                },
                { enableHighAccuracy: false, timeout: 10000, maximumAge: 300000 }
            );
        }

        useLocationButton.addEventListener('click', requestLocation);
        radiusSelect.addEventListener('change', fetchNearbyPosters);
        posterSearch.addEventListener('input', (event) => {
            searchTerm = event.target.value.trim();
            if (posters.length) renderPosters();
        });
        document.getElementById('posterSearchForm').addEventListener('submit', (event) => event.preventDefault());
        document.querySelectorAll('.feed-filter').forEach((button) => {
            button.addEventListener('click', () => {
                selectedType = button.dataset.type;
                document.querySelectorAll('.feed-filter').forEach((filter) => {
                    const isSelected = filter === button;
                    filter.classList.toggle('is-selected', isSelected);
                    filter.setAttribute('aria-pressed', String(isSelected));
                });
                if (posters.length) renderPosters();
            });
        });

        document.getElementById('closePosterDialog').addEventListener('click', () => posterDialog.close());
    </script>
</body>
</html>
