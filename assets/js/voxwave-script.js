document.addEventListener('DOMContentLoaded', () => {
    const vwConfig = window.vw_ajax_obj || {};

    const stationsData = Array.isArray(vwConfig.stations) && vwConfig.stations.length > 0
        ? vwConfig.stations
        : [
            {
                id: 1,
                name: "Vox Pop Hits",
                genre: "Pop",
                country: "USA",
                logo: "https://images.unsplash.com/photo-1614680376593-902f74cf0d41?w=100&q=80",
                streamUrl: "https://stream.live.vc.bbcmedia.co.uk/bbc_radio_one"
            },
            {
                id: 2,
                name: "London Jazz Lounge",
                genre: "Jazz",
                country: "UK",
                logo: "https://images.unsplash.com/photo-1511671782779-c97d3d27a1d4?w=100&q=80",
                streamUrl: "https://stream.live.vc.bbcmedia.co.uk/bbc_radio_two"
            },
            {
                id: 3,
                name: "Dhaka FM Live",
                genre: "News",
                country: "Bangladesh",
                logo: "https://images.unsplash.com/photo-1598488035139-bdbb2231ce04?w=100&q=80",
                streamUrl: "https://stream.live.vc.bbcmedia.co.uk/bbc_world_service"
            },
            {
                id: 4,
                name: "Berlin Rock Radio",
                genre: "Rock",
                country: "Germany",
                logo: "https://images.unsplash.com/photo-1493225457124-a3eb161ffa5f?w=100&q=80",
                streamUrl: "https://stream.live.vc.bbcmedia.co.uk/bbc_6music"
            }
        ];

    let currentStationIndex = -1;
    let isPlaying = false;
    let showOnlyFavorites = false;
    let favorites = JSON.parse(localStorage.getItem('vw_favorites')) || [];
    const audio = new Audio();
    audio.volume = typeof vwConfig.default_volume === 'number' ? vwConfig.default_volume : 0.8;

    const stationListEl = document.getElementById('vw-station-list');
    const searchInput = document.getElementById('vw-search-input');
    const genreFilter = document.getElementById('vw-genre-filter');
    const countryFilter = document.getElementById('vw-country-filter');
    const favToggleBtn = document.getElementById('vw-fav-toggle');

    const playPauseBtn = document.getElementById('vw-play-pause-btn');
    const prevBtn = document.getElementById('vw-prev-btn');
    const nextBtn = document.getElementById('vw-next-btn');
    const volumeSlider = document.getElementById('vw-volume-slider');
    const playerLogo = document.getElementById('vw-player-logo');
    const playerTitle = document.getElementById('vw-player-title');
    const playerMeta = document.getElementById('vw-player-meta');
    const equalizer = document.getElementById('vw-equalizer');

    if (genreFilter && vwConfig.default_genre) {
        genreFilter.value = vwConfig.default_genre;
    }
    if (countryFilter && vwConfig.default_country) {
        countryFilter.value = vwConfig.default_country;
    }
    if (volumeSlider) {
        volumeSlider.value = audio.volume;
    }

    function renderStations() {
        if (!stationListEl) return;

        const searchTerm = searchInput ? searchInput.value.toLowerCase() : '';
        const selectedGenre = genreFilter ? genreFilter.value : 'all';
        const selectedCountry = countryFilter ? countryFilter.value : 'all';

        stationListEl.innerHTML = '';

        const filtered = stationsData.filter(station => {
            const matchesSearch = (station.name || '').toLowerCase().includes(searchTerm);
            const matchesGenre = selectedGenre === 'all' || station.genre === selectedGenre;
            const matchesCountry = selectedCountry === 'all' || station.country === selectedCountry;
            const matchesFav = !showOnlyFavorites || favorites.includes(station.id);
            return matchesSearch && matchesGenre && matchesCountry && matchesFav;
        });

        filtered.forEach(station => {
            const isFav = favorites.includes(station.id);
            const isCurrentPlaying = currentStationIndex !== -1 && stationsData[currentStationIndex].id === station.id && isPlaying;

            const card = document.createElement('div');
            card.className = `vw-station-card ${isCurrentPlaying ? 'playing' : ''}`;
            card.innerHTML = `
                <div class="vw-card-left">
                    <img src="${station.logo || ''}" alt="${station.name || ''}" class="vw-station-logo">
                    <div class="vw-station-info">
                        <h3>${station.name || ''}</h3>
                        <div class="vw-badges">
                            <span class="vw-badge">${station.genre || ''}</span>
                            <span class="vw-badge">${station.country || ''}</span>
                        </div>
                    </div>
                </div>
                <div class="vw-card-actions">
                    <button class="vw-play-btn" data-id="${station.id}">
                        <i class="fa-solid ${isCurrentPlaying ? 'fa-pause' : 'fa-play'}"></i>
                    </button>
                    <button class="vw-fav-btn ${isFav ? 'favorited' : ''}" data-id="${station.id}">
                        <i class="${isFav ? 'fa-solid' : 'fa-regular'} fa-heart"></i>
                    </button>
                </div>
            `;
            stationListEl.appendChild(card);
        });

        attachCardEvents();
    }

    function attachCardEvents() {
        document.querySelectorAll('.vw-play-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const id = parseInt(e.currentTarget.getAttribute('data-id'), 10);
                const index = stationsData.findIndex(s => s.id === id);
                if (currentStationIndex === index && isPlaying) {
                    pauseStream();
                } else if (index !== -1) {
                    playStream(index);
                }
            });
        });

        document.querySelectorAll('.vw-fav-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const id = parseInt(e.currentTarget.getAttribute('data-id'), 10);
                toggleFavorite(id);
            });
        });
    }

    function playStream(index) {
        currentStationIndex = index;
        const station = stationsData[index];
        if (!station) return;

        audio.src = station.streamUrl;
        if (playerTitle) playerTitle.textContent = station.name;
        if (playerMeta) playerMeta.textContent = "Connecting...";
        if (playerLogo) playerLogo.src = station.logo || '';

        audio.play().then(() => {
            isPlaying = true;
            if (playerMeta) playerMeta.textContent = `${station.genre} • ${station.country} (Live)`;
            if (playPauseBtn) playPauseBtn.innerHTML = '<i class="fa-solid fa-pause"></i>';
            if (equalizer) equalizer.classList.add('active');
            renderStations();
        }).catch(() => {
            if (playerMeta) playerMeta.textContent = "Stream offline or blocked";
            isPlaying = false;
        });
    }

    function pauseStream() {
        audio.pause();
        isPlaying = false;
        if (playPauseBtn) playPauseBtn.innerHTML = '<i class="fa-solid fa-play"></i>';
        if (equalizer) equalizer.classList.remove('active');
        if (playerMeta) playerMeta.textContent = "Paused";
        renderStations();
    }

    function toggleFavorite(id) {
        if (favorites.includes(id)) {
            favorites = favorites.filter(favId => favId !== id);
        } else {
            favorites.push(id);
        }
        localStorage.setItem('vw_favorites', JSON.stringify(favorites));
        renderStations();
    }

    if (playPauseBtn) {
        playPauseBtn.addEventListener('click', () => {
            if (currentStationIndex === -1 && stationsData.length > 0) {
                playStream(0);
            } else if (isPlaying) {
                pauseStream();
            } else if (currentStationIndex !== -1) {
                playStream(currentStationIndex);
            }
        });
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', () => {
            if (stationsData.length === 0) return;
            const prevIndex = (currentStationIndex - 1 + stationsData.length) % stationsData.length;
            playStream(prevIndex);
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', () => {
            if (stationsData.length === 0) return;
            const nextIndex = (currentStationIndex + 1) % stationsData.length;
            playStream(nextIndex);
        });
    }

    if (volumeSlider) {
        volumeSlider.addEventListener('input', (e) => {
            audio.volume = parseFloat(e.target.value);
        });
    }

    if (searchInput) searchInput.addEventListener('input', renderStations);
    if (genreFilter) genreFilter.addEventListener('change', renderStations);
    if (countryFilter) countryFilter.addEventListener('change', renderStations);

    if (favToggleBtn) {
        favToggleBtn.addEventListener('click', () => {
            showOnlyFavorites = !showOnlyFavorites;
            favToggleBtn.classList.toggle('active', showOnlyFavorites);
            renderStations();
        });
    }

    renderStations();
});