<?php

if (! function_exists('getMenus')) {
    function getMenus(string $idRole)
    {
        $menus = [
            "VISI" => [

                ['accueil', 'Accueil', ['title' => 'Accueil']],
                ['gererfrais', 'Saisie fiche de frais', ['title' => 'Saisie fiche de frais']],
                ['etatfrais', 'Mes fiches de frais', ['title' => 'Consultation de mes fiches de frais']],
                ['gestionmdp', 'Modifier le mot de passe', ['title' => 'Modification du mot de passe']]
            ],
            "COMP" => [
                ['accueil', 'Accueil', ['title' => 'Accueil']],
                ['validationfrais', 'Valider fiche de frais', ['title' => 'Validation des fiches de frais']],
                ['remboursementfrais', 'Remboursement fiche de frais', ['title' => 'Remboursement des fiches']],
                ['gestionmdp', 'Modifier le mot de passe', ['title' => 'Modification du mot de passe']]
            ]
        ];
        return $menus[$idRole];
    }
}