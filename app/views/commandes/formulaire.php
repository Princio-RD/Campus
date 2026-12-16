<?php
$chemin = $id === null ? '/nouveau' : '/' . $id . '/modifier';
$clientActuelDisponible = $commande && in_array((int) $commande['id_client'], array_map('intval', array_column($clients, 'id_client')), true);
?>
<form method="post" action="<?= $h($url($chemin)) ?>" data-envoi-unique class="formulaire">
    <input type="hidden" name="csrf" value="<?= $h($jeton) ?>">
    <label for="client">Client (obligatoire)</label>
    <select id="client" name="client" required <?= isset($erreurs['client']) ? 'aria-invalid="true" aria-describedby="client-erreur"' : '' ?>>
        <option value="">Sélectionner un client</option>
        <?php if ($commande && !$clientActuelDisponible): ?>
            <option value="<?= $h($commande['id_client']) ?>" <?= (string) $valeurs['client'] === (string) $commande['id_client'] ? 'selected' : '' ?>>
                <?= $h($commande['client']) ?> (client actuel inactif)
            </option>
        <?php endif; ?>
        <?php foreach ($clients as $client): ?>
            <option value="<?= $h($client['id_client']) ?>" <?= (string) $valeurs['client'] === (string) $client['id_client'] ? 'selected' : '' ?>>
                <?= $h($client['nom']) ?> (<?= $h($client['reference']) ?>)
            </option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($erreurs['client'])): ?><p id="client-erreur" role="alert"><?= $h($erreurs['client']) ?></p><?php endif; ?>
    <label for="date">Date (obligatoire)</label>
    <input id="date" type="date" name="date" value="<?= $h($valeurs['date']) ?>" required
           <?= isset($erreurs['date']) ? 'aria-invalid="true" aria-describedby="date-erreur"' : '' ?>>
    <?php if (isset($erreurs['date'])): ?><p id="date-erreur" role="alert"><?= $h($erreurs['date']) ?></p><?php endif; ?>
    <label for="observation">Observation</label>
    <textarea id="observation" name="observation" rows="4" cols="36"
              <?= isset($erreurs['observation']) ? 'aria-invalid="true" aria-describedby="observation-erreur"' : '' ?>><?= $h($valeurs['observation']) ?></textarea>
    <?php if (isset($erreurs['observation'])): ?><p id="observation-erreur" role="alert"><?= $h($erreurs['observation']) ?></p><?php endif; ?>
    <p class="actions">
        <button type="submit" data-attente="Enregistrement…">Enregistrer le brouillon</button>
        <a href="<?= $h($url($id === null ? '' : '/' . $id)) ?>">Annuler</a>
    </p>
</form>
