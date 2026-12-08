<p>Générer un brouillon pour la commande <strong><?= $h($commande['numero']) ?></strong> de <?= $h($commande['client']) ?> ?</p>
<p>Les quantités et les prix des lignes seront repris de la commande.</p>
<form method="post" action="<?= $h($url('/nouveau/' . $commande['id_commande'])) ?>" data-envoi-unique class="actions">
    <input type="hidden" name="csrf" value="<?= $h($jeton) ?>">
    <button type="submit" data-attente="Génération…">Générer le brouillon</button>
    <a href="/commandes/<?= $h($commande['id_commande']) ?>">Retour à la commande</a>
</form>
