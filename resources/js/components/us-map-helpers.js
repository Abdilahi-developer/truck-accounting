/**
 * Pure helpers for the US choropleth map (see us-map.js for the Leaflet wiring).
 *
 * This module has ZERO imports on purpose: no Leaflet, no DOM. That keeps every
 * function unit-testable in plain Node (`node --test tests/js/`), which is how
 * the project verifies the colour maths and the state-code mapping.
 */

/** Full state name -> USPS two-letter code. Covers the 50 states + DC + PR. */
export const NAME_TO_CODE = Object.freeze({
    Alabama: 'AL', Alaska: 'AK', Arizona: 'AZ', Arkansas: 'AR', California: 'CA',
    Colorado: 'CO', Connecticut: 'CT', Delaware: 'DE', Florida: 'FL', Georgia: 'GA',
    Hawaii: 'HI', Idaho: 'ID', Illinois: 'IL', Indiana: 'IN', Iowa: 'IA',
    Kansas: 'KS', Kentucky: 'KY', Louisiana: 'LA', Maine: 'ME', Maryland: 'MD',
    Massachusetts: 'MA', Michigan: 'MI', Minnesota: 'MN', Mississippi: 'MS', Missouri: 'MO',
    Montana: 'MT', Nebraska: 'NE', Nevada: 'NV', 'New Hampshire': 'NH', 'New Jersey': 'NJ',
    'New Mexico': 'NM', 'New York': 'NY', 'North Carolina': 'NC', 'North Dakota': 'ND', Ohio: 'OH',
    Oklahoma: 'OK', Oregon: 'OR', Pennsylvania: 'PA', 'Rhode Island': 'RI', 'South Carolina': 'SC',
    'South Dakota': 'SD', Tennessee: 'TN', Texas: 'TX', Utah: 'UT', Vermont: 'VT',
    Virginia: 'VA', Washington: 'WA', 'West Virginia': 'WV', Wisconsin: 'WI', Wyoming: 'WY',
    'District of Columbia': 'DC', 'Puerto Rico': 'PR',
});

/** AK/HI/PR sit far from the lower 48 — excluded when fitting the initial view. */
export const NON_CONTIGUOUS_CODES = Object.freeze(['AK', 'HI', 'PR']);

/** Rate-per-mile scale: low (red) -> mid (amber) -> high (green). */
export const RPM_LOW = '#f87171';
export const RPM_MID = '#fbbf24';
export const RPM_HIGH = '#4ade80';

/** Volume scale: light indigo -> deep indigo (single-hue intensity). */
export const VOLUME_LOW = '#c7d2fe';
export const VOLUME_HIGH = '#4338ca';

/** Swatch used when a zone has no colour set. */
export const FALLBACK_ZONE_COLOR = '#94a3b8';

/**
 * Resolve the two-letter state code for a GeoJSON feature.
 * Handles sources that ship `code`, full `name`s, or bare two-letter names.
 */
export function resolveStateCode(props) {
    if (!props) return null;
    if (typeof props.code === 'string' && /^[A-Z]{2}$/.test(props.code)) return props.code;
    const name = typeof props.name === 'string' ? props.name : (typeof props.NAME === 'string' ? props.NAME : null);
    if (!name) return null;
    if (NAME_TO_CODE[name]) return NAME_TO_CODE[name];
    if (/^[A-Z]{2}$/.test(name)) return name;
    return null;
}

export function clamp01(value) {
    return Math.min(1, Math.max(0, value));
}

function hexToRgb(hex) {
    const clean = hex.replace('#', '');
    return [
        parseInt(clean.slice(0, 2), 16),
        parseInt(clean.slice(2, 4), 16),
        parseInt(clean.slice(4, 6), 16),
    ];
}

function rgbToHex([r, g, b]) {
    const part = (n) => Math.round(n).toString(16).padStart(2, '0');
    return `#${part(r)}${part(g)}${part(b)}`;
}

/** Linear interpolation between two hex colours. `t` outside 0..1 is clamped. */
export function lerpColor(fromHex, toHex, t) {
    const f = hexToRgb(fromHex);
    const to = hexToRgb(toHex);
    const k = clamp01(t);
    return rgbToHex([
        f[0] + (to[0] - f[0]) * k,
        f[1] + (to[1] - f[1]) * k,
        f[2] + (to[2] - f[2]) * k,
    ]);
}

/**
 * Colour for a state's average rate per mile (integer cents).
 * Returns null when the state has no rate data — the caller paints it grey.
 */
export function rpmColor(cents, min, max) {
    if (cents == null || !Number.isFinite(cents)) return null;
    if (!Number.isFinite(min) || !Number.isFinite(max) || max <= min) return RPM_MID;
    const t = clamp01((cents - min) / (max - min));
    return t < 0.5
        ? lerpColor(RPM_LOW, RPM_MID, t / 0.5)
        : lerpColor(RPM_MID, RPM_HIGH, (t - 0.5) / 0.5);
}

/**
 * Colour for a state's outbound market volume (load postings + own loads).
 * A 0.6 power curve keeps low-volume states visible on the ramp.
 * Returns null when the state has no volume — the caller paints it grey.
 */
export function volumeColor(volume, max) {
    if (!Number.isFinite(volume) || volume <= 0) return null;
    if (!Number.isFinite(max) || max <= 0) return null;
    const t = clamp01(volume / max);
    return lerpColor(VOLUME_LOW, VOLUME_HIGH, Math.pow(t, 0.6));
}

/** Integer cents -> "$2.87". Returns null for null/undefined input. */
export function centsToDollars(cents, decimals = 2) {
    if (cents == null || !Number.isFinite(cents)) return null;
    return '$' + (cents / 100).toLocaleString('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    });
}

export function formatCount(value) {
    const n = Number(value ?? 0);
    return Number.isFinite(n) ? n.toLocaleString('en-US') : '0';
}

/** 0.25 -> "0.25", null -> "—" (matches the Market page's ratio column). */
export function formatRatio(ratio) {
    if (ratio == null || !Number.isFinite(ratio)) return '—';
    return ratio.toFixed(2);
}

/** True when the state carries any market/load signal worth colouring. */
export function hasMarketData(state) {
    if (!state) return false;
    return state.rpm_cents != null || state.volume > 0 || state.inbound > 0 || state.outbound > 0;
}

/**
 * Tooltip body for one state. `zoneName` is looked up by the caller
 * (null when the state is unassigned or zones are not configured).
 */
export function buildTooltipHtml({ code, name, state, zoneName }) {
    const title = name && name !== code ? `${code} · ${name}` : code;

    if (!hasMarketData(state)) {
        return `<div class="font-semibold">${title}</div><div>No data yet</div>`
            + (state && state.zone_id != null ? `<div>Zone: ${zoneName ?? 'unassigned'}</div>` : '');
    }

    const rpmText = state.rpm_cents != null ? `${centsToDollars(state.rpm_cents)}/mi` : '—';
    const ratioText = state.ratio != null ? `${formatCount(state.inbound)} / ${formatCount(state.outbound)} (${formatRatio(state.ratio)})` : '—';
    const zoneText = state.zone_id != null ? (zoneName ?? 'unassigned') : 'unassigned';

    return ''
        + `<div class="font-semibold">${title}</div>`
        + `<div>Rate / mile: ${rpmText}</div>`
        + `<div>Market volume out: ${formatCount(state.volume)}</div>`
        + `<div>My In / Out: ${ratioText}</div>`
        + `<div>Zone: ${zoneText}</div>`;
}
