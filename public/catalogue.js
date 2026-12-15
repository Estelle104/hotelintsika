// Formulaires Hotelintsika :
// - data-confirm : demande une confirmation avant envoi (suppressions).
// - sans data-api-* : formulaire classique, le bouton est desactive a
//   l'envoi pour empecher un double envoi.
// - avec data-api-* : appel JSON. Si la reponse contient `erreurs`
//   ({champ: message}), chaque message est affiche dans l'element
//   [data-erreur-pour="champ"] place pres du champ ; sinon retour au
//   bloc [data-feedback] global. La saisie reste dans le formulaire.

function afficherErreursDeChamps(form, erreurs) {
    if (!erreurs || typeof erreurs !== 'object') {
        return false;
    }

    let placees = 0;
    let premierChampInvalide = null;

    Object.entries(erreurs).forEach(([champ, message]) => {
        if (typeof message !== 'string' || message === '') {
            return;
        }

        const zone = form.querySelector(`[data-erreur-pour="${CSS.escape(champ)}"]`);
        if (zone instanceof HTMLElement) {
            zone.textContent = message;
            zone.hidden = false;
            placees += 1;
        }

        const saisie = form.querySelector(`[name="${CSS.escape(champ)}"]`);
        if (saisie instanceof HTMLElement) {
            saisie.setAttribute('aria-invalid', 'true');
            if (premierChampInvalide === null) {
                premierChampInvalide = saisie;
            }
        }
    });

    if (premierChampInvalide instanceof HTMLElement && typeof premierChampInvalide.focus === 'function') {
        premierChampInvalide.focus();
    }

    return placees > 0;
}

function effacerErreursDeChamps(form) {
    form.querySelectorAll('[data-erreur-pour]').forEach((zone) => {
        zone.textContent = '';
        zone.hidden = true;
    });
    form.querySelectorAll('[aria-invalid="true"]').forEach((saisie) => {
        saisie.removeAttribute('aria-invalid');
    });
}

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.dataset.apiMethod) {
        return;
    }

    const button = form.querySelector('button[type="submit"]');
    if (button instanceof HTMLButtonElement) {
        button.disabled = true;
        button.setAttribute('data-loading-label', button.textContent ?? '');
        button.textContent = 'Traitement en cours…';
    }
});

document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
        return;
    }

    const submitButton = form.querySelector('button[type="submit"]');

    if (!form.dataset.apiMethod || !form.dataset.apiUrl) {
        // Formulaire classique : protection contre le double envoi.
        if (submitButton instanceof HTMLButtonElement) {
            submitButton.disabled = true;
        }
        return;
    }

    if (!form.dataset.apiMethod || !form.dataset.apiUrl) {
        return;
    }

    event.preventDefault();
    const feedback = document.querySelector('[data-feedback]');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    if (feedback instanceof HTMLElement) {
        feedback.hidden = true;
        feedback.textContent = '';
        feedback.dataset.kind = '';
    }
    effacerErreursDeChamps(form);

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

        if (!result || typeof result !== 'object' || !response.ok || result.success !== true) {
            const message = result && typeof result.message === 'string'
                ? result.message
                : 'La demande a échoué. Veuillez réessayer.';
            const erreur = new Error(message);
            erreur.erreurs = result && typeof result === 'object' ? result.erreurs : undefined;
            throw erreur;
        }

        if (form.dataset.successPrefix && Number.isInteger(Number(result.id_commande))) {
            window.location.assign(`${form.dataset.successPrefix}${result.id_commande}`);
            return;
        }

        if (form.dataset.successUrl) {
            window.location.assign(form.dataset.successUrl);
            return;
        }

        if (form.dataset.successMessage && feedback instanceof HTMLElement) {
            feedback.textContent = form.dataset.successMessage;
            feedback.dataset.kind = 'success';
            feedback.hidden = false;
            return;
        }

        window.location.reload();
    } catch (error) {
        const erreursPlacees = error instanceof Error
            && afficherErreursDeChamps(form, error.erreurs);
        if (!erreursPlacees && feedback instanceof HTMLElement) {
            feedback.textContent = !navigator.onLine
                ? 'Vous êtes hors ligne. Vérifiez votre connexion puis réessayez.'
                : (error instanceof Error ? error.message : 'Une erreur inattendue est survenue.');
            feedback.dataset.kind = 'error';
            feedback.hidden = false;
        }
    } finally {
        if (submitButton instanceof HTMLButtonElement) {
            submitButton.disabled = false;
        }
    }
});

// Retour arriere du navigateur (bfcache) : reactiver les boutons des
// formulaires classiques desactivees lors de l'envoi precedent.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form button[type="submit"]:disabled').forEach((bouton) => {
        bouton.disabled = false;
    });
});

// Perte / retour de connexion : avertir sans perdre la saisie en cours.
window.addEventListener('offline', () => {
    const feedback = document.querySelector('[data-feedback]');
    if (feedback instanceof HTMLElement) {
        feedback.textContent = 'Vous êtes hors ligne : vos saisies sont conservées, réessayez dès le retour du réseau.';
        feedback.dataset.kind = 'error';
        feedback.hidden = false;
    }
});

window.addEventListener('online', () => {
    const feedback = document.querySelector('[data-feedback]');
    if (feedback instanceof HTMLElement && (feedback.textContent ?? '').startsWith('Vous êtes hors ligne')) {
        feedback.textContent = 'Connexion rétablie : vous pouvez réessayer l’envoi.';
        feedback.dataset.kind = 'success';
        feedback.hidden = false;
    }
});
