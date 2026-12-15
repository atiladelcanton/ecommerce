import assert from 'node:assert/strict';
import { randomUUID } from 'node:crypto';
import { test } from 'node:test';
import { registerCookieConsent } from '../../resources/js/cookie-consent.js';
import { registerStoreAnalytics } from '../../resources/js/store-analytics.js';

function browser(t, {
    accepted = [], path = '/produtos', enabled = true, nodes = {}, banners = [], batchSize = '8', locks,
} = {}) {
    let now = 1_800_000_000_000;
    let focused = true;
    let timerId = 0;
    const timers = new Map();
    const storage = new Map();
    const requests = [];
    const consentRequests = [];
    const responses = [];
    const document = new EventTarget();
    const window = new EventTarget();
    const form = new EventTarget();
    const panel = {
        dataset: { cookieAccepted: JSON.stringify(accepted), cookieAnalyticsOption: '' },
        querySelector: (selector) => selector === '[data-cookie-consent-form]' ? form : null,
    };
    form.querySelector = () => ({ value: 'csrf' });
    form.querySelectorAll = () => [];
    form.getAttribute = () => '/cookies/consentimento';
    const selectors = {
        '[data-cookie-consent]': panel,
        'meta[name="store-analytics"]': enabled ? {
            content: '/analytics/coleta', dataset: { csrf: 'csrf', flushSeconds: '5', heartbeatSeconds: '2', batchSize },
        } : null,
        ...nodes,
    };
    Object.assign(document, {
        visibilityState: 'visible', referrer: 'https://example.org/private?token=secret',
        hasFocus: () => focused,
        querySelector: (selector) => selectors[selector],
        querySelectorAll: (selector) => selector === '[data-analytics-banner]' ? banners : [],
    });
    Object.assign(window, {
        crypto: { randomUUID }, location: new URL(`https://store.test${path}`),
        navigator: { locks },
        localStorage: {
            getItem: (key) => storage.get(key), setItem: (key, value) => storage.set(key, value),
            removeItem: (key) => storage.delete(key),
        },
        fetch: async (url, options) => {
            if (url === '/cookies/consentimento') return new Promise((resolve) => consentRequests.push(resolve));
            requests.push({ url, options, body: JSON.parse(options.body) });
            const response = responses.shift();
            if (response instanceof Error) throw response;
            return response ?? { status: 204 };
        },
        setTimeout(fn, delay) {
            const id = ++timerId;
            timers.set(id, { fn, at: now + delay });
            return id;
        },
        setInterval(fn, delay) {
            const id = ++timerId;
            timers.set(id, { fn, at: now + delay, interval: delay });
            return id;
        },
        clearTimeout: (id) => timers.delete(id),
        clearInterval: (id) => timers.delete(id),
    });
    let mutations, intersections;
    const observed = new Set();
    const globals = {
        document, window,
        MutationObserver: class {
            constructor(callback) { mutations = callback; }
            observe() {}
            disconnect() {}
        },
        IntersectionObserver: class {
            constructor(callback) { intersections = callback; }
            observe(target) { observed.add(target); }
            unobserve(target) { observed.delete(target); }
            disconnect() { observed.clear(); }
            takeRecords() { return []; }
        },
        FormData: class {
            append() {}
            getAll() { return form.categories ?? []; }
        },
    };
    for (const [key, value] of Object.entries(globals)) {
        const original = Object.getOwnPropertyDescriptor(globalThis, key);
        Object.defineProperty(globalThis, key, { configurable: true, value });
        t.after(() => original ? Object.defineProperty(globalThis, key, original) : delete globalThis[key]);
    }
    t.mock.method(Date, 'now', () => now);
    t.mock.method(performance, 'now', () => now - 1_800_000_000_000);
    const settled = () => new Promise((resolve) => setImmediate(resolve));
    const consent = registerCookieConsent();
    registerStoreAnalytics(consent);

    function dispatch(target, name, properties = {}) {
        target.dispatchEvent(Object.assign(new Event(name, { cancelable: true }), properties));
    }

    return {
        consent, requests, responses, consentRequests, storage, settled, observed,
        mutate: (target) => mutations([{ target }]),
        intersect(target, intersectionRatio) {
            if (observed.has(target)) intersections([{ target, intersectionRatio }]);
        },
        register: () => registerStoreAnalytics(consent),
        activity(type, trusted = true) {
            const event = new Event(type);
            Object.defineProperty(event, 'isTrusted', { value: trusted });
            document.dispatchEvent(event);
        },
        focus(state) {
            focused = state;
            dispatch(window, state ? 'focus' : 'blur');
        },
        stall: (ms) => { now += ms; },
        click(link) {
            Object.defineProperty(link, 'target', { value: { closest: () => link.link } });
            document.dispatchEvent(link);
        },
        submit: (value) => dispatch(form, 'submit', { submitter: { name: 'action', value } }),
        visibility(state) {
            document.visibilityState = state;
            dispatch(document, 'visibilitychange');
        },
        pagehide: () => dispatch(window, 'pagehide'),
        restore: () => dispatch(window, 'pageshow', { persisted: true }),
        revokeFromAnotherTab: () => dispatch(window, 'storage', { key: 'saba:analytics-opt-out', newValue: '1' }),
        async advance(ms) {
            const end = now + ms;
            while (true) {
                const [id, timer] = [...timers].sort((a, b) => a[1].at - b[1].at)[0] ?? [];
                if (!timer || timer.at > end) break;
                now = Math.max(now, timer.at);
                if (timer.interval) timer.at = now + timer.interval;
                else timers.delete(id);
                timer.fn();
                await settled();
            }
            now = end;
        },
    };
}

const ok = (accepted) => ({ ok: true, json: async () => ({ preferences: { accepted } }) });
const names = (request) => request.body.events.map(({ name }) => name);
const events = (b, name) => b.requests.flatMap(({ body }) => body.events.filter((event) => event.name === name));

test('waits for explicit opt-in, then sends only path, resolved category, and allowlisted acquisition', async (t) => {
    const list = { dataset: { analyticsList: '14' } };
    const b = browser(t, {
        path: '/produtos?categoria=camisas&token=secret&busca=cpf&utm_source=Newsletter&utm_term=a%40mail.test',
        nodes: { '[data-analytics-list]': list },
    });
    await b.advance(5000);
    b.submit('accept_optional');
    await b.advance(5000);
    assert.equal(b.requests.length, 0);
    b.consentRequests[0](ok(['analytics']));
    await b.settled();
    list.dataset.analyticsList = '22';
    b.mutate(list);
    await b.advance(5000);

    const [request] = b.requests;
    assert.equal(request.options.keepalive, true);
    assert.equal(request.options.referrerPolicy, 'no-referrer');
    assert.equal(request.options.headers['X-CSRF-TOKEN'], 'csrf');
    assert.deepEqual(request.body.acquisition, { referrer_domain: 'example.org', utm_source: 'Newsletter' });
    const [view, listView, changedList] = request.body.events;
    assert.deepEqual(names(request), ['page_view', 'view_item_list', 'view_item_list']);
    assert.match(view.id, /^[a-f\d-]{36}$/);
    assert.equal(view.at, 1_800_000_010_000);
    assert.ok(request.body.events.every((event) => event.path === '/produtos'));
    assert.deepEqual(view.properties, {});
    assert.deepEqual(listView.properties, { category_id: 14 });
    assert.deepEqual(changedList.properties, { category_id: 22 });
});

test('counts only changed, resolved variants and records interaction IDs without WhatsApp content', async (t) => {
    const product = { dataset: { analyticsProduct: '5', variantId: '10', categoryId: '3' } };
    const b = browser(t, { accepted: ['analytics'], path: '/produto/mesa', nodes: { '[data-analytics-product]': product } });
    b.mutate(product);
    product.dataset.variantId = '';
    b.mutate(product);
    product.dataset.variantId = '11';
    b.mutate(product);
    b.mutate(product);
    const click = new Event('click');
    click.link = {
        dataset: {}, closest: () => null, hasAttribute: () => true,
        getAttribute: (name) => name === 'href' ? 'https://wa.me/5512345678?text=private' : null,
    };
    b.click(click);
    b.pagehide();
    const [request] = b.requests;
    assert.deepEqual(names(request), ['page_view', 'view_item', 'select_variant', 'whatsapp_click']);
    assert.deepEqual(request.body.events.slice(1).map(({ properties }) => properties), [
        { product_id: 5, category_id: 3, variant_id: 10 }, { product_id: 5, variant_id: 11 }, { product_id: 5, context: 'product' },
    ]);
});

test('requires uninterrupted banner dwell and deduplicates impressions by ID', async (t) => {
    let hidden = 'true';
    const banner = { isConnected: true, dataset: { analyticsBanner: '55' }, getAttribute: () => hidden };
    const duplicate = { ...banner, getAttribute: () => 'false' };
    const b = browser(t, { accepted: ['analytics'], path: '/', banners: [banner, duplicate] });
    b.intersect(banner, 1);
    hidden = 'false';
    b.mutate(banner);
    b.intersect(banner, 0.5);
    await b.advance(800);
    b.intersect(banner, 0.4);
    await b.advance(200);
    b.intersect(banner, 1);
    await b.advance(800);
    b.focus(false);
    await b.advance(3200);
    assert.deepEqual(names(b.requests[0]), ['page_view']);
    b.focus(true);
    b.intersect(banner, 0.5);
    b.intersect(duplicate, 1);
    await b.advance(1000);
    const click = new Event('click');
    click.link = { dataset: {}, closest: () => banner, getAttribute: () => '/produtos' };
    b.click(click);
    b.pagehide();
    assert.deepEqual(names(b.requests[1]), ['view_banner', 'banner_click']);
    assert.deepEqual(b.requests[1].body.events.map(({ properties }) => properties), [{ banner_id: 55 }, { banner_id: 55 }]);
});

test('aggregates only recent trusted input in a focused, visible tab and registers once', async (t) => {
    const b = browser(t, { accepted: ['analytics'] });
    b.register();
    b.activity('keydown', false);
    b.activity('scroll'); // Programmatic scrolling can produce trusted DOM scroll notifications.
    await b.advance(5000);
    assert.deepEqual(names(b.requests[0]), ['page_view']);

    b.focus(false);
    b.activity('pointerdown');
    await b.advance(5000);
    b.focus(true);
    b.visibility('hidden');
    b.activity('wheel');
    await b.advance(5000);
    b.visibility('visible');
    await b.advance(5000);
    assert.equal(b.requests.length, 1);

    const page_view_id = b.requests[0].body.events[0].id;
    for (const type of ['pointermove', 'keydown', 'wheel']) {
        b.activity(type);
        await b.advance(1000);
    }
    b.focus(false);
    b.focus(true);
    await b.advance(5000);
    assert.deepEqual(events(b, 'page_engagement').map(({ properties }) => properties), [
        { page_view_id, engagement_time_ms: 2000 }, { page_view_id, engagement_time_ms: 1000 },
    ]);
    b.activity('keydown');
    await b.advance(45_000);
    assert.equal(events(b, 'page_engagement').reduce((sum, e) => sum + e.properties.engagement_time_ms, 0), 33_000);
    assert.ok(b.requests.every((request) => names(request).every((name) => ['page_view', 'page_engagement'].includes(name))));
});

test('does not backfill engagement or banner dwell when timers stall', async (t) => {
    const banner = { isConnected: true, dataset: { analyticsBanner: '55' }, getAttribute: () => 'false' };
    const b = browser(t, { accepted: ['analytics'], banners: [banner] });
    b.activity('pointerdown');
    b.intersect(banner, 1);
    b.stall(60_000);
    await b.advance(0);
    b.intersect(banner, 0);
    await b.advance(5000);
    assert.deepEqual(b.requests.flatMap(names), ['page_view']);
    b.activity('wheel');
    await b.advance(1000);
    b.pagehide();
    assert.deepEqual(events(b, 'page_engagement').map(({ properties }) => properties.engagement_time_ms), [1000]);
});

test('engagement requires the origin lock when supported and releases it on blur', async (t) => {
    let taken = true;
    const b = browser(t, { accepted: ['analytics'], locks: {
        async request(name, options, callback) {
            assert.equal(name, 'saba:analytics-engagement');
            assert.equal(options.ifAvailable, true);
            if (taken) return callback(null);
            taken = true;
            await callback({ name });
            taken = false;
        },
    } });
    b.activity('keydown');
    await b.advance(5000);
    assert.deepEqual(b.requests.flatMap(names), ['page_view']);
    taken = false;
    await b.advance(3000);
    assert.equal(taken, true);
    b.focus(false);
    await b.settled();
    assert.equal(taken, false);
    b.pagehide();
    assert.deepEqual(events(b, 'page_engagement').map(({ properties }) => properties.engagement_time_ms), [2000]);
});

test('retries network errors with stable IDs and stops on 403', async (t) => {
    const b = browser(t, { accepted: ['analytics'] });
    b.responses.push(new Error('network'), { status: 500 }, { status: 403 });
    await b.advance(8000);
    assert.equal(b.requests.length, 3);
    assert.equal(new Set(b.requests.map(({ body }) => body.events[0].id)).size, 1);
    assert.equal(b.consent.has('analytics'), false);
    await b.advance(10000);
    assert.equal(b.requests.length, 3);
});

test('drops a failed batch after three attempts', async (t) => {
    const b = browser(t, { accepted: ['analytics'] });
    b.responses.push(new Error('network'), new Error('network'), new Error('network'));
    await b.advance(20000);
    const originalId = b.requests[0].body.events[0].id;
    assert.equal(b.requests.filter(({ body }) => body.events.some(({ id }) => id === originalId)).length, 3);
});

test('drops queued events immediately on failed opt-out and never restores on BFCache or cross-tab revocation', async (t) => {
    const b = browser(t, { accepted: ['analytics'] });
    b.submit('reject_optional');
    assert.equal(b.consent.has('analytics'), false);
    assert.deepEqual([...b.storage.values()], ['1']);
    b.consentRequests[0]({ ok: false });
    await b.settled();
    b.visibility('hidden');
    assert.equal(b.requests.length, 0);

    b.submit('accept_optional');
    b.revokeFromAnotherTab();
    b.consentRequests[1](ok(['analytics']));
    await b.settled();
    assert.equal(b.consent.has('analytics'), false);

    b.submit('accept_optional');
    b.consentRequests[2](ok(['analytics']));
    await b.settled();
    assert.equal(b.consent.has('analytics'), true);
    assert.equal(b.storage.size, 0);
    b.restore();
    assert.equal(b.consent.has('analytics'), false);
    await b.advance(5000);
    assert.equal(b.requests.length, 0);
});

test('matches the backend public path and slug allowlist', async (t) => {
    for (const [path, allowed] of [
        ['/produto/mesa-2', true], ['/blog/guia-de-compra', true], ['/blog', true],
        ['/categoria/mesas', false], ['/produto/mesa_2', false], ['/blog/Guia', false],
        ['/pedido/abc/pagamento?token=secret', false], [`/blog/${'a'.repeat(195)}`, false],
    ]) {
        await t.test(path, (t) => {
            const b = browser(t, { accepted: ['analytics'], path });
            b.pagehide();
            assert.deepEqual(events(b, 'page_view').map((event) => event.path), allowed ? [path] : []);
        });
    }
});

test('bounds banner registration and never sends more than 20 events in a batch', async (t) => {
    const banners = Array.from({ length: 105 }, (_, index) => ({
        isConnected: true, dataset: { analyticsBanner: String(index + 1) }, getAttribute: () => 'false',
    }));
    const b = browser(t, { accepted: ['analytics'], batchSize: '50', banners });
    b.register();
    assert.equal(b.observed.size, 100);
    for (let i = 0; i < 45; i++) {
        const click = new Event('click');
        click.link = { dataset: { analyticsItem: '9' }, getAttribute: () => '/produto/mesa', closest: () => null };
        b.click(click);
    }
    await b.advance(5000);
    assert.deepEqual(b.requests.map(({ body }) => body.events.length), [20, 20, 6]);
});
