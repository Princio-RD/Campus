<?php
/**
 * Vue : formulaire de connexion.
 *
 * @var string      $login  identifiant saisi (conservé après une erreur)
 * @var string|null $erreur message d'échec, ou null
 */

$login = isset($login) ? $login : '';
$erreur = isset($erreur) ? $erreur : null;

/** Échappement HTML systématique des valeurs affichées. */
$e = function (string $valeur): string {
	return htmlspecialchars($valeur, ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Connexion — Boutique de Campus</title>
	<link rel="stylesheet" href="/assets/app.css">
</head>
<body class="page-login">
	<main class="carte">
		<h1>Boutique de Campus</h1>
		<p class="sous-titre">Connexion à l'application</p>

		<?php if ($erreur !== null) : ?>
			<p class="message-erreur" role="alert"><?= $e($erreur) ?></p>
		<?php endif; ?>

		<form method="post" action="/login">
			<p class="champ">
				<label for="login">Identifiant</label>
				<input type="text" id="login" name="login" value="<?= $e((string) $login) ?>"
					required autofocus autocomplete="username">
			</p>
			<p class="champ">
				<label for="mot_de_passe">Mot de passe</label>
				<input type="password" id="mot_de_passe" name="mot_de_passe"
					required autocomplete="current-password">
			</p>
			<p class="actions">
				<button type="submit">Se connecter</button>
			</p>
		</form>
	</main>
</body>
</html>
