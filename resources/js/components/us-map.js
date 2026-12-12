/**
 * US choropleth map for the Market page.
 *
 * FULLY OFFLINE: state shapes are EMBEDDED in the JS bundle
 * (resources/data/us-states.json, imported below — Vite inlines it), and
 * market numbers come from GET /market/map-data, the app's own auth-protected
 * JSON endpoint which respects the same ?equipment= filter as the Market page.
 * No tile servers, no CDN, no runtime downloads of any kind.
 *
 * Three modes (segmented control above the map):
 *   rpm    — origin-state rate per mile, red (low) -> green (high)
 *   volume — outbound load volume, light -> deep indigo
 *   zones  — each state painted with its zone colour from Settings -> Zones
 *
 * Init runs from resources/js/app.js via `import './components/us-map'`.
 */
import L from 'leaflet';
import US_STATES_GEOJSON from '../../data/us-states.json';
import {
    FALLBACK_ZONE_COLOR,
    NON_CONTIGUOUS_CODES,
    RPM_HIGH,
    RPM_LOW,
    RPM_MID,
    VOLUME_HIGH,
    VOLUME_LOW,
    buildTooltipHtml,
    centsToDollars,
    formatCount,
    lerpColor,
    resolveStateCode,
    rpmColor,
    volumeColor,
} from './us-map-helpers';

/* ------------------------------------------------------------------ */
/* Theme-aware colour helpers                                          */
/* ------------------------------------------------------------------ */

function cssVar(name) {
    const channels = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    if (!channels) return 'transparent';
    return `rgb(${channels.split(/\s+/).join(', ')})`;
}

function themeColors() {
    return {
        noDataFill: cssVar('--surface-3'),
        border: cssVar('--surface'),
        borderStrong: cssVar('--border-strong'),
    };
}

/* ------------------------------------------------------------------ */
/* Component                                                           */
/* ------------------------------------------------------------------ */

function initUsMap() {
    const root = document.getElementById('us-map');
    if (!root) return;

    const card = document.getElementById('us-map-card') ?? root;
    const loadingEl = card.querySelector('[data-us-map-loading]');
    const errorEl = card.querySelector('[data-us-map-error]');
    const legendEl = card.querySelector('[data-us-map-legend]');
    const modeButtons = Array.from(card.querySelectorAll('[data-us-map-mode]'));

    const endpoint = root.dataset.endpoint || '/market/map-data';
    const equipment = new URLSearchParams(window.location.search).get('equipment');

    let mode = 'rpm';
    let statesData = {};
    let zonesById = {};
    let geoLayer = null;
    let colors = themeColors();
    let scales = { rpmMin: null, rpmMax: null, volumeMax: null };

    /* ---------------------------- map setup ------------------------- */

    const map = L.map(root, {
        zoomControl: true,
        scrollWheelZoom: false, // don't hijack page scroll; use +/-, double-click, pinch or arrows
        doubleClickZoom: true,
        dragging: true,
        keyboard: true, // arrow keys pan when the map is focused (tabindex on the container)
        minZoom: 3,
        maxZoom: 9,
        attributionControl: false, // no tiles, no external data sources
    }).setView([39.8, -98.5], 4);

    /* ---------------------------- data loading ---------------------- */

    function dataUrl() {
        const url = new URL(endpoint, window.location.origin);
        if (equipment) url.searchParams.set('equipment', equipment);
        return url.toString();
    }

    async function fetchJson(url) {
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error(`${response.status} ${response.statusText}`);
        return response.json();
    }

    function showError(message) {
        if (!errorEl) return;
        errorEl.textContent = message;
        errorEl.hidden = false;
    }

    function hideLoading() {
        if (loadingEl) loadingEl.remove();
    }

    function computeScales() {
        const rpmValues = Object.values(statesData)
            .map((s) => s.rpm_cents)
            .filter((v) => v != null);
        scales = {
            rpmMin: rpmValues.length ? Math.min(...rpmValues) : null,
            rpmMax: rpmValues.length ? Math.max(...rpmValues) : null,
            volumeMax: Math.max(0, ...Object.values(statesData).map((s) => s.volume ?? 0)),
        };
    }

    /* ---------------------------- styling --------------------------- */

    function zoneById(zoneId) {
        return zoneId != null ? zonesById[zoneId] : undefined;
    }

    function fillFor(feature) {
        const code = feature.properties.code;
        const state = statesData[code];

        if (mode === 'rpm') {
            return state && state.rpm_cents != null
                ? rpmColor(state.rpm_cents, scales.rpmMin, scales.rpmMax)
                : colors.noDataFill;
        }

        if (mode === 'volume') {
            return state && state.volume > 0
                ? volumeColor(state.volume, scales.volumeMax)
                : colors.noDataFill;
        }

        // zones mode — a state keeps its zone colour even without market data
        const zone = state ? zoneById(state.zone_id) : undefined;
        return zone ? (zone.color || FALLBACK_ZONE_COLOR) : colors.noDataFill;
    }

    function styleFeature(feature) {
        return {
            fillColor: fillFor(feature),
            weight: 1,
            color: colors.border,
            fillOpacity: mode === 'zones' ? 0.75 : 0.85,
        };
    }

    function restyleAll() {
        colors = themeColors();
        if (geoLayer) geoLayer.eachLayer((layer) => layer.setStyle(styleFeature(layer.feature)));
    }

    /* ---------------------------- tooltip --------------------------- */

    function tooltipHtml(feature) {
        const code = feature.properties.code;
        const zone = statesData[code] ? zoneById(statesData[code].zone_id) : undefined;
        return buildTooltipHtml({
            code,
            name: feature.properties.name,
            state: statesData[code],
            zoneName: zone ? zone.name : null,
        });
    }

    /* ---------------------------- click -> lanes -------------------- */

    function highlightLanesFor(code) {
        const table = document.getElementById('lanes-table');
        if (!table) return;

        let matches = 0;
        table.querySelectorAll('tbody tr').forEach((row) => {
            const firstCell = row.querySelector('td');
            if (firstCell && firstCell.textContent.trim().startsWith(`${code} `)) {
                matches += 1;
                row.classList.remove('us-map-row-flash');
                void row.offsetWidth; // restart the CSS animation
                row.classList.add('us-map-row-flash');
            }
        });

        table.closest('.surface-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });

        window.dispatchEvent(new CustomEvent('toast', {
            detail: {
                type: matches > 0 ? 'info' : 'warning',
                message: matches > 0
                    ? `${code} — highlighted ${matches} lane${matches === 1 ? '' : 's'} in the table below`
                    : `${code} — no lanes from this state on the current page`,
            },
        }));
    }

    /* ---------------------------- legend ---------------------------- */

    function legendTitle() {
        if (mode === 'rpm') return 'Avg rate / mile (outbound)';
        if (mode === 'volume') return 'Market load volume (outbound)';
        return 'Operating zones';
    }

    function renderLegend() {
        if (!legendEl) return;

        const title = `<div class="text-[10px] font-semibold uppercase tracking-wide text-ink-muted mb-1.5">${legendTitle()}</div>`;
        let body = '';

        if (mode === 'rpm') {
            body = scales.rpmMin == null
                ? '<div class="text-xs text-ink-subtle">No rate data yet — states stay grey.</div>'
                : `<div class="h-2 w-44 rounded-full" style="background:linear-gradient(to right, ${RPM_LOW}, ${RPM_MID}, ${RPM_HIGH})"></div>`
                  + `<div class="mt-1 flex w-44 justify-between text-[11px] tabular-nums text-ink-muted">`
                  + `<span>${centsToDollars(scales.rpmMin)}</span>`
                  + `<span>${scales.rpmMax > scales.rpmMin ? centsToDollars(scales.rpmMax) : ''}</span></div>`;
        } else if (mode === 'volume') {
            body = scales.volumeMax <= 0
                ? '<div class="text-xs text-ink-subtle">No volume data yet — import lane snapshots with a load_count / postings column.</div>'
                : `<div class="h-2 w-44 rounded-full" style="background:linear-gradient(to right, ${lerpColor(VOLUME_LOW, VOLUME_HIGH, 0)}, ${lerpColor(VOLUME_LOW, VOLUME_HIGH, 0.5)}, ${lerpColor(VOLUME_LOW, VOLUME_HIGH, 1)})"></div>`
                  + `<div class="mt-1 flex w-44 justify-between text-[11px] tabular-nums text-ink-muted"><span>0</span><span>${formatCount(scales.volumeMax)}</span></div>`;
        } else {
            const zones = Object.values(zonesById);
            body = zones.length === 0
                ? '<div class="text-xs text-ink-subtle">No zones configured — set them up in Settings → Zones.</div>'
                : zones.map((zone) => ''
                    + '<div class="flex items-center gap-1.5 py-0.5">'
                    + `<span class="inline-block h-3 w-3 rounded-sm" style="background:${zone.color || FALLBACK_ZONE_COLOR}"></span>`
                    + `<span class="text-xs text-ink">${zone.name}</span>`
                    + '</div>').join('');
        }

        legendEl.innerHTML = title + body;
    }

    /* ---------------------------- mode switching -------------------- */

    function setMode(next) {
        mode = next;
        modeButtons.forEach((button) => {
            const active = button.dataset.usMapMode === mode;
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
            button.classList.toggle('us-map-mode-active', active);
        });
        restyleAll();
        renderLegend();
    }

    modeButtons.forEach((button) => {
        button.addEventListener('click', () => setMode(button.dataset.usMapMode));
    });

    /* ---------------------------- theme switching ------------------- */

    const themeObserver = new MutationObserver(() => restyleAll());
    themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

    /* ---------------------------- geojson layer --------------------- */

    function addGeoLayer(geojson) {
        geoLayer = L.geoJSON(geojson, {
            style: styleFeature,
            onEachFeature: (feature, layer) => {
                const code = resolveStateCode(feature.properties);
                if (!code) return; // feature we can't key — skip interactions
                feature.properties.code = code;

                layer.bindTooltip(tooltipHtml(feature), {
                    sticky: true,
                    className: 'us-map-tooltip',
                    direction: 'top',
                    opacity: 1,
                });

                layer.on({
                    mouseover: () => {
                        layer.setStyle({ weight: 2.5, color: colors.borderStrong });
                        layer.bringToFront();
                    },
                    mouseout: () => geoLayer.resetStyle(layer),
                    click: () => highlightLanesFor(code),
                });
            },
        }).addTo(map);

        // Frame the lower 48; AK / HI / PR stay on the map at their true
        // positions — pan west or zoom out to reach them.
        const contiguous = L.latLngBounds([]);
        geoLayer.eachLayer((layer) => {
            if (!NON_CONTIGUOUS_CODES.includes(layer.feature.properties.code)) {
                contiguous.extend(layer.getBounds());
            }
        });
        if (contiguous.isValid()) map.fitBounds(contiguous, { padding: [10, 10] });
    }

    /* ---------------------------- boot ------------------------------ */

    (async () => {
        // Market numbers come from the app itself; shapes are already in the
        // bundle. If the data call fails the map still renders, all-grey.
        let dataResult = null;
        try {
            dataResult = await fetchJson(dataUrl());
        } catch {
            // Market data failed — still render the map, all states grey.
        }

        hideLoading();

        if (dataResult === null) {
            statesData = {};
            zonesById = {};
            showError('Market map data could not be loaded — showing an empty map. Reload to retry.');
        } else {
            statesData = dataResult?.states ?? {};
            zonesById = {};
            for (const zone of dataResult?.zones ?? []) {
                zonesById[zone.id] = zone;
            }
        }

        computeScales();
        addGeoLayer(US_STATES_GEOJSON);
        setMode('rpm');
    })();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initUsMap, { once: true });
} else {
    initUsMap();
}
