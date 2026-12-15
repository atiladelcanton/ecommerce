import { consentChanged } from './cookie-consent.js';

const publicPaths = new Set([
    '/', '/produtos', '/blog', '/carrinho', '/checkout', '/contato', '/quem-somos',
    '/politica-de-privacidade', '/politica-de-trocas-e-devolucoes', '/entrar', '/criar-conta',
]);
const registeredDocuments = new WeakSet();
const SAMPLE_MS = 1000;
const MAX_SAMPLE_GAP_MS = 2000;
const ACTIVITY_MS = 30_000;
const BANNER_DWELL_MS = 1000;
const MAX_BANNERS = 100;

function publicPath(path) {
    const normalized = path.replace(/\/$/, '') || '/';
    return publicPaths.has(normalized) || (normalized.length <= 200
        && /^\/(?:produto|blog)\/[a-z0-9]+(?:-[a-z0-9]+)*$/.test(normalized)) ? normalized : null;
}

function acquisitionFor(url, referrer) {
    const result = {};
    try {
        const source = new URL(referrer);
        if (['https:', 'http:'].includes(source.protocol) && source.hostname !== url.hostname
            && source.hostname.length <= 253 && /^[a-z0-9-]+(?:\.[a-z0-9-]+)+$/.test(source.hostname)) {
            result.referrer_domain = source.hostname;
        }
    } catch {
        // Direct entry or an invalid referrer.
    }
    for (const field of ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term']) {
        const values = url.searchParams.getAll(field);
        const value = values[0]?.trim();
        if (values.length === 1 && value && /^[\p{L}\p{N} _.-]{1,80}$/u.test(value)) result[field] = value;
    }
    return Object.keys(result).length ? result : undefined;
}

function positiveId(value) {
    const id = Number(value);
    return Number.isSafeInteger(id) && id > 0 ? id : undefined;
}

function itemProperties(element, key) {
    const product_id = positiveId(element?.dataset[key]);
    if (!product_id) return null;
    const category_id = positiveId(element.dataset.categoryId);
    const variant_id = positiveId(element.dataset.variantId);
    return { product_id, ...(category_id && { category_id }), ...(variant_id && { variant_id }) };
}

function setting(value, fallback, max) {
    return Math.min(positiveId(value) ?? fallback, max);
}

export function registerStoreAnalytics(consent) {
    if (registeredDocuments.has(document)) return;
    const config = document.querySelector('meta[name="store-analytics"]');
    if (!config || !consent || !window.crypto?.randomUUID) return;

    const { pathname, origin } = window.location;
    const path = publicPath(pathname);
    const endpoint = new URL(config.content, origin);
    const csrf = config.dataset.csrf;
    if (!path || !csrf || endpoint.origin !== origin || endpoint.search || endpoint.hash) return;

    registeredDocuments.add(document);
    const batchSize = setting(config.dataset.batchSize, 20, 20);
    const flushMs = setting(config.dataset.flushSeconds, 15, 300) * 1000;
    const heartbeatMs = setting(config.dataset.heartbeatSeconds, 60, 90) * 1000;
    // Without Web Locks, focus and visibility are the only cross-tab guard.
    const locks = window.navigator?.locks;
    let active;

    function start() {
        const lifecycle = new AbortController();
        const { signal } = lifecycle;
        const queue = [];
        let acquisition = acquisitionFor(new URL(window.location.href), document.referrer);
        let flushTimer;
        let request;
        let leaving = false;
        let retryAt = 0;
        let drainQueue = false;
        let flushRequested = false;

        const permitted = () => !signal.aborted && consent.has('analytics');

        function schedule(delay = flushMs) {
            if (flushTimer !== undefined || leaving || !permitted()) return;
            flushTimer = window.setTimeout(() => {
                flushTimer = undefined;
                void flush();
            }, delay);
        }

        async function flush() {
            if (!permitted() || leaving) return;
            if (request) {
                flushRequested = true;
                return;
            }
            if (!queue.length) {
                drainQueue = false;
                return;
            }
            const wait = retryAt - Date.now();
            if (wait > 0) {
                schedule(wait);
                return;
            }
            const due = flushRequested;
            flushRequested = false;
            window.clearTimeout(flushTimer);
            flushTimer = undefined;

            const batch = queue.splice(0, batchSize);
            request = new AbortController();
            const timeout = window.setTimeout(() => request?.abort(), 10_000);
            let retry = false;
            try {
                const response = await window.fetch(endpoint.href, {
                    method: 'POST',
                    credentials: 'same-origin',
                    redirect: 'error',
                    referrerPolicy: 'no-referrer',
                    keepalive: true,
                    signal: request.signal,
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify({ events: batch.map(({ event }) => event), acquisition }),
                });
                if (!permitted()) return;
                if (response.status === 204) acquisition = undefined;
                else if (response.status === 403) consent.suspendAnalytics();
                else retry = response.status === 429 || response.status >= 500;
            } catch {
                retry = true;
            } finally {
                window.clearTimeout(timeout);
                request = undefined;
            }

            if (!permitted() || leaving) return;
            // Preserve event IDs and order on ambiguous delivery; try each event at most three times.
            const failed = retry ? batch.filter((entry) => ++entry.attempts < 3) : [];
            if (failed.length) {
                drainQueue = false;
                queue.unshift(...failed);
                queue.length = Math.min(queue.length, batchSize * 3);
                const delay = 1000 * 2 ** (failed[0].attempts - 1);
                retryAt = Date.now() + delay;
                window.clearTimeout(flushTimer);
                flushTimer = undefined;
                schedule(delay);
            } else if (queue.length && (drainQueue || due || queue.length >= batchSize
                || document.visibilityState === 'hidden')) {
                void flush();
            } else if (queue.length) {
                drainQueue = false;
                schedule();
            } else {
                drainQueue = false;
            }
        }

        function record(name, properties = {}) {
            if (!permitted() || leaving || queue.length >= batchSize * 3) return;
            const id = window.crypto.randomUUID();
            queue.push({ event: { id, name, path, at: Date.now(), properties }, attempts: 0 });
            if (queue.length >= batchSize) {
                drainQueue = true;
                void flush();
            } else schedule();
            return id;
        }

        const pageViewId = record('page_view');
        const product = document.querySelector('[data-analytics-product]');
        const viewed = itemProperties(product, 'analyticsProduct');
        let variant = viewed?.variant_id;
        if (viewed) record('view_item', viewed);

        const list = document.querySelector('[data-analytics-list]');
        let category = positiveId(list?.dataset.analyticsList);
        const recordList = () => record('view_item_list', category ? { category_id: category } : {});
        if (list) recordList();
        if (path === '/carrinho') record('view_cart');
        if (path === '/checkout' && document.querySelector('[data-analytics-checkout]')) record('begin_checkout');

        const foreground = () => permitted() && !leaving
            && document.visibilityState === 'visible' && document.hasFocus();
        let sampling;
        let lastSample;
        let lastWall;
        let reportAt;
        let activeFrom = 0;
        let activeUntil = 0;
        let engagedMs = 0;
        let lockPending = false;
        let releaseLock;
        let lockSince = 0;

        function relinquishLock() {
            releaseLock?.();
            releaseLock = undefined;
        }

        function claimLock() {
            if (!locks || lockPending || releaseLock) return;
            lockPending = true;
            void locks.request('saba:analytics-engagement', { ifAvailable: true }, (lock) => {
                if (!lock || !foreground() || sampling === undefined || performance.now() >= activeUntil) return;
                lockSince = performance.now();
                return new Promise((resolve) => { releaseLock = resolve; });
            }).catch(() => {
                // Fail closed for engagement if the browser exposes locks but rejects the request.
            }).finally(() => { lockPending = false; });
        }

        function reportEngagement() {
            const ms = Math.min(heartbeatMs, Math.floor(engagedMs));
            if (ms > 0) {
                if (config.dataset.monitorEngagement !== '0') {
                    record('page_engagement', { page_view_id: pageViewId, engagement_time_ms: ms });
                }
                engagedMs -= ms;
            }
        }

        const bannerNodes = document.querySelectorAll('[data-analytics-banner]');
        const banners = new Map();
        for (let i = 0; i < Math.min(bannerNodes.length, MAX_BANNERS); i++) {
            const banner = bannerNodes[i];
            const id = positiveId(banner.dataset.analyticsBanner);
            if (id) banners.set(banner, id);
        }
        const seenBanners = new Set();
        const bannerSince = new Map();
        const bannerIsActive = (banner) => banner.isConnected && banner.getAttribute('aria-hidden') === 'false';

        function updateIntersections(entries) {
            if (!foreground() || sampling === undefined) return;
            for (const { target, intersectionRatio } of entries) {
                const id = banners.get(target);
                if (intersectionRatio < 0.5 || !bannerIsActive(target) || !id || seenBanners.has(id)) {
                    bannerSince.delete(target);
                } else if (!bannerSince.has(target)) bannerSince.set(target, performance.now());
            }
        }

        const intersections = typeof IntersectionObserver === 'function' && banners.size
            ? new IntersectionObserver(updateIntersections, { threshold: 0.5 }) : null;

        function observeBanner(banner) {
            if (!intersections) return;
            updateIntersections(intersections.takeRecords());
            bannerSince.delete(banner);
            intersections.unobserve(banner);
            const id = banners.get(banner);
            if (sampling !== undefined && foreground() && bannerIsActive(banner)
                && id && !seenBanners.has(id)) intersections.observe(banner);
        }

        function pauseSampling() {
            window.clearInterval(sampling);
            sampling = undefined;
            activeUntil = 0;
            relinquishLock();
            bannerSince.clear();
            intersections?.disconnect();
            intersections?.takeRecords();
            reportEngagement();
            engagedMs = 0;
        }

        function sampleGap(now, wall) {
            return now - lastSample > MAX_SAMPLE_GAP_MS || wall - lastWall > MAX_SAMPLE_GAP_MS;
        }

        function sample() {
            if (!foreground()) {
                pauseSampling();
                return;
            }
            const now = performance.now();
            const wall = Date.now();
            if (intersections) updateIntersections(intersections.takeRecords());
            // Drop stalled intervals rather than converting a frozen or sleeping tab into engagement.
            if (sampleGap(now, wall)) {
                activeUntil = 0;
                for (const banner of bannerSince.keys()) bannerSince.set(banner, now);
            } else if (pageViewId && (!locks || releaseLock)) {
                engagedMs += Math.max(0, Math.min(now, activeUntil) - Math.max(lastSample, activeFrom, lockSince));
            }
            lastSample = now;
            lastWall = wall;
            if (now >= reportAt) {
                reportEngagement();
                reportAt = now + heartbeatMs;
            }
            if (now >= activeUntil) relinquishLock();
            else claimLock();

            for (const [banner, since] of bannerSince) {
                const banner_id = banners.get(banner);
                if (!bannerIsActive(banner) || seenBanners.has(banner_id)) bannerSince.delete(banner);
                else if (now - since >= BANNER_DWELL_MS && record('view_banner', { banner_id })) {
                    seenBanners.add(banner_id);
                    bannerSince.delete(banner);
                    intersections.unobserve(banner);
                }
            }
        }

        function resumeSampling() {
            if (!foreground() || sampling !== undefined) return;
            lastSample = performance.now();
            lastWall = Date.now();
            reportAt = lastSample + heartbeatMs;
            sampling = window.setInterval(sample, SAMPLE_MS);
            if (intersections) for (const banner of banners.keys()) observeBanner(banner);
        }

        function activity(event) {
            if (event.isTrusted !== true || !foreground() || sampling === undefined) return;
            const now = performance.now();
            if (sampleGap(now, Date.now())) sample();
            if (now >= activeUntil) {
                activeFrom = now;
                reportAt = Math.max(reportAt, now + heartbeatMs);
            }
            activeUntil = now + ACTIVITY_MS;
            claimLock();
        }

        // Observe only resolved Livewire state and the active carousel slide, not raw clicks or form fields.
        const mutations = new MutationObserver((entries) => {
            for (const { target } of entries) {
                if (target === product) {
                    const next = positiveId(product.dataset.variantId);
                    if (viewed && next && next !== variant) record('select_variant', { product_id: viewed.product_id, variant_id: next });
                    variant = next;
                } else if (target === list) {
                    const next = positiveId(list.dataset.analyticsList);
                    if (next !== category) {
                        category = next;
                        recordList();
                    }
                } else observeBanner(target);
            }
        });
        if (product) mutations.observe(product, { attributeFilter: ['data-variant-id'] });
        if (list) mutations.observe(list, { attributeFilter: ['data-analytics-list'] });
        if (intersections) for (const banner of banners.keys()) mutations.observe(banner, { attributeFilter: ['aria-hidden'] });

        function click(event) {
            if (event.defaultPrevented || (event.type === 'auxclick' && event.button !== 1)) return;
            const link = event.target.closest?.('a[href]');
            if (!link || link.getAttribute('aria-disabled') === 'true') return;

            const item = itemProperties(link, 'analyticsItem');
            if (item) record('select_item', item);
            const banner = link.closest('[data-analytics-banner][aria-hidden="false"]');
            const banner_id = positiveId(banner?.dataset.analyticsBanner);
            if (banner_id) record('banner_click', { banner_id });
            if (link.getAttribute('href')?.startsWith('https://wa.me/')) {
                const product_id = link.hasAttribute('data-analytics-product-whatsapp') ? viewed?.product_id : undefined;
                record('whatsapp_click', product_id ? { product_id, context: 'product' } : { context: 'store' });
            }
        }

        document.addEventListener('click', click, { signal });
        document.addEventListener('auxclick', click, { signal });
        // Wheel, touch and key input cover user scrolling without treating scripted scroll events as activity.
        for (const type of ['pointerdown', 'pointermove', 'keydown', 'wheel', 'touchmove']) {
            document.addEventListener(type, activity, { signal, capture: true, passive: true });
        }
        window.addEventListener('focus', resumeSampling, { signal });
        window.addEventListener('blur', pauseSampling, { signal });
        document.addEventListener('freeze', pauseSampling, { signal });
        document.addEventListener('resume', resumeSampling, { signal });
        document.addEventListener('visibilitychange', () => {
            if (foreground()) resumeSampling();
            else {
                pauseSampling();
                void flush();
            }
        }, { signal });
        window.addEventListener('pagehide', () => {
            pauseSampling();
            void flush();
            leaving = true;
            window.clearTimeout(flushTimer);
        }, { signal });
        resumeSampling();

        return () => {
            lifecycle.abort();
            request?.abort();
            queue.length = 0;
            acquisition = undefined;
            window.clearTimeout(flushTimer);
            pauseSampling();
            mutations.disconnect();
        };
    }

    function sync() {
        if (consent.has('analytics')) active ??= start();
        else {
            active?.();
            active = undefined;
        }
    }

    document.addEventListener(consentChanged, sync);
    sync();
}
