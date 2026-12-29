// Issue #7: draws the map on the "Find food" page with Leaflet and OpenStreetMap tiles.
// It only gets rounded positions from the page, so it can only show an approximate area.

// Load Leaflet and its styles (installed from npm, free).
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

// Find the map box on the page. If there isn't one (no results), do nothing.
const box = document.getElementById('search-map');

// The map starts hidden behind the "Map" button. Leaflet can't measure a hidden box,
// so the map is only drawn the first time the page says it's showing (the "show-search-map" event).
if (box) {
    window.addEventListener('show-search-map', drawMap, { once: true });
}

// Draws the map in the box.
function drawMap() {
    // Read the data the page put on the map box.
    const centre = JSON.parse(box.dataset.centre);
    const areas = JSON.parse(box.dataset.areas);
    const areaRadius = Number(box.dataset.areaRadius);

    // Make the map, centred on where they searched from.
    // keyboard: true lets people move the map with the arrow keys and zoom with + and -.
    const map = L.map(box, { keyboard: true }).setView([centre.lat, centre.lng], 13);

    // The OpenStreetMap tiles, with the OpenStreetMap credit in the corner (their rules ask for it).
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    // Keep track of every area, so I can zoom the map to fit them all.
    const bounds = [];

    areas.forEach((area) => {
        // A circle around the rounded position shows the approximate area.
        const circle = L.circle([area.lat, area.lng], {
            radius: areaRadius,
            // The brand green (brand-800), the same as the dot in the middle.
            color: '#166534',
            fillOpacity: 0.15,
        }).addTo(map);

        // The pop-up text, built with textContent so a listing title can't add HTML to the page.
        const popup = document.createElement('div');
        const link = document.createElement('a');
        link.href = area.url;
        link.textContent = area.title;
        const note = document.createElement('p');
        note.textContent = 'Approximate area only';
        popup.append(link, note);

        // A small dot in the middle of the circle. Unlike the circle, it can be reached
        // with the Tab key, and Enter opens the pop-up. Its title is read out by screen readers.
        L.marker([area.lat, area.lng], {
            keyboard: true,
            title: `${area.title} (approximate area)`,
            alt: `${area.title} (approximate area)`,
            icon: L.divIcon({ className: 'search-map-dot', iconSize: [14, 14] }),
        }).addTo(map).bindPopup(popup);

        // Clicking the circle opens the same pop-up.
        circle.bindPopup(popup);

        bounds.push(circle.getBounds());
    });

    // Zoom the map so every area fits.
    if (bounds.length > 0) {
        map.fitBounds(bounds.reduce((all, b) => all.extend(b)), { padding: [20, 20] });
    }
}
