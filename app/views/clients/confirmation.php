<?php $chemin = '/' . $client['id_client']; ?>
<?php if ($bloque): ?>
    <p>Ce client est lié à une commande ou une facture. Vous pouvez le désactiver.</p>
    <p><a href="<?= $h($url($chemin)) ?>">Retour à la fiche</a></p>
<?php else: ?>
    <p>Confirmer cette action pour le client <strong><?= $h($client['nom']) ?></strong> (<?= $h($client['reference']) ?>) ?</p>
    <form method="post" action="<?= $h($url($chemin . '/' . $action)) ?>" data-envoi-unique class="actions">
        <input type="hidden" name="csrf" value="<?= $h($jeton) ?>">
        <button type="submit" data-attente="Confirmation…"><?= $h($titre) ?></button>
        <a href="<?= $h($url($chemin)) ?>">Annuler</a>
    </form>
<?php endif; ?>
