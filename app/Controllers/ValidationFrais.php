<?php

namespace App\Controllers;

use App\Models\GsbModel;
use App\Libraries\Gsb_lib;

/** Validation des fiches de frais par les comptables */
class ValidationFrais extends BaseController
{
    protected Gsb_lib $gsb_lib;
    protected GsbModel $gsb_model;

    public function __construct()
    {
        helper(['url', 'form']);

        $this->gsb_lib = new Gsb_lib();
        $this->gsb_model = new GsbModel();
    }

    /** Affiche la fiche demandée, ou la première fiche clôturée */
    public function index()
    {
        if (!$this->est_comptable()) {
            return redirect()->to('/');
        }

        $fiches = $this->gsb_model->get_fichesfrais('CL');

        $page = view('structures/page_entete')
            . view('structures/messages', empty($fiches) ? ['infos' => ['Toutes les fiches de frais ont été validées']] : [])
            . view('sommaire')
            . view('structures/contenu_entete', ['titre' => 'Validation des fiches de frais']);

        if (!empty($fiches)) {
            $fiche = $this->choisir_fiche($fiches);
            $page .= $this->vue_selection($fiches, $fiche) . $this->vue_fiche($fiche);
        }

        return $page . view('structures/page_pied');
    }

    /** Traite les deux listes déroulantes (visiteur, puis mois) */
    public function selectionner()
    {
        if (!$this->est_comptable()) {
            return redirect()->to('/');
        }

        $idFiche = $this->request->getPost('lstFiches');
        $parametres = $idFiche !== null
            ? ['idFiche' => $idFiche]
            : ['visiteur' => $this->request->getPost('lstVisiteurs')];

        return redirect()->to('validationfrais?' . http_build_query($parametres));
    }

    /** Enregistre les quantités des frais forfaitisés */
    public function maj_fraisforfait()
    {
        return $this->traiter(function (int $idFiche): bool {
            $lesFrais = $this->request->getPost('lesFrais');
            if (!is_array($lesFrais) || empty($lesFrais)) {
                return false;
            }
            foreach ($lesFrais as $quantite) {
                if (!is_string($quantite) || !ctype_digit($quantite) || (int) $quantite > 1000) {
                    return false;
                }
            }
            return $this->gsb_model->maj_frais_forfait($idFiche, $lesFrais);
        }, 'La modification a été prise en compte', 'Valeur numérique attendue (entre 0 et 1000)');
    }

    /** Refuse un frais hors forfait */
    public function refuser()
    {
        return $this->traiter(
            fn (int $idFiche): bool => $this->gsb_model->refuser_frais_hors_forfait((int) $this->request->getPost('idLigne'), $idFiche),
            'Le frais hors forfait a été refusé',
            'Impossible de refuser ce frais'
        );
    }

    /** Reporte un frais hors forfait */
    public function reporter()
    {
        return $this->traiter(
            fn (int $idFiche): bool => $this->gsb_model->reporter_frais_hors_forfait((int) $this->request->getPost('idLigne'), $idFiche),
            'Le frais hors forfait a été reporté',
            'Impossible de reporter ce frais'
        );
    }

    /** Valide la fiche (CL vers VA) */
    public function valider()
    {
        return $this->traiter(
            fn (int $idFiche): bool => $this->gsb_model->valider_fiche_frais($idFiche),
            'La fiche de frais a été validée',
            'Impossible de valider la fiche'
        );
    }

    private function est_comptable(): bool
    {
        return session()->get('isLoggedIn') && session()->get('role') === 'COMP';
    }

    /**
     * Contrôles communs aux actions : rôle comptable et fiche clôturée,
     * puis redirection avec un message
     */
    private function traiter(callable $action, string $succes, string $echec)
    {
        if (!$this->est_comptable()) {
            return redirect()->to('/');
        }

        $idFiche = (int) $this->request->getPost('idFiche');
        $fiche = $this->gsb_model->get_fiche($idFiche);
        if ($fiche === null || $fiche['idEtat'] !== 'CL') {
            return redirect()->to('validationfrais')->with('erreurs', "Cette fiche n'est pas à l'état clôturé");
        }

        $ok = $action($idFiche);

        return redirect()->to('validationfrais?idFiche=' . $idFiche)
            ->with($ok ? 'infos' : 'erreurs', $ok ? $succes : $echec);
    }

    /** Fiche choisie par son identifiant, sinon par visiteur, sinon la première */
    private function choisir_fiche(array $fiches): array
    {
        $idFiche = $this->request->getGet('idFiche');
        $idVisiteur = $this->request->getGet('visiteur');

        foreach ($fiches as $fiche) {
            if ((string) $fiche['idFiche'] === $idFiche || $fiche['idVisiteur'] === $idVisiteur) {
                return $fiche;
            }
        }
        return $fiches[0];
    }

    /** Liste des visiteurs, puis liste de leurs mois clôturés */
    private function vue_selection(array $fiches, array $courante): string
    {
        $visiteurs = [];
        $mois = [];
        foreach ($fiches as $fiche) {
            $visiteurs[$fiche['idVisiteur']] = $fiche['visiteur'];
            if ($fiche['idVisiteur'] === $courante['idVisiteur']) {
                $mois[$fiche['idFiche']] = $this->gsb_lib->get_nom_mois($fiche['mois']) . ' ' . $fiche['annee'];
            }
        }
        asort($visiteurs);

        return view('structures/souscontenu_entete', ['sc_titre' => 'Visiteur et mois à sélectionner :'])
            . view('liste_deroulante', [
                'lst_action'  => 'validationfrais/selectionner',
                'lst_id'      => 'lstVisiteurs',
                'lst_label'   => 'Visiteur',
                'lst_contenu' => $visiteurs,
                'lst_select'  => $courante['idVisiteur'],
            ])
            . view('liste_deroulante', [
                'lst_action'  => 'validationfrais/selectionner',
                'lst_id'      => 'lstFiches',
                'lst_label'   => 'Mois',
                'lst_contenu' => $mois,
                'lst_select'  => $courante['idFiche'],
            ])
            . view('structures/souscontenu_pied');
    }

    /** Détail modifiable de la fiche sélectionnée */
    private function vue_fiche(array $courante): string
    {
        $idFiche = (int) $courante['idFiche'];

        $fiche = $this->gsb_model->get_les_infos_ficheFrais($idFiche);
        $fiche['dateModifFr'] = $this->gsb_lib->date_vers_francais($fiche['dateModif']);

        // Le montant n'est enregistré qu'à la validation : on affiche le total calculé
        $totalForfait = $this->gsb_model->calculer_total_forfait($idFiche);
        $totalHorsForfait = $this->gsb_model->calculer_total_hors_forfait($idFiche);

        $fiche['montantFormate'] = $this->gsb_lib->format_montant($totalForfait + $totalHorsForfait);

        $lignes = $this->gsb_model->get_les_frais_hors_forfait($idFiche);
        foreach ($lignes as &$ligne) {
            $ligne['dateFraisFR'] = $this->gsb_lib->date_vers_francais($ligne['dateFrais']);
            $ligne['montantFormate'] = $this->gsb_lib->format_montant($ligne['montant']);
            $ligne['estRefuse'] = str_starts_with((string) $ligne['libelle'], GsbModel::PREFIXE_REFUS);
        }
        unset($ligne);

        $data = [
            'sc_titre'         => 'Fiche de frais de ' . $courante['visiteur'] . ' :',
            'fiche'            => $fiche,
            'idFiche'          => $idFiche,
            'fraisforfait'     => $this->gsb_model->get_les_frais_forfait($idFiche),
            'fraishorsforfait' => $lignes,
            'actionForfait'    => 'validationfrais/maj_fraisforfait',
            'champsForfait'    => ['idFiche' => (string) $idFiche],
            'libelleBoutonForfait' => 'Enregistrer les quantités',
            'totalForfait'     => $this->gsb_lib->format_montant($totalForfait),
            'totalHorsForfait' => $this->gsb_lib->format_montant($totalHorsForfait),
            'totalGeneral'     => $this->gsb_lib->format_montant($totalForfait + $totalHorsForfait),
        ];

        return view('structures/souscontenu_entete', $data)
            . view('etat_fiche', $data)
            . view('fraisforfait_edit', $data)
            . view('fraishorsforfait_validation', $data)
            . view('structures/souscontenu_pied');
    }
}