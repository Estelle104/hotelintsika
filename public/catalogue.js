document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.apiMethod || !form.dataset.apiUrl) {
        return;
    }

    event.preventDefault();
    const feedback = document.querySelector('[data-feedback]');
    const submitButton = form.querySelector('button[type="submit"]');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    if (feedback instanceof HTMLElement) {
        feedback.hidden = true;
        feedback.textContent = '';
    }

    if (submitButton instanceof HTMLButtonElement) {
        submitButton.disabled = true;
    }

    try {
        const body = new URLSearchParams();
        new FormData(form).forEach((value, key) => {
            if (typeof value === 'string') {
                body.append(key, value);
            }
        });

        const response = await fetch(form.dataset.apiUrl, {
            method: form.dataset.apiMethod,
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                'X-CSRF-Token': csrfToken
            },
            body: form.dataset.apiMethod === 'GET' ? undefined : body
        });

        let result;
        try {
            result = await response.json();
        } catch {
            throw new Error('Le serveur a renvoyé une réponse illisible. Veuillez réessayer.');
        }

        if (!response.ok || result.success !== true) {
            throw new Error(result.message || 'La demande a échoué. Veuillez réessayer.');
        }

        if (form.dataset.successUrl) {
            window.location.assign(form.dataset.successUrl);
            return;
        }

        if (form.dataset.successPrefix && Number.isInteger(Number(result.id_commande))) {
            window.location.assign(`${form.dataset.successPrefix}${result.id_commande}`);
            return;
        }

        window.location.reload();
    } catch (error) {
        if (feedback instanceof HTMLElement) {
            feedback.textContent = error instanceof Error ? error.message : 'Une erreur inattendue est survenue.';
            feedback.hidden = false;
        }
    } finally {
        if (submitButton instanceof HTMLButtonElement) {
            submitButton.disabled = false;
        }
    }
});
