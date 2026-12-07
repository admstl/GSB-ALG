<?php helper('form');
$validation = session('validation');
?>

<div id="sousContenu">
    <?php
    echo form_open(site_url('gestionmdp/modifiermdp'));
    ?>
    <div class="corpsForm">
        <p>
            <?= form_label('Mot de passe actuel*', 'pwdMdpActuel') ?>
            <?= form_password([
                'name' => 'pwdMdpActuel',
                'id' => 'pwdMdpActuel',
                'maxlength' => 45,
                'size' => 15,
                'value' => old('pwdMdpActuel')
            ]) ?>
            <?php if (isset($validation) && $validation->hasError('pwdMdpActuel')): ?>
                <span class="erreurSaisie"><?= esc($validation->getError('pwdMdpActuel')) ?></span>
            <?php endif; ?>
        </p>

        <p>
            <?= form_label('Nouveau mot de passe*', 'pwdMdpNouveau') ?>
            <?= form_password([
                'name' => 'pwdMdpNouveau',
                'id' => 'pwdMdpNouveau',
                'maxlength' => 45,
                'size' => 15
            ]) ?>
            <?php if (isset($validation) && $validation->hasError('pwdMdpNouveau')): ?>
                <span class="erreurSaisie"><?= esc($validation->getError('pwdMdpNouveau')) ?></span>
            <?php endif; ?>
        </p>

        <p>
            <?= form_label('Confirmer le nouveau mot de passe*', 'pwdMdpConfirm') ?>
            <?= form_password([
                'name' => 'pwdMdpConfirm',
                'id' => 'pwdMdpConfirm',
                'maxlength' => 45,
                'size' => 15
            ]) ?>
            <?php if (isset($validation) && $validation->hasError('pwdMdpConfirm')): ?>
                <span class="erreurSaisie"><?= esc($validation->getError('pwdMdpConfirm')) ?></span>
            <?php endif; ?>
        </p>
    </div>

    <div class="piedForm">
        <p>
            <?= form_submit('btnValider', 'Valider', ['class' => 'bouton']) ?>
            <?= form_reset('btnEffacer', 'Effacer', ['class' => 'bouton']) ?>
        </p>
    </div>

    <?= form_close(); ?>

</div>