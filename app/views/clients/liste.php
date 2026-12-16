<p><a href="<?= $h($url('/nouveau')) ?>">Nouveau client</a></p>

<form action="/clients" method="get" class="filtres">
    <label>Recherche
        <input type="search" name="q" value="<?= $h($filtres['q']) ?>"
               placeholder="Nom, référence, téléphone ou e-mail">
    </label>
    <label>Statut
        <select name="actif">
            <option value="">Tous les statuts</option>
            <option value="1" <?= $filtres['actif'] === '1' ? 'selected' : '' ?>>Actifs</option>
            <option value="0" <?= $filtres['actif'] === '0' ? 'selected' : '' ?>>Inactifs</option>
        </select>
    </label>
    <label>Tri
        <select name="tri">
            <?php foreach (['nom' => 'Nom (A–Z)', 'nom-desc' => 'Nom (Z–A)', 'reference' => 'Référence', 'recent' => 'Plus récents'] as $valeur => $libelle): ?>
                <option value="<?= $h($valeur) ?>" <?= $filtres['tri'] === $valeur ? 'selected' : '' ?>><?= $h($libelle) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">Appliquer</button>
    <a href="/clients">Réinitialiser</a>
</form>

<?php if (!$clients): ?>
    <p>Aucun client ne correspond à cette recherche.</p>
<?php else: ?>
    <p><?= $h($total) ?> client(s)</p>
    <div class="tableau">
        <table>
            <thead><tr><th>Référence</th><th>Nom</th><th>Téléphone</th><th>E-mail</th><th>Statut</th></tr></thead>
            <tbody>
            <?php foreach ($clients as $client): ?>
                <tr>
                    <td><?= $h($client['reference']) ?></td>
                    <td><a href="<?= $h($url('/' . $client['id_client'], ['page' => $page])) ?>"><?= $h($client['nom']) ?></a></td>
                    <td><?= $h($client['telephone'] ?? '—') ?></td>
                    <td><?= $h($client['email'] ?? '—') ?></td>
                    <td><?= $client['actif'] ? 'Actif' : 'Inactif' ?></td>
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
