<h4>Descriptif des éléments hors forfait</h4>

<table class="listeLegere">
    <tr>
        <th class="date">Date</th>
        <th class="libelle">Libellé</th>
        <th class="montant">Montant</th>
        <th class="action">Refuser</th>
        <th class="action">Reporter</th>
    </tr>

    <?php if (empty($fraishorsforfait)): ?>
        <tr><td colspan="5">Aucun frais hors forfait</td></tr>
    <?php endif; ?>

    <?php foreach ($fraishorsforfait as $unfhf): ?>
        <tr>
            <td><?= esc($unfhf['dateFraisFR']) ?></td>
            <td class="libelle"><?= esc($unfhf['libelle']) ?></td>
            <td class="montant"><?= esc($unfhf['montantFormate']) ?></td>
            <?php $champs = ['idFiche' => (string) $idFiche, 'idLigne' => (string) $unfhf['idLigneFHF']]; ?>
            <td>
                <?php if (!$unfhf['estRefuse']): ?>
                    <?= form_open('validationfrais/refuser', ['style' => 'display:inline'], $champs) ?>
                        <input type="image" src="<?= base_url('assets/images/icon-supprimer.png') ?>"
                               alt="Refuser" title="Refuser ce frais"
                               onclick="return confirm('Refuser ce frais ?');" />
                    <?= form_close() ?>
                <?php endif; ?>
            </td>
            <td>
                <?php if (!$unfhf['estRefuse']): ?>
                    <?= form_open('validationfrais/reporter', ['style' => 'display:inline'], $champs) ?>
                        <input type="image" src="<?= base_url('assets/images/redo.png') ?>"
                               alt="Reporter" title="Reporter ce frais au mois suivant"
                               onclick="return confirm('Reporter ce frais au mois suivant ?');" />
                    <?= form_close() ?>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
</table>

<h4>Récapitulatif des montants</h4>

<table class="listeLegere">
    <tr>
        <th class="libelle">Désignation</th>
        <th class="montant">Montant</th>
    </tr>
    <tr>
        <td class="libelle">Total des frais forfaitisés</td>
        <td class="montant"><?= esc($totalForfait) ?> &#8364;</td>
    </tr>
    <tr>
        <td class="libelle">Total des frais hors forfait (hors frais refusés)</td>
        <td class="montant"><?= esc($totalHorsForfait) ?> &#8364;</td>
    </tr>
    <tr>
        <td class="libelle"><strong>Total à rembourser</strong></td>
        <td class="montant"><strong><?= esc($totalGeneral) ?> &#8364;</strong></td>
    </tr>
</table>

<?= form_open('validationfrais/valider', [], ['idFiche' => (string) $idFiche]) ?>

<div class="piedForm">
    <p>
        Une fois validée, la fiche n'est plus modifiable.
        <?= form_submit('btnValiderFiche', 'Valider la fiche', ['class' => 'bouton', 'onclick' => "return confirm('Valider définitivement cette fiche ?');"]) ?>
    </p>
</div>

<?= form_close() ?>