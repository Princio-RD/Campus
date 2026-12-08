<?php $chemin = '/' . $facture['id_facture']; ?>
<p>Facture <strong><?= $h($facture['numero']) ?></strong> · <?= $h($facture['client']) ?></p>
<?php if ($action === 'supprimer'): ?>
    <p>Confirmer la suppression du brouillon et de ses lignes ?</p>
<?php elseif ($action === 'emettre'): ?>
    <p>La date d’émission sera celle d’aujourd’hui. L’échéance doit être égale ou postérieure à cette date.</p>
<?php endif; ?>

<form method="post" action="<?= $h($url($chemin . '/' . $action)) ?>" data-envoi-unique class="formulaire">
    <input type="hidden" name="csrf" value="<?= $h($jeton) ?>">
    <?php if ($action !== 'supprimer'): ?>
        <label for="echeance">Échéance<?= $action === 'emettre' ? ' (obligatoire)' : '' ?></label>
        <input id="echeance" type="date" name="echeance" value="<?= $h($valeurs['echeance']) ?>"
               <?= $action === 'emettre' ? 'required min="' . $h(date('Y-m-d')) . '"' : '' ?>
               <?= isset($erreurs['echeance']) ? 'aria-invalid="true" aria-describedby="echeance-erreur"' : '' ?>>
        <?php if (isset($erreurs['echeance'])): ?><p id="echeance-erreur" role="alert"><?= $h($erreurs['echeance']) ?></p><?php endif; ?>
    <?php endif; ?>
    <?php if ($action === 'modifier'): ?>
        <label for="observation">Observation</label>
        <textarea id="observation" name="observation" rows="4" cols="36"
                  <?= isset($erreurs['observation']) ? 'aria-invalid="true" aria-describedby="observation-erreur"' : '' ?>><?= $h($valeurs['observation']) ?></textarea>
        <?php if (isset($erreurs['observation'])): ?><p id="observation-erreur" role="alert"><?= $h($erreurs['observation']) ?></p><?php endif; ?>
    <?php endif; ?>
    <p class="actions">
        <button type="submit" data-attente="Envoi…"><?= $h($titre) ?></button>
        <a href="<?= $h($url($chemin)) ?>">Retour à la facture</a>
    </p>
</form>
