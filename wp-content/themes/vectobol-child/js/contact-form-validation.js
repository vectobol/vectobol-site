/* =========================================================
   VECTOBOL — VALIDITÉ DES FORMULAIRES DE CONTACT
   Le bouton passe au vert lorsque les champs obligatoires
   définis par Forminator sont renseignés et valides.
   Forminator conserve la validation finale à l'envoi.
========================================================= */

(() => {
    'use strict';

    const formIds = [
        'forminator-module-6973',
        'forminator-module-7013',
        'forminator-module-7018'
    ];

    function isVisible(field) {
        return field.getClientRects().length > 0;
    }

    function isRequiredFieldValid(field, form) {
        if (field.disabled || !isVisible(field)) {
            return true;
        }

        const type = (field.type || '').toLowerCase();

        if (type === 'checkbox') {
            const group = [...form.querySelectorAll('input[type="checkbox"]')]
                .filter((item) => item.name === field.name && isVisible(item));

            return group.some((item) => item.checked);
        }

        if (type === 'radio') {
            const group = [...form.querySelectorAll('input[type="radio"]')]
                .filter((item) => item.name === field.name && isVisible(item));

            return group.some((item) => item.checked);
        }

        if (type === 'file') {
            return Boolean(field.files && field.files.length > 0);
        }

        if (type === 'email') {
            return field.value.trim() !== '' && field.checkValidity();
        }

        if (field.tagName === 'SELECT') {
            return field.multiple
                ? field.selectedOptions.length > 0
                : field.value.trim() !== '';
        }

        return field.value.trim() !== '';
    }

    function updateButtonState(form) {
        const button = form.querySelector('.forminator-button-submit');

        if (!button) {
            return;
        }

        // Forminator signale ses champs obligatoires avec data-required.
        // aria-required est conservé comme solution de compatibilité.
        const requiredFields = [
            ...form.querySelectorAll(
                'input[data-required="true"], textarea[data-required="true"], select[data-required="true"], ' +
                'input[aria-required="true"], textarea[aria-required="true"], select[aria-required="true"]'
            )
        ];

        const ready = requiredFields.length > 0 &&
            requiredFields.every((field) => isRequiredFieldValid(field, form));

        form.classList.toggle('vb-form-ready', ready);
    }

    function initialiseForm(form) {
        if (form.dataset.vbValidationInitialised === 'true') {
            return;
        }

        form.dataset.vbValidationInitialised = 'true';

        // Évite tout état vert hérité avant que les champs aient été rendus.
        form.classList.remove('vb-form-ready');

        const refresh = () => {
            // Laisse Forminator actualiser d'abord ses champs conditionnels.
            window.setTimeout(() => updateButtonState(form), 0);
        };

        form.addEventListener('input', refresh);
        form.addEventListener('change', refresh);
        form.addEventListener('reset', () => {
            window.setTimeout(() => updateButtonState(form), 0);
        });

        // Attend que le navigateur ait affiché le formulaire avant
        // d'utiliser getClientRects() pour évaluer la visibilité des champs.
        window.setTimeout(() => updateButtonState(form), 150);
    }

    function initialiseContactForms() {
        formIds.forEach((id) => {
            const form = document.getElementById(id);

            if (!form) {
                return;
            }

            if (form.dataset.vbValidationInitialised === 'true') {
                // Réévalue aussi les formulaires déjà initialisés lorsque
                // Forminator termine ou modifie leur rendu.
                updateButtonState(form);
            } else {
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
