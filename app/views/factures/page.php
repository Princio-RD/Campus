<?php
$h = static fn ($valeur): string => htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
$imprimer = $imprimer ?? false;
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $h($titre) ?> · Boutique de Campus</title>
    <link rel="stylesheet" href="/clients.css">
    <link rel="stylesheet" href="/factures.css">
    <?php if (!$imprimer): ?>
        <script defer src="/clients.js" nonce="<?= $h(Flight::get('csp_nonce')) ?>"></script>
    <?php endif; ?>
</head>
<body>
<main>
    <?php if (!$imprimer): ?>
        <nav class="hors-impression" aria-label="Navigation principale"><?php require __DIR__ . '/../menu/iavo.php'; ?></nav>
    <?php endif; ?>
    <h1><?= $h($titre) ?></h1>
    <?php if ($flash && !$imprimer): ?>
        <p class="message hors-impression" role="status"><?= $h($flash) ?></p>
    <?php endif; ?>
    <?php require __DIR__ . '/' . $ecran . '.php'; ?>
</main>
</body>
</html>
