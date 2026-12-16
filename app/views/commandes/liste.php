<p><a href="<?= $h($url('/nouveau')) ?>">Nouvelle commande</a></p>

<form action="/commandes" method="get" class="filtres">
    <label>Recherche
        <input type="search" name="q" value="<?= $h($filtres['q']) ?>" placeholder="Numéro, client ou utilisateur">
    </label>
    <label>Statut
        <select name="statut">
            <option value="">Tous les statuts</option>
            <?php foreach (Commande::STATUTS as $statut): ?>
                <option value="<?= $h($statut) ?>" <?= $filtres['statut'] === $statut ? 'selected' : '' ?>><?= $h($statuts[$statut]) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Client
        <select name="client">
            <option value="">Tous les clients</option>
            <?php foreach ($clients as $client): ?>
                <option value="<?= $h($client['id_client']) ?>" <?= $filtres['client'] === (int) $client['id_client'] ? 'selected' : '' ?>>
                    <?= $h($client['nom']) ?> (<?= $h($client['reference']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Date <input type="date" name="date" value="<?= $h($filtres['date']) ?>"></label>
    <?php if ($gestionnaire): ?>
        <label>Utilisateur
            <select name="utilisateur">
                <option value="">Tous les utilisateurs</option>
                <?php foreach ($utilisateurs as $utilisateur): ?>
                    <option value="<?= $h($utilisateur['id_utilisateur']) ?>" <?= $filtres['utilisateur'] === (int) $utilisateur['id_utilisateur'] ? 'selected' : '' ?>>
                        <?= $h($utilisateur['login']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
    <?php endif; ?>
    <label>Tri
        <select name="tri">
            <?php foreach (['date' => 'Plus récentes', 'date-asc' => 'Plus anciennes', 'numero' => 'Numéro', 'client' => 'Client', 'total' => 'Total décroissant'] as $valeur => $libelle): ?>
                <option value="<?= $h($valeur) ?>" <?= $filtres['tri'] === $valeur ? 'selected' : '' ?>><?= $h($libelle) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">Appliquer</button>
    <a href="/commandes">Réinitialiser</a>
</form>

<?php if (!$commandes): ?>
    <p>Aucune commande ne correspond à cette recherche.</p>
<?php else: ?>
    <p><?= $h($total) ?> commande(s)</p>
    <div class="tableau">
        <table>
            <thead><tr><th>Numéro</th><th>Client</th><th>Utilisateur</th><th>Date</th><th>Statut</th><th>Total</th></tr></thead>
            <tbody>
            <?php foreach ($commandes as $commande): ?>
                <tr>
                    <td><a href="<?= $h($url('/' . $commande['id_commande'], ['page' => $page])) ?>"><?= $h($commande['numero']) ?></a></td>
                    <td><?= $h($commande['client']) ?></td>
                    <td><?= $h($commande['login']) ?></td>
                    <td><?= $h($commande['date_commande']) ?></td>
                    <td><?= $h($statuts[$commande['statut']]) ?></td>
                    <td><?= $h($commande['total']) ?></td>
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
