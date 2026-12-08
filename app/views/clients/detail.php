<?php $chemin = '/' . $client['id_client']; ?>
<p><a href="<?= $h($url()) ?>">Retour à la liste</a></p>

<dl>
    <dt>Référence</dt><dd><?= $h($client['reference']) ?></dd>
    <dt>Statut</dt><dd><?= $client['actif'] ? 'Actif' : 'Inactif' ?></dd>
    <dt>Téléphone</dt><dd><?= $h($client['telephone'] ?? '—') ?></dd>
    <dt>E-mail</dt><dd><?= $h($client['email'] ?? '—') ?></dd>
    <dt>Adresse</dt><dd><?= $h($client['adresse'] ?? '—') ?></dd>
    <dt>Date de création</dt><dd><?= $h($client['date_creation']) ?></dd>
</dl>

<p class="actions">
    <a href="<?= $h($url($chemin . '/modifier')) ?>">Modifier</a>
    <?php if ($gestionnaire): ?>
        <a href="<?= $h($url($chemin . ($client['actif'] ? '/desactiver' : '/reactiver'))) ?>">
            <?= $client['actif'] ? 'Désactiver' : 'Réactiver' ?>
        </a>
        <?php if (!$liens): ?>
            <a href="<?= $h($url($chemin . '/supprimer')) ?>">Supprimer définitivement</a>
        <?php endif; ?>
    <?php endif; ?>
</p>

<h2>Commandes liées</h2>
<?php if (!$commandes): ?>
    <p>Aucune commande à afficher.</p>
<?php else: ?>
    <div class="tableau"><table>
        <thead><tr><th>Numéro</th><th>Date</th><th>Statut</th><th>Total</th></tr></thead>
        <tbody>
        <?php foreach ($commandes as $commande): ?>
            <tr>
                <td><?= $h($commande['numero']) ?></td>
                <td><?= $h($commande['date_commande']) ?></td>
                <td><?= $h($commande['statut']) ?></td>
                <td><?= $h($commande['total']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>

<h2>Factures liées</h2>
<dl>
    <dt>Total facturé</dt><dd><?= $h($facture) ?></dd>
    <dt>Solde dû</dt><dd><?= $h($solde) ?></dd>
</dl>
<?php if (!$factures): ?>
    <p>Aucune facture à afficher.</p>
<?php else: ?>
    <div class="tableau"><table>
        <thead><tr><th>Numéro</th><th>Date</th><th>Statut</th><th>Total</th><th>Payé</th></tr></thead>
        <tbody>
        <?php foreach ($factures as $ligne): ?>
            <tr>
                <td><?= $h($ligne['numero']) ?></td>
                <td><?= $h($ligne['date_facture'] ?? '—') ?></td>
                <td><?= $h($ligne['statut']) ?></td>
                <td><?= $h($ligne['total']) ?></td>
                <td><?= $h($ligne['paye']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
