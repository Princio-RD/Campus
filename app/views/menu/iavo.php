<?php if (in_array($_SESSION['user']['role'] ?? null, ['UTILISATEUR', 'GESTIONNAIRE'], true)): ?>
    <a href="/clients">Clients</a> · <a href="/commandes">Commandes</a>
<?php endif; ?>
