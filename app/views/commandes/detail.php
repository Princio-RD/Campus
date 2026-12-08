<?php
$chemin = '/' . $commande['id_commande'];
$brouillon = $commande['statut'] === 'BROUILLON';
?>
<p><a href="<?= $h($url()) ?>">Retour à la liste</a></p>
<dl>
    <dt>Client</dt><dd><a href="/clients/<?= $h($commande['id_client']) ?>"><?= $h($commande['client']) ?></a></dd>
    <dt>Utilisateur</dt><dd><?= $h($commande['login']) ?></dd>
    <dt>Date</dt><dd><?= $h($commande['date_commande']) ?></dd>
    <dt>Statut</dt><dd><?= $h($statuts[$commande['statut']]) ?></dd>
    <dt>Observation</dt><dd><?= $h($commande['observation'] ?? '—') ?></dd>
    <dt>Total</dt><dd><?= $h($total) ?></dd>
    <dt>Facture</dt>
    <dd>
        <?php if ($facture): ?>
            <a href="/factures/<?= $h($facture['id_facture']) ?>"><?= $h($facture['numero']) ?></a> — <?= $h($statuts[$facture['statut']]) ?>
        <?php elseif ($gestionnaire && $commande['statut'] === 'VALIDEE'): ?>
            <a href="/factures/nouveau/<?= $h($commande['id_commande']) ?>">Générer une facture</a>
        <?php else: ?>
            Aucune facture
        <?php endif; ?>
    </dd>
</dl>

<p class="actions">
    <?php if ($brouillon): ?>
        <a href="<?= $h($url($chemin . '/modifier')) ?>">Modifier le brouillon</a>
        <?php if ($lignes): ?><a href="<?= $h($url($chemin . '/valider')) ?>">Valider</a><?php endif; ?>
        <a href="<?= $h($url($chemin . '/supprimer')) ?>">Supprimer le brouillon</a>
    <?php endif; ?>
    <?php if ($commande['statut'] !== 'ANNULEE'): ?>
        <a href="<?= $h($url($chemin . '/annuler')) ?>">Annuler la commande</a>
    <?php endif; ?>
</p>

<h2>Lignes de commande</h2>
<?php if (!$lignes): ?>
    <p>Aucune ligne de commande.</p>
<?php else: ?>
    <div class="tableau"><table>
        <thead><tr><th>Produit</th><th>Quantité</th><th>Prix unitaire</th><th>Sous-total</th><?php if ($brouillon): ?><th>Actions</th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($lignes as $ligne): ?>
            <?php $action = $chemin . '/lignes/' . $ligne['id_ligne']; ?>
            <tr>
                <td><?= $h($ligne['libelle']) ?></td>
                <td><?= $h($ligne['quantite']) ?></td>
                <td><?= $h($ligne['prix_unitaire']) ?></td>
                <td><?= $h($ligne['sous_total']) ?></td>
                <?php if ($brouillon): ?>
                    <td>
                        <form method="post" action="<?= $h($url($action . '/modifier')) ?>" data-envoi-unique class="actions">
                            <input type="hidden" name="csrf" value="<?= $h($jeton) ?>">
                            <label>Nouvelle quantité
                                <input type="number" min="1" step="1" name="quantite" value="<?= $h($ligne['quantite']) ?>" required>
                            </label>
                            <button type="submit" data-attente="Enregistrement…">Modifier</button>
                        </form>
                        <form method="post" action="<?= $h($url($action . '/retirer')) ?>" data-envoi-unique>
                            <input type="hidden" name="csrf" value="<?= $h($jeton) ?>">
                            <button type="submit" data-attente="Retrait…">Retirer</button>
                        </form>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>

<?php if ($brouillon): ?>
    <h2>Ajouter un produit</h2>
    <?php if ($produits): ?>
        <form method="post" action="<?= $h($url($chemin . '/lignes')) ?>" data-envoi-unique class="filtres">
            <input type="hidden" name="csrf" value="<?= $h($jeton) ?>">
            <label>Produit
                <select name="produit" required>
                    <option value="">Sélectionner un produit</option>
                    <?php foreach ($produits as $produit): ?>
                        <option value="<?= $h($produit['id_produit']) ?>">
                            <?= $h($produit['libelle']) ?> (<?= $h($produit['reference']) ?>) · Prix <?= $h($produit['prix']) ?> · Stock <?= $h($produit['stock']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Quantité <input type="number" name="quantite" value="1" min="1" step="1" required></label>
            <button type="submit" data-attente="Ajout…">Ajouter</button>
        </form>
    <?php else: ?>
        <p>Aucun produit actif à ajouter.</p>
    <?php endif; ?>
<?php endif; ?>

<h2>Mouvements de stock</h2>
<?php if (!$mouvements): ?>
    <p>Aucun mouvement de stock.</p>
<?php else: ?>
    <div class="tableau"><table>
        <thead><tr><th>Produit</th><th>Type</th><th>Variation</th><th>Date</th></tr></thead>
        <tbody>
        <?php foreach ($mouvements as $mouvement): ?>
            <tr>
                <td><?= $h($mouvement['libelle']) ?></td>
                <td><?= $h($mouvement['type_mouvement']) ?></td>
                <td><?= $h($mouvement['variation']) ?></td>
                <td><?= $h($mouvement['date_mouvement']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
