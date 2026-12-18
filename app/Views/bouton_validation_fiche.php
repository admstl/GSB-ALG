<?= form_open('validationfrais/valider', [], ['idFiche' => (string) $idFiche]) ?>

<div class="corpsForm">
    <p>
        <?= form_label('Nombre de justificatifs : ', 'nbJustificatifs') ?>
        <?= form_input([
            'type'     => 'number',
            'name'     => 'nbJustificatifs',
            'id'       => 'nbJustificatifs',
            'min'      => '0',
            'required' => 'required',
            'value'    => (string) $fiche['nbJustificatifs'],
        ]) ?>
    </p>
</div>

<div class="piedForm">
    <p>
        <?= form_submit('btnValiderFiche', 'Valider la fiche', ['class' => 'bouton', 'onclick' => "return confirm('Valider définitivement cette fiche ?');"]) ?>
    </p>
</div>

<?= form_close() ?>