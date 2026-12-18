<?php helper('form');
?>

<?= form_open($actionForfait ?? 'gererfrais/maj_fraisforfait', [], $champsForfait ?? []) ?>

<div class="corpsForm">
    <?php foreach ($fraisforfait as $unff): ?>
        <p>
            <?= form_label($unff['libelle'] . ' : ', 'nb' . $unff['idfraisforfait']) ?>
            <?= form_input([
                'type' => 'number',
                'name' => 'lesFrais[' . $unff['idfraisforfait'] . ']',
                'id' => 'nb' . $unff['idfraisforfait'],
                'maxlength' => '4',
                'size' => '4',
                'min' => '0',
                'step' => '1',
                'required' => 'required',
                'max' => '1000',
                'value' => old('lesFrais[' . $unff['idfraisforfait'] . ']', $unff['quantite']),
                'style' => 'text-align: right'
            ]) ?>
        </p>
    <?php endforeach; ?>
</div>

<div class="piedForm">
    <p>
        <?= form_submit('btnValider', $libelleBoutonForfait ?? 'Valider', ['class' => 'bouton']) ?>
        <?= form_reset('btnEffacer', 'Effacer', ['class' => 'bouton']) ?>
    </p>
</div>

<?= form_close() ?>

<script>
    // Seuls les chiffres sont acceptés dans les quantités (frappe et copier-coller)
    document.querySelectorAll('input[name^="lesFrais"]').forEach(function (champ) {
        champ.addEventListener('keydown', function (e) {
            // Bloque tout caractère imprimable qui n'est pas un chiffre (lettres, e, +, -, point, virgule)
            if (e.key.length === 1 && !/[0-9]/.test(e.key) && !e.ctrlKey && !e.metaKey) {
                e.preventDefault();
            }
        });
        champ.addEventListener('paste', function (e) {
            var texte = (e.clipboardData || window.clipboardData).getData('text');
            if (!/^[0-9]+$/.test(texte)) {
                e.preventDefault();
            }
        });
    });
</script>