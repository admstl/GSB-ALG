<!-- <div class="piedForm">
    <?= form_open('remboursementfrais/rembourser') ?>
        <input type="hidden" name="idFiche" value="<?= esc($idFiche) ?>">
        <p>
            <input id="ok" type="submit" value="Valider le remboursement" size="20" 
                   onclick="return confirm('Confirmez-vous la mise en paiement (remboursement) de cette fiche de frais ?');" />
        </p>
    <?= form_close() ?>
</div> -->

<div class="piedForm">
    <?= form_open(site_url('remboursementfrais/valider')) ?>
        <?= form_hidden('idFiche', $idFiche) ?>
        <input type="submit" class="bouton" value="Rembourser" onclick="return confirm('Passer cette fiche à l\'état Remboursée ?');" />
    <?= form_close() ?>
</div>
<div class="piedForm">
    <a href=""><p>Valider</p></a>
</div>