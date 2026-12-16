<?php if (isset($erreurs['general'])): ?><p role="alert"><?= $h($erreurs['general']) ?></p><?php endif; ?>
<?php if (!$factures): ?>
    <p>Aucune facture émise ou partiellement payée avec un solde dû.</p>
    <a href="<?= $h($url()) ?>">Retour à la liste</a>
<?php else: ?>
    <form method="post" action="<?= $h($url('/nouveau')) ?>" data-envoi-unique class="formulaire">
        <input type="hidden" name="csrf" value="<?= $h($jeton) ?>">
        <label for="facture">Facture (obligatoire)</label>
        <select id="facture" name="facture" required <?= isset($erreurs['facture']) ? 'aria-invalid="true" aria-describedby="facture-erreur"' : '' ?>>
            <option value="">Sélectionner une facture</option>
            <?php foreach ($factures as $facture): ?>
                <option value="<?= $h($facture['id_facture']) ?>" <?= (string) $saisie['facture'] === (string) $facture['id_facture'] ? 'selected' : '' ?>>
                    <?= $h($facture['numero']) ?> · <?= $h($facture['client']) ?> · Reste <?= $h($facture['reste']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($erreurs['facture'])): ?><p id="facture-erreur" role="alert"><?= $h($erreurs['facture']) ?></p><?php endif; ?>

        <label for="montant">Montant (obligatoire)</label>
        <input id="montant" type="number" name="montant" min="1" step="1" required value="<?= $h($saisie['montant']) ?>"
               <?= isset($erreurs['montant']) ? 'aria-invalid="true" aria-describedby="montant-erreur"' : '' ?>>
        <?php if (isset($erreurs['montant'])): ?><p id="montant-erreur" role="alert"><?= $h($erreurs['montant']) ?></p><?php endif; ?>

        <label for="mode">Mode de paiement (obligatoire)</label>
        <select id="mode" name="mode" required <?= isset($erreurs['mode']) ? 'aria-invalid="true" aria-describedby="mode-erreur"' : '' ?>>
            <option value="">Sélectionner un mode</option>
            <?php foreach (Paiement::MODES as $code => $libelle): ?>
                <option value="<?= $h($code) ?>" <?= $saisie['mode'] === $code ? 'selected' : '' ?>><?= $h($libelle) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($erreurs['mode'])): ?><p id="mode-erreur" role="alert"><?= $h($erreurs['mode']) ?></p><?php endif; ?>

        <label for="date">Date (obligatoire)</label>
        <input id="date" type="date" name="date" required max="<?= $h(date('Y-m-d')) ?>" value="<?= $h($saisie['date']) ?>"
               <?= isset($erreurs['date']) ? 'aria-invalid="true" aria-describedby="date-erreur"' : '' ?>>
        <?php if (isset($erreurs['date'])): ?><p id="date-erreur" role="alert"><?= $h($erreurs['date']) ?></p><?php endif; ?>

        <p class="actions">
            <button type="submit" data-attente="Enregistrement…">Enregistrer</button>
            <a href="<?= $h($url()) ?>">Retour à la liste</a>
        </p>
    </form>
<?php endif; ?>
