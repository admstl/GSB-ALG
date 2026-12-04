<?php
$session = session();
<<<<<<< HEAD
$idRole = $session->get('role');
$menus = getMenus($idRole);
=======
$menusVisiteur = getMenusVisiteur();
$menusComptable = getMenusComptable();
>>>>>>> RemboursementFrais
?>

<div id="menuGauche">
    <div id="infosUtil">
        <div id="user">
            <img src="<?= base_url('assets/images/UserIcon.png') ?>" alt="Utilisateur" />
        </div>
        <div id="infos">
            <h2><?= esc($session->get('prenom') . ' ' . $session->get('nom')) ?></h2>
            <h3><?= esc($session->get('libelleRole')) ?></h3>
        </div>
        <ul class="menuList">
            <li>
                <?= anchor('connexion/deconnexion', 'Déconnexion', ['title' => 'Se déconnecter']) ?>
            </li>
        </ul>
    </div>

<<<<<<< HEAD

    <ul id="menuPrincipal" class="menuList">
        <?php foreach ($menus as $item): ?>
            <li>
                <?= anchor($item[0], $item[1], $item[2]) ?>
            </li>
        <?php endforeach; ?>
    </ul>

=======
    <?php if ($session->get('libelleRole') === "Visiteur"): ?>
        <ul id="menuPrincipal" class="menuList">
            <?php foreach ($menusVisiteur as $item): ?>
                <li>
                    <?= anchor($item[0], $item[1], $item[2]) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif;?>
    <?php if ($session->get('libelleRole') === "Comptable"): ?>
        <ul id="menuPrincipal" class="menuList">
            <?php foreach ($menusComptable as $item): ?>
                <li>
                    <?= anchor($item[0], $item[1], $item[2]) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

>>>>>>> RemboursementFrais
</div>