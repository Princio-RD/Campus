<?php if (in_array($_SESSION['user']['role'] ?? null, ['UTILISATEUR', 'GESTIONNAIRE'], true)): ?>
    <a href="/clients">Clients</a>
<?php endif; ?>
