<p><a href="<?= $h($url('/nouveau')) ?>">Enregistrer un paiement</a></p>

<form action="/paiements" method="get" class="filtres">
    <label>Recherche
        <input type="search" name="q" value="<?= $h($filtres['q']) ?>" placeholder="Paiement, facture ou client">
    </label>
    <?php foreach (['mode' => ['Mode', Paiement::MODES], 'statut' => ['Statut', Paiement::STATUTS]] as $champ => [$label, $options]): ?>
        <label><?= $h($label) ?>
            <select name="<?= $h($champ) ?>">
                <option value="">Tous</option>
                <?php foreach ($options as $code => $libelle): ?>
                    <option value="<?= $h($code) ?>" <?= $filtres[$champ] === $code ? 'selected' : '' ?>><?= $h($libelle) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    <?php endforeach; ?>
    <label>Du <input type="date" name="du" value="<?= $h($filtres['du']) ?>"></label>
    <label>Au <input type="date" name="au" value="<?= $h($filtres['au']) ?>"></label>
    <label>Facture
        <select name="facture">
            <option value="">Toutes les factures</option>
            <?php foreach ($factures as $facture): ?>
                <option value="<?= $h($facture['id_facture']) ?>" <?= $filtres['facture'] === (int) $facture['id_facture'] ? 'selected' : '' ?>>
                    <?= $h($facture['numero']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Tri
        <select name="tri">
            <?php foreach (['date' => 'Plus récents', 'date-asc' => 'Plus anciens', 'reference' => 'Référence', 'montant' => 'Montant décroissant'] as $code => $libelle): ?>
                <option value="<?= $h($code) ?>" <?= $filtres['tri'] === $code ? 'selected' : '' ?>><?= $h($libelle) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">Appliquer</button>
    <a href="/paiements">Réinitialiser</a>
</form>

<?php if (!$paiements): ?>
    <p>Aucun paiement ne correspond à cette recherche.</p>
<?php else: ?>
    <p><?= $h($total) ?> paiement(s)</p>
    <div class="tableau">
        <table>
            <thead><tr><th>Référence</th><th>Facture</th><th>Client</th><th>Date</th><th>Mode</th><th>Statut</th><th>Montant</th></tr></thead>
            <tbody>
            <?php foreach ($paiements as $paiement): ?>
                <tr>
                    <td><a href="<?= $h($url('/' . $paiement['id_paiement'], ['page' => $page])) ?>"><?= $h($paiement['reference']) ?></a></td>
                    <td><a href="/factures/<?= $h($paiement['id_facture']) ?>"><?= $h($paiement['facture']) ?></a></td>
                    <td><?= $h($paiement['client']) ?></td>
                    <td><?= $h($paiement['date_paiement']) ?></td>
                    <td><?= $h(Paiement::MODES[$paiement['mode_paiement']]) ?></td>
                    <td><?= $h(Paiement::STATUTS[$paiement['statut']]) ?></td>
                    <td><?= $h($paiement['montant']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th scope="row" colspan="6">Total des lignes de cette page</th><td><?= $h($totalPage) ?></td></tr></tfoot>
        </table>
    </div>
    <?php if ($pages > 1): ?>
        <nav aria-label="Pagination" class="pagination">
            <?php if ($page > 1): ?><a href="<?= $h($url('', ['page' => $page - 1])) ?>">Précédente</a><?php endif; ?>
            <span>Page <?= $h($page) ?> sur <?= $h($pages) ?></span>
            <?php if ($page < $pages): ?><a href="<?= $h($url('', ['page' => $page + 1])) ?>">Suivante</a><?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
