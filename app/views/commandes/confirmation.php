<?php $chemin = '/' . $commande['id_commande']; ?>
<p>Confirmer cette action pour la commande <strong><?= $h($commande['numero']) ?></strong> ?</p>
<?php if ($action === 'valider'): ?>
    <p>Les quantités de cette commande seront retirées du stock.</p>
<?php elseif ($action === 'annuler' && $commande['statut'] === 'VALIDEE'): ?>
    <p>Les quantités de cette commande seront remises en stock.</p>
<?php elseif ($action === 'supprimer'): ?>
    <p>Les lignes du brouillon seront supprimées avec la commande.</p>
<?php endif; ?>
<form method="post" action="<?= $h($url($chemin . '/' . $action)) ?>" data-envoi-unique class="actions">
    <input type="hidden" name="csrf" value="<?= $h($jeton) ?>">
    <button type="submit" data-attente="Confirmation…">Confirmer</button>
    <a href="<?= $h($url($chemin)) ?>">Retour à la commande</a>
</form>
