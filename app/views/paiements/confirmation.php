<?php $chemin = '/' . $paiement['id_paiement']; ?>
<p>Confirmez l’annulation du paiement <strong><?= $h($paiement['reference']) ?></strong>
    de <?= $h($paiement['montant']) ?> pour la facture <?= $h($paiement['facture']) ?>.
    Le solde de la facture sera recalculé.</p>

<form method="post" action="<?= $h($url($chemin . '/annuler')) ?>" data-envoi-unique>
    <input type="hidden" name="csrf" value="<?= $h($jeton) ?>">
    <div class="actions">
        <button type="submit" data-attente="Annulation…">Confirmer l’annulation</button>
        <a href="<?= $h($url($chemin)) ?>">Retour au paiement</a>
    </div>
</form>
