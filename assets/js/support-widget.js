// "Un problème ?" dialog (templates/components/_support_widget.html.twig).
// The form is fetched from /signalement when the dialog opens and posted back with fetch:
// the server answers with an HTML fragment (form with errors, or a thank-you message)
// that replaces the dialog body. Listeners are delegated on `document` so they survive
// Turbo page swaps.
const dialog = () => document.querySelector('.support-dialog');
const body = () => document.querySelector('[data-support-body]');

const fillContext = (form) => {
    const set = (name, value) => {
        const input = form.querySelector(`[name="support_report[${name}]"]`);
        if (input) input.value = value;
    };
    set('url', window.location.href);
    set('referrer', document.referrer);
    set('viewport', `${window.innerWidth}x${window.innerHeight} @${window.devicePixelRatio}x`);
};

const showFragment = (html) => {
    body().innerHTML = html;
    const form = body().querySelector('form');
    if (form) fillContext(form);
};

const showError = () => {
    body().innerHTML = '<div class="alert alert--danger">Le message n\'a pas pu être envoyé. '
        + 'Vous pouvez nous écrire directement à <a href="mailto:challenge@papav.fr">challenge@papav.fr</a>.</div>';
};

document.addEventListener('click', async (event) => {
    const opener = event.target.closest('[data-support-open]');
    if (opener) {
        body().innerHTML = '<p class="text-muted">Chargement…</p>';
        dialog().showModal();
        try {
            const response = await fetch(opener.dataset.supportOpen, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok) throw new Error(response.statusText);
            showFragment(await response.text());
        } catch {
            showError();
        }
        return;
    }

    if (event.target.closest('[data-support-close]')) {
        dialog().close();
        return;
    }

    // Click on the backdrop closes the dialog.
    if (event.target === dialog()) dialog().close();
});

document.addEventListener('submit', async (event) => {
    const form = event.target.closest('.support-form');
    if (!form) return;
    event.preventDefault();

    const submit = form.querySelector('[type="submit"]');
    submit.disabled = true;
    try {
        const response = await fetch(form.action, { method: 'POST', body: new FormData(form) });
        // 422 (invalid) and 429 (rate limited) come back with the form and its errors.
        if (!response.ok && ![422, 429].includes(response.status)) throw new Error(response.statusText);
        showFragment(await response.text());
    } catch {
        showError();
    }
});
