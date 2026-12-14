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
    let accepted = [];

    try {
        accepted = JSON.parse(panel.dataset.cookieAccepted || '[]');
    } catch {
        accepted = [];
    }

    const state = {
        version: Number(panel.dataset.cookieVersion || 1),
        accepted: () => accepted,
        has(category) {
            return category === 'necessary' || accepted.includes(category);
        },
        open() {
            panel.hidden = false;
            panel.querySelector('[data-cookie-consent-customize]')?.focus();
        },
    };

    window.SabaConsent = state;
    activateConsentScripts(accepted);

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-cookie-consent-open]');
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
        const data = new FormData(form);
        if (submitter.name) data.append(submitter.name, submitter.value);

        const token = form.querySelector('input[name="_token"]')?.value || '';
        const action = form.getAttribute('action') || window.location.href;

        try {
            const response = await fetch(action, {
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
            accepted = payload.preferences?.accepted || [];
            panel.dataset.cookieAccepted = JSON.stringify(accepted);
            if (status) status.textContent = 'Preferência registrada.';
            activateConsentScripts(accepted);
            panel.hidden = true;

            if (window.Livewire) window.Livewire.dispatch('cookie-consent-updated', { accepted });
        } catch {
            if (status) status.textContent = 'Não foi possível salvar sua preferência agora. Tente novamente.';
        }
    });
}
