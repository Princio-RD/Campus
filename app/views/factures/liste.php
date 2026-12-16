<form action="/factures" method="get" class="filtres">
    <label>Recherche
        <input type="search" name="q" value="<?= $h($filtres['q']) ?>" placeholder="Facture, client ou commande">
    </label>
    <label>Statut
        <select name="statut">
            <option value="">Tous les statuts</option>
            <?php foreach (Facture::STATUTS as $code => $libelle): ?>
                <option value="<?= $h($code) ?>" <?= $filtres['statut'] === $code ? 'selected' : '' ?>><?= $h($libelle) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Client
        <select name="client">
            <option value="">Tous les clients</option>
            <?php foreach ($clients as $client): ?>
                <option value="<?= $h($client['id_client']) ?>" <?= $filtres['client'] === (int) $client['id_client'] ? 'selected' : '' ?>>
                    <?= $h($client['nom']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Émises du <input type="date" name="du" value="<?= $h($filtres['du']) ?>"></label>
    <label>au <input type="date" name="au" value="<?= $h($filtres['au']) ?>"></label>
    <label>Tri
        <select name="tri">
            <?php foreach (['date' => 'Date d’émission', 'echeance' => 'Échéance', 'numero' => 'Numéro', 'reste' => 'Reste décroissant'] as $code => $libelle): ?>
                <option value="<?= $h($code) ?>" <?= $filtres['tri'] === $code ? 'selected' : '' ?>><?= $h($libelle) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label class="filtre-echeance"><input type="checkbox" name="echues" value="1" <?= $filtres['echues'] ? 'checked' : '' ?>> Échues uniquement</label>
    <button type="submit">Appliquer</button>
    <a href="/factures">Réinitialiser</a>
</form>

<?php if (!$factures): ?>
    <p>Aucune facture ne correspond à cette recherche.</p>
<?php else: ?>
    <p><?= $h($total) ?> facture(s)</p>
    <div class="tableau">
        <table>
            <thead><tr><th>Numéro</th><th>Client</th><th>Commande</th><th>Émission</th><th>Échéance</th><th>Statut</th><th>Total</th><th>Payé</th><th>Reste</th></tr></thead>
            <tbody>
            <?php foreach ($factures as $facture): ?>
                <tr>
                    <td><a href="<?= $h($url('/' . $facture['id_facture'], ['page' => $page])) ?>"><?= $h($facture['numero']) ?></a></td>
                    <td><?= $h($facture['client']) ?></td>
                    <td><?= $h($facture['commande']) ?></td>
                    <td><?= $h($facture['date_facture'] ?? '—') ?></td>
                    <td><?= $h($facture['date_echeance'] ?? '—') ?></td>
                    <td>
                        <?= $h(Facture::STATUTS[$facture['statut']]) ?>
                        <?php if (Facture::estEchue($facture)): ?><span class="facture-echue"><span aria-hidden="true">⚠</span> Échue</span><?php endif; ?>
                    </td>
                    <td><?= $h($facture['total']) ?></td>
                    <td><?= $h($facture['paye']) ?></td>
                    <td><?= $h($facture['reste']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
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
