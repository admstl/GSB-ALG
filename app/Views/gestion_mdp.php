<?php helper('form');
$validation = session('validation');
?>

<div id="sousContenu">
    <?php
    echo form_open(site_url('connexion/valider'));
    ?>
    <div class="corpsForm">
        <p>
            <?= form_label('Mot de passe actuel*', 'pwdMdp') ?>
            <?= form_password([
                'name' => 'pwdMdp',
                'id' => 'pwdMdp',
                'maxlength' => 45,
                'size' => 15
            ]) ?>
            <?php if (isset($validation) && $validation->hasError('pwdMdp')): ?>
                <span class="erreurSaisie"><?= esc($validation->getError('pwdMdp')) ?></span>
            <?php endif; ?>

<!-- TODO: champ nouveau mot de passe -->
        </p>

        </p>

<!-- TODO: champ confirmer le nouveau mot de passe -->
        </p>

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