<?php

if (! function_exists('getMenus')) {
    function getMenus(string $idRole)
    {
        $menus = [
            "VISI" => [

                ['accueil', 'Accueil', ['title' => 'Accueil']],
                ['gererfrais', 'Saisie fiche de frais', ['title' => 'Saisie fiche de frais']],
                ['etatfrais', 'Mes fiches de frais', ['title' => 'Consultation de mes fiches de frais']]
            ],
            "COMP" => [
                ['accueil', 'Accueil', ['title' => 'Accueil']],
                ['etatfrais', 'Valider fiche de frais', ['title' => 'Validation des fiches de frais']],
                ['remboursementfrais', 'Remboursement fiche de frais', ['title' => 'Remboursement des fiches']]
            ]
        ];
        return $menus[$idRole];
    }
}
