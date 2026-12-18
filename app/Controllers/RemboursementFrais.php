<?php

namespace App\Controllers;

use App\Models\GsbModel;
use App\Libraries\Gsb_lib;

class RemboursementFrais extends BaseController
{
    private ?string $id_fiche = null;
    protected Gsb_lib $gsb_lib;
    protected GsbModel $gsb_model;

    public function __construct()
    {
        helper(['url', 'form']);

        $this->gsb_lib = new Gsb_lib();
        $this->gsb_model = new GsbModel();
    }

    
    /**
     * Méthode par défaut
     */
    public function index()
    {
        /**
         * Vérifie si l’utilisateur est connecté
         */
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/');
        }

        $this->id_fiche = null;
        return $this->commun();
    }

    /**
     * Sélection d’une fiche de frais depuis la liste déroulante
     */
    public function selectionner_fichesfrais()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/');
        }

        $this->id_fiche = $this->request->getPost('lstFiches');
        return $this->commun();
    }

    /**
     * Passe la fiche de l'état 'VA' (Validée) à 'RB' (Remboursée)
     */
    public function rembourser()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/');
        }

        $idFiche = $this->request->getPost('idFiche');
        if (!empty($idFiche)) {
            $this->gsb_model->maj_etat_fiche_frais($idFiche, 'RB');
            return redirect()->to('remboursementfrais')->with('infos', "La fiche de frais a bien été mise en paiement (remboursée).");
        }

        return redirect()->to('remboursementfrais');
    }

    /**
     * Traitement commun pour affichage de la page
     */
    private function commun()
    {
        /**
         * Récupération des fiches validées ('VA')
         */
        $les_fichesfrais = $this->gsb_model->get_fichesfrais('VA');

        if (count($les_fichesfrais) == 0) {
            return redirect()->to('sommaire')->with('erreurs', "Aucune fiche de frais validée n'est en attente de remboursement.");
        }

        echo view('structures/page_entete');
        echo view('structures/messages');
        echo view('sommaire');

        $data['titre'] = "Suivi du remboursement des fiches de frais";
        echo view('structures/contenu_entete', $data);

        /**
         * Par défaut, on sélectionne la première fiche de la liste
         */
        if (!isset($this->id_fiche)) {
            $this->id_fiche = (string) $les_fichesfrais[0]['idFiche'];
        }

        /**
         * Préparation de la liste déroulante (clé = idFiche, valeur = Nom Prénom - Mois Année)
         */
        $options = [];
        $infosFicheCourante = null;

        foreach ($les_fichesfrais as $une_fichefrais) {
            $nom_mois = $this->gsb_lib->get_nom_mois($une_fichefrais['mois']);
            $libelle = $une_fichefrais['visiteur'] . " - " . $nom_mois . " " . $une_fichefrais['annee'];
            $options[$une_fichefrais['idFiche']] = $libelle;

            /**
             * On mémorise les infos de la fiche sélectionnée pour le titre de section
             */
            if ((string) $une_fichefrais['idFiche'] === $this->id_fiche) {
                $infosFicheCourante = $une_fichefrais;
            }
        }

        $data['lst_contenu'] = $options;
        $data['lst_select'] = $this->id_fiche;
        $data['lst_action'] = 'remboursementfrais/selectionner';
        $data['lst_id'] = 'lstFiches';
        $data['lst_label'] = 'Fiche validée';
        $data['sc_titre'] = 'Fiche de frais à sélectionner :';

        echo view('structures/souscontenu_entete', $data);
        echo view('liste_deroulante', $data);
        echo view('structures/souscontenu_pied');

        /**
         * Titre de la fiche sélectionnée
         */
        $nom_mois_courant = $this->gsb_lib->get_nom_mois($infosFicheCourante['mois']);
        $data['sc_titre'] = 'Fiche de frais de ' . $infosFicheCourante['visiteur'] . ' (' . $nom_mois_courant . ' ' . $infosFicheCourante['annee'] . ') :';

        echo view('structures/souscontenu_entete', $data);

        /**
         * Zone état
         */
        $detailFiche = $this->gsb_model->get_les_infos_ficheFrais($this->id_fiche);
        $detailFiche['dateModifFr'] = $this->gsb_lib->date_vers_francais($detailFiche['dateModif']);
        $detailFiche['montantFormate'] = $this->gsb_lib->format_montant($detailFiche['montantValide']);
        $data['titreValide'] = 'Montant validé';
        $data['fiche'] = $detailFiche;
        $data['idFiche'] = $this->id_fiche;
        echo view('etat_fiche', $data);

        /**
         * Frais forfait
         */
        $data['fraisforfait'] = $this->gsb_model->get_les_frais_forfait($this->id_fiche);
        echo view('fraisforfait_table', $data);

        /**
         * Frais hors forfait
         */
        $listeFraisHorsForfait = $this->gsb_model->get_les_frais_hors_forfait($this->id_fiche);
        foreach ($listeFraisHorsForfait as &$fraisHF) {
            $fraisHF['dateFraisFR'] = $this->gsb_lib->date_vers_francais($fraisHF['dateFrais']);
            $fraisHF['montantFormate'] = $this->gsb_lib->format_montant($fraisHF['montant']);
        }
        unset($fraisHF);
        $data['fraishorsforfait'] = $listeFraisHorsForfait;
        echo view('fraishorsforfait_table', $data);

        echo view('structures/souscontenu_pied');

        /**
         * Bouton validation (on lui passe $data pour qu'il ait accès à $idFiche)
         */
        echo view('bouton_valide_remboursement', $data);

        /**
         * Pied de page
         */
        echo view('structures/page_pied');
    }
}
