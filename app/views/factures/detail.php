<?php $chemin = '/' . $facture['id_facture']; ?>
<?php if ($imprimer): ?>
    <p class="hors-impression"><a href="<?= $h($url($chemin)) ?>">Retour à la facture</a> · Utilisez la commande d’impression du navigateur.</p>
<?php else: ?>
    <p class="actions hors-impression">
        <a href="<?= $h($url()) ?>">Retour à la liste</a>
        <a href="<?= $h($url($chemin . '/imprimer')) ?>">Version imprimable</a>
        <?php if ($gestionnaire && $facture['statut'] === 'BROUILLON'): ?>
            <a href="<?= $h($url($chemin . '/modifier')) ?>">Modifier le brouillon</a>
            <a href="<?= $h($url($chemin . '/emettre')) ?>">Émettre la facture</a>
            <a href="<?= $h($url($chemin . '/supprimer')) ?>">Supprimer le brouillon</a>
        <?php elseif ($gestionnaire && $reste > 0 && in_array($facture['statut'], ['EMISE', 'PARTIELLEMENT_PAYEE'], true)): ?>
            <a href="/paiements/nouveau?facture=<?= $h($facture['id_facture']) ?>">Enregistrer un paiement</a>
        <?php endif; ?>
    </p>
<?php endif; ?>

<dl>
    <dt>Statut</dt>
    <dd>
        <?= $h(Facture::STATUTS[$facture['statut']]) ?>
        <?php if (Facture::estEchue($facture)): ?><span class="facture-echue"><span aria-hidden="true">⚠</span> Échue</span><?php endif; ?>
    </dd>
    <dt>Client</dt><dd>
        <?php if ($imprimer): ?><?= $h($facture['client']) ?>
        <?php else: ?><a href="/clients/<?= $h($facture['id_client']) ?>"><?= $h($facture['client']) ?></a><?php endif; ?>
        (<?= $h($facture['reference_client']) ?>)
    </dd>
    <?php foreach (['adresse' => 'Adresse', 'email' => 'E-mail', 'telephone' => 'Téléphone'] as $champ => $libelle): ?>
        <?php if ($facture[$champ] !== null && $facture[$champ] !== ''): ?>
            <dt><?= $h($libelle) ?></dt><dd><?= $h($facture[$champ]) ?></dd>
        <?php endif; ?>
    <?php endforeach; ?>
    <dt>Commande</dt><dd>
        <?php if ($imprimer): ?><?= $h($facture['commande']) ?>
        <?php else: ?><a href="/commandes/<?= $h($facture['id_commande']) ?>"><?= $h($facture['commande']) ?></a><?php endif; ?>
    </dd>
    <dt>Émission</dt><dd><?= $h($facture['date_facture'] ?? '—') ?></dd>
    <dt>Échéance</dt><dd><?= $h($facture['date_echeance'] ?? '—') ?></dd>
    <dt>Observation</dt><dd><?= nl2br($h($facture['observation'] ?? '—')) ?></dd>
</dl>

<h2>Lignes de facture</h2>
<div class="tableau">
    <table>
        <thead><tr><th>Référence</th><th>Produit</th><th>Quantité</th><th>Prix unitaire</th><th>Sous-total</th></tr></thead>
        <tbody>
        <?php foreach ($lignes as $ligne): ?>
            <tr>
                <td><?= $h($ligne['reference']) ?></td>
                <td><?= $h($ligne['libelle']) ?></td>
                <td><?= $h($ligne['quantite']) ?></td>
                <td><?= $h($ligne['prix_unitaire']) ?></td>
                <td><?= $h($ligne['sous_total']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<dl>
    <dt>Total</dt><dd><?= $h($total) ?></dd>
    <dt>Payé</dt><dd><?= $h($paye) ?></dd>
    <dt>Reste à payer</dt><dd><?= $h($reste) ?></dd>
</dl>

<h2>Paiements liés</h2>
<?php if (!$paiements): ?>
    <p>Aucun paiement lié.</p>
<?php else: ?>
    <div class="tableau">
        <table>
            <thead><tr><th>Référence</th><th>Date</th><th>Montant</th><th>Mode</th><th>Statut</th></tr></thead>
            <tbody>
            <?php foreach ($paiements as $paiement): ?>
                <tr>
                    <td>
                        <?php if ($gestionnaire && !$imprimer): ?>
                            <a href="/paiements/<?= $h($paiement['id_paiement']) ?>"><?= $h($paiement['reference']) ?></a>
                        <?php else: ?>
                            <?= $h($paiement['reference']) ?>
                        <?php endif; ?>
                    </td>
                    <td><?= $h($paiement['date_paiement']) ?></td>
                    <td><?= $h($paiement['montant']) ?></td>
                    <td><?= $h(ucfirst(strtolower(str_replace('_', ' ', $paiement['mode_paiement'])))) ?></td>
                    <td><?= $paiement['statut'] === 'VALIDE' ? 'Validé' : 'Annulé' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
