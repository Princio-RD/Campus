<?php
$h = static fn ($valeur): string => htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
$statuts = ['BROUILLON' => 'Brouillon', 'VALIDEE' => 'Validée', 'ANNULEE' => 'Annulée',
    'EMISE' => 'Émise', 'PARTIELLEMENT_PAYEE' => 'Partiellement payée', 'PAYEE' => 'Payée'];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $h($titre) ?> · Boutique de Campus</title>
    <link rel="stylesheet" href="/clients.css">
    <script defer src="/clients.js" nonce="<?= $h(Flight::get('csp_nonce')) ?>"></script>
</head>
<body>
<main>
    <nav aria-label="Navigation principale"><?php require __DIR__ . '/../menu/iavo.php'; ?></nav>
    <h1><?= $h($titre) ?></h1>
    <?php if ($flash): ?>
        <p class="message" role="status"><?= $h($flash) ?></p>
    <?php endif; ?>
    <?php require __DIR__ . '/' . $ecran . '.php'; ?>
</main>
</body>
</html>
