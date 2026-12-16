<?php if (in_array($_SESSION['user']['role'] ?? null, ['UTILISATEUR', 'GESTIONNAIRE'], true)): ?>
    <a href="/clients">Clients</a> · <a href="/commandes">Commandes</a> · <a href="/factures">Factures</a>
    <?php if ($_SESSION['user']['role'] === 'GESTIONNAIRE'): ?>
        · <a href="/paiements">Paiements</a>
    <?php endif; ?>
<?php endif; ?>
