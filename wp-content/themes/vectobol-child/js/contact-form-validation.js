/* =========================================================
   VECTOBOL — VALIDITÉ DES FORMULAIRES DE CONTACT
   Le bouton passe au vert lorsque les champs HTML obligatoires
   sont valides. Forminator conserve la validation finale.
========================================================= */

(() => {
    'use strict';

    const formIds = [
        'forminator-module-6973',
        'forminator-module-7013',
        'forminator-module-7018'
    ];

    function updateButtonState(form) {
        const button = form.querySelector('.forminator-button-submit');

        if (!button) {
            return;
        }

        // La validation native vérifie les champs requis, formats email,
        // sélections obligatoires, cases à cocher, etc.
        form.classList.toggle('vb-form-ready', form.checkValidity());
    }

    function initialiseForm(form) {
        if (form.dataset.vbValidationInitialised === 'true') {
            return;
        }

        form.dataset.vbValidationInitialised = 'true';

        const refresh = () => {
            // Laisse Forminator actualiser d'abord ses champs conditionnels.
            window.setTimeout(() => updateButtonState(form), 0);
        };

        form.addEventListener('input', refresh);
        form.addEventListener('change', refresh);
        form.addEventListener('reset', () => {
            window.setTimeout(() => updateButtonState(form), 0);
        });

        updateButtonState(form);
    }

    function initialiseContactForms() {
        formIds.forEach((id) => {
            const form = document.getElementById(id);

            if (form) {
                initialiseForm(form);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialiseContactForms);
    } else {
        initialiseContactForms();
    }

    // Prend également en charge un formulaire injecté ou rechargé par Forminator.
    const observer = new MutationObserver(initialiseContactForms);

    observer.observe(document.documentElement, {
        childList: true,
        subtree: true
    });
})();
