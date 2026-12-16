<?php $chemin = $id === null ? '/nouveau' : '/' . $id . '/modifier'; ?>
<?php if ($id !== null): ?><p>Référence <?= $h($client['reference']) ?></p><?php endif; ?>
<form method="post" action="<?= $h($url($chemin)) ?>" data-envoi-unique class="formulaire">
    <input type="hidden" name="csrf" value="<?= $h($jeton) ?>">
    <?php foreach (['nom' => ['Nom', 'text'], 'telephone' => ['Téléphone', 'tel'], 'email' => ['E-mail', 'email'], 'adresse' => ['Adresse', 'text']] as $nom => [$libelle, $type]): ?>
        <label for="<?= $h($nom) ?>"><?= $h($libelle) ?><?= $nom === 'nom' ? ' (obligatoire)' : '' ?></label>
        <input id="<?= $h($nom) ?>" name="<?= $h($nom) ?>" type="<?= $h($type) ?>"
               value="<?= $h($client[$nom] ?? '') ?>" <?= $nom === 'nom' ? 'required' : '' ?>
               <?php if (isset($erreurs[$nom])): ?>aria-invalid="true" aria-describedby="<?= $h($nom) ?>-erreur"<?php endif; ?>>
        <?php if (isset($erreurs[$nom])): ?>
            <p id="<?= $h($nom) ?>-erreur" role="alert"><?= $h($erreurs[$nom]) ?></p>
        <?php endif; ?>
    <?php endforeach; ?>
    <p class="actions">
        <button type="submit" data-attente="Enregistrement…">Enregistrer</button>
        <a href="<?= $h($url($id === null ? '' : '/' . $id)) ?>">Annuler</a>
    </p>
</form>
