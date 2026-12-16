<?php $chemin = '/' . $paiement['id_paiement']; ?>
<dl>
    <dt>Facture</dt>
    <dd><a href="/factures/<?= $h($paiement['id_facture']) ?>"><?= $h($paiement['facture']) ?></a></dd>
    <dt>Client</dt>
    <dd><a href="/clients/<?= $h($paiement['id_client']) ?>"><?= $h($paiement['client']) ?></a></dd>
    <dt>Date</dt>
    <dd><?= $h($paiement['date_paiement']) ?></dd>
    <dt>Montant</dt>
    <dd><?= $h($paiement['montant']) ?></dd>
    <dt>Mode</dt>
    <dd><?= $h(Paiement::MODES[$paiement['mode_paiement']]) ?></dd>
    <dt>Statut</dt>
    <dd><?= $h(Paiement::STATUTS[$paiement['statut']]) ?></dd>
</dl>

<p class="actions">
    <?php if ($paiement['statut'] === 'VALIDE'): ?>
        <a href="<?= $h($url($chemin . '/annuler')) ?>">Annuler le paiement</a>
    <?php endif; ?>
    <a href="<?= $h($url()) ?>">Retour à la liste</a>
</p>
