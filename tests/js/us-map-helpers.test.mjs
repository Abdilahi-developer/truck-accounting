/**
 * Node tests for the pure US-map helpers.
 *
 * Run inside the app container:
 *   docker compose exec laravel.test node --test tests/js/us-map-helpers.test.mjs
 *
 * Uses only node:test + node:assert — no dependencies to install.
 */
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

import {
    NAME_TO_CODE,
    NON_CONTIGUOUS_CODES,
    RPM_HIGH,
    RPM_LOW,
    RPM_MID,
    VOLUME_HIGH,
    VOLUME_LOW,
    buildTooltipHtml,
    centsToDollars,
    formatCount,
    formatRatio,
    hasMarketData,
    lerpColor,
    resolveStateCode,
    rpmColor,
    volumeColor,
} from '../../resources/js/components/us-map-helpers.js';

test('NAME_TO_CODE covers the 50 states + DC + PR', () => {
    assert.equal(Object.keys(NAME_TO_CODE).length, 52);
    for (const code of Object.values(NAME_TO_CODE)) {
        assert.match(code, /^[A-Z]{2}$/);
    }
    assert.equal(NAME_TO_CODE['District of Columbia'], 'DC');
    assert.equal(NAME_TO_CODE['Puerto Rico'], 'PR');
});

test('the shipped GeoJSON resolves to 52 unique state codes', () => {
    const geoPath = fileURLToPath(new URL('../../public/data/us-states.json', import.meta.url));
    const geojson = JSON.parse(readFileSync(geoPath, 'utf8'));

    assert.equal(geojson.features.length, 52);

    const codes = geojson.features.map((feature) => resolveStateCode(feature.properties));
    for (const code of codes) {
        assert.ok(code, `a GeoJSON feature did not resolve to a state code (got ${code})`);
    }
    assert.equal(new Set(codes).size, 52);

    // Every shipped feature already carries its two-letter code property.
    for (const feature of geojson.features) {
        assert.match(feature.properties.code, /^[A-Z]{2}$/);
    }
});

test('resolveStateCode accepts code, full name and bare two-letter name', () => {
    assert.equal(resolveStateCode({ code: 'TX' }), 'TX');
    assert.equal(resolveStateCode({ name: 'Texas' }), 'TX');
    assert.equal(resolveStateCode({ name: 'TX' }), 'TX');
    assert.equal(resolveStateCode({ NAME: 'New Hampshire' }), 'NH');
    assert.equal(resolveStateCode({}), null);
    assert.equal(resolveStateCode(null), null);
    assert.equal(resolveStateCode({ name: 'Atlantis' }), null);
});

test('NON_CONTIGUOUS_CODES excludes exactly AK, HI and PR', () => {
    assert.deepEqual([...NON_CONTIGUOUS_CODES].sort(), ['AK', 'HI', 'PR']);
});

test('lerpColor interpolates linearly and clamps', () => {
    assert.equal(lerpColor('#000000', '#ffffff', 0.5), '#808080');
    assert.equal(lerpColor('#000000', '#ffffff', 0), '#000000');
    assert.equal(lerpColor('#000000', '#ffffff', 1), '#ffffff');
    assert.equal(lerpColor('#000000', '#ffffff', 2), '#ffffff');
    assert.equal(lerpColor('#000000', '#ffffff', -1), '#000000');
});

test('rpmColor maps the range red -> amber -> green and nulls for no data', () => {
    assert.equal(rpmColor(null, 150, 350), null);
    assert.equal(rpmColor(150, 150, 350), RPM_LOW);
    assert.equal(rpmColor(350, 150, 350), RPM_HIGH);
    assert.equal(rpmColor(250, 150, 350), RPM_MID);
    // Degenerate range -> single mid colour, never a division error.
    assert.equal(rpmColor(250, 250, 250), RPM_MID);
    // Below/above the range is clamped to the ends.
    assert.equal(rpmColor(100, 150, 350), RPM_LOW);
    assert.equal(rpmColor(400, 150, 350), RPM_HIGH);
});

test('volumeColor is null without data and deep indigo at the max', () => {
    assert.equal(volumeColor(0, 500), null);
    assert.equal(volumeColor(10, 0), null);
    assert.equal(volumeColor(500, 500), VOLUME_HIGH);
    // Low volume stays light but visible.
    const low = volumeColor(25, 500);
    assert.notEqual(low, null);
    assert.notEqual(low, VOLUME_LOW);
    assert.notEqual(low, VOLUME_HIGH);
});

test('money and count formatters', () => {
    assert.equal(centsToDollars(275), '$2.75');
    assert.equal(centsToDollars(123456), '$1,234.56');
    assert.equal(centsToDollars(null), null);
    assert.equal(formatCount(1450), '1,450');
    assert.equal(formatCount(0), '0');
    assert.equal(formatRatio(0.25), '0.25');
    assert.equal(formatRatio(null), '—');
});

test('hasMarketData distinguishes data states from zone-only states', () => {
    assert.equal(hasMarketData(null), false);
    assert.equal(hasMarketData({ rpm_cents: null, volume: 0, inbound: 0, outbound: 0 }), false);
    assert.equal(hasMarketData({ rpm_cents: 275, volume: 0, inbound: 0, outbound: 0 }), true);
    assert.equal(hasMarketData({ rpm_cents: null, volume: 0, inbound: 3, outbound: 0 }), true);
});

test('buildTooltipHtml renders data and no-data variants', () => {
    const withData = buildTooltipHtml({
        code: 'TX',
        name: 'Texas',
        state: { rpm_cents: 275, volume: 1450, inbound: 1, outbound: 4, ratio: 0.25, zone_id: 4 },
        zoneName: 'Southwest',
    });
    assert.match(withData, /TX · Texas/);
    assert.match(withData, /\$2\.75\/mi/);
    assert.match(withData, /1,450/);
    assert.match(withData, /1 \/ 4 \(0\.25\)/);
    assert.match(withData, /Zone: Southwest/);

    const noData = buildTooltipHtml({ code: 'NV', name: 'Nevada', state: null, zoneName: null });
    assert.match(noData, /No data yet/);

    const zoneOnly = buildTooltipHtml({
        code: 'NV',
        name: 'Nevada',
        state: { rpm_cents: null, volume: 0, inbound: 0, outbound: 0, ratio: null, zone_id: 5 },
        zoneName: 'West',
    });
    assert.match(zoneOnly, /No data yet/);
    assert.match(zoneOnly, /Zone: West/);
});
