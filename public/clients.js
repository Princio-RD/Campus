for (const formulaire of document.querySelectorAll('[data-envoi-unique]')) {
    const bouton = formulaire.querySelector('button[type="submit"]');
    const libelle = bouton.textContent;

    formulaire.addEventListener('submit', (evenement) => {
        if (bouton.disabled) {
            evenement.preventDefault();
            return;
        }

        bouton.disabled = true;
        bouton.textContent = bouton.dataset.attente;
    });

    window.addEventListener('pageshow', () => {
        bouton.disabled = false;
        bouton.textContent = libelle;
    });
}
