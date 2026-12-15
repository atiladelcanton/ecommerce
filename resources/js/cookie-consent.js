export const consentChanged = 'saba:consent-changed';
const analyticsBlockKey = 'saba:analytics-opt-out';

function syncAnalyticsBlock(blocked) {
    try {
        if (blocked === true) window.localStorage.setItem(analyticsBlockKey, '1');
        if (blocked === false) window.localStorage.removeItem(analyticsBlockKey);
        return window.localStorage.getItem(analyticsBlockKey) === '1';
    } catch {
        // Consent still works in the current document when storage is unavailable.
        return false;
    }
}

function activateConsentScripts(categories) {
    document.querySelectorAll('script[type="text/plain"][data-consent-category]').forEach((source) => {
        if (source.dataset.consentLoaded === 'true') return;
        if (!categories.includes(source.dataset.consentCategory)) return;

        const script = document.createElement('script');
        for (const attribute of source.attributes) {
            if (!['type', 'data-consent-category', 'data-consent-loaded'].includes(attribute.name)) {
                script.setAttribute(attribute.name, attribute.value);
            }
        }
        script.text = source.text;
        source.dataset.consentLoaded = 'true';
        source.after(script);
    });
}

export function registerCookieConsent() {
    const panel = document.querySelector('[data-cookie-consent]');
    if (!panel) return;

    const form = panel.querySelector('[data-cookie-consent-form]');
    const status = panel.querySelector('[data-cookie-consent-status]');
    const heading = panel.querySelector('[data-cookie-consent-heading]');
    const hasAnalyticsOption = 'cookieAnalyticsOption' in panel.dataset;
    let analyticsRevision = 0;
    let saving = false;
    let accepted = [];

    try {
        const initial = JSON.parse(panel.dataset.cookieAccepted || '[]');
        if (Array.isArray(initial)) accepted = initial;
    } catch {
        accepted = [];
    }

    function updateAccepted(categories) {
        accepted = categories;
        panel.dataset.cookieAccepted = JSON.stringify(accepted);
        form?.querySelectorAll('input[name="categories[]"]').forEach((input) => {
            input.checked = accepted.includes(input.value);
        });
    }

    function suspendAnalytics() {
        analyticsRevision += 1;
        if (!accepted.includes('analytics')) return;
        updateAccepted(accepted.filter((category) => category !== 'analytics'));
        document.dispatchEvent(new Event(consentChanged));
    }

    if (!hasAnalyticsOption || syncAnalyticsBlock()) suspendAnalytics();

    const state = {
        version: Number(panel.dataset.cookieVersion || 1),
        accepted: () => [...accepted],
        has(category) {
            return category === 'necessary' || accepted.includes(category);
        },
        suspendAnalytics,
        open() {
            panel.hidden = false;
            panel.querySelector('[data-cookie-consent-customize]')?.focus();
        },
    };

    window.SabaConsent = state;
    activateConsentScripts(accepted);

    if (hasAnalyticsOption) {
        window.addEventListener('storage', (event) => {
            if (event.key === analyticsBlockKey && event.newValue === '1') suspendAnalytics();
        });
        window.addEventListener('pageshow', (event) => {
            // A restored document cannot re-read the server's HttpOnly consent cookie.
            if (event.persisted) suspendAnalytics();
        });
    }

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest?.('[data-cookie-consent-open]');
        if (!trigger) return;
        event.preventDefault();
        panel.hidden = false;
        heading?.focus();
    });

    panel.querySelector('[data-cookie-consent-customize]')?.addEventListener('click', () => {
        const options = panel.querySelector('[data-cookie-consent-options]');
        const save = panel.querySelector('[data-cookie-consent-save]');
        if (options) options.hidden = false;
        if (save) save.hidden = false;
    });

    form?.addEventListener('submit', async (event) => {
        const submitter = event.submitter;
        if (!submitter || typeof window.fetch !== 'function') return;

        event.preventDefault();
        if (saving) return;
        const data = new FormData(form);
        if (submitter.name) data.append(submitter.name, submitter.value);
        const requestsAnalytics = hasAnalyticsOption && (submitter.value === 'accept_optional'
            || (submitter.value === 'save_preferences' && data.getAll('categories[]').includes('analytics')));

        if (hasAnalyticsOption && !requestsAnalytics) {
            syncAnalyticsBlock(true);
            suspendAnalytics();
        }
        const submittedRevision = analyticsRevision;

        const token = form.querySelector('input[name="_token"]')?.value || '';
        const action = form.getAttribute('action') || window.location.href;

        saving = true;
        try {
            const response = await window.fetch(action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: data,
                credentials: 'same-origin',
            });

            if (!response.ok) throw new Error('consent not saved');

            const payload = await response.json();
            const categories = payload.preferences?.accepted;
            if (!Array.isArray(categories)) throw new Error('invalid consent response');

            const canEnableAnalytics = requestsAnalytics && categories.includes('analytics')
                && submittedRevision === analyticsRevision;
            if (canEnableAnalytics) syncAnalyticsBlock(false);
            updateAccepted(categories.filter((category) => category !== 'analytics' || canEnableAnalytics));
            if (status) status.textContent = 'Preferência registrada.';
            activateConsentScripts(accepted);
            panel.hidden = true;

            document.dispatchEvent(new Event(consentChanged));
            if (window.Livewire) window.Livewire.dispatch('cookie-consent-updated', { accepted });
        } catch {
            if (status) status.textContent = 'Não foi possível salvar sua preferência agora. Tente novamente.';
        } finally {
            saving = false;
        }
    });

    return state;
}
