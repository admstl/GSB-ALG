<?php

namespace App\Controllers;

use App\Models\GsbModel;
use App\Libraries\Gsb_lib;

/**
 * Validation des fiches de frais clôturées (état CL) par les comptables :
 * modification des frais forfaitisés, refus ou report des frais hors forfait,
 * puis passage de la fiche à l'état « Validée » (VA).
 */
class ValidationFrais extends BaseController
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

    /** Méthode par défaut : première fiche clôturée */
    public function index()
    {
        if (!$this->acces_autorise()) {
            return redirect()->to('/');
        }

        return $this->commun();
    }

    /** Sélection d'une fiche depuis la liste déroulante */
    public function selectionner()
    {
        if (!$this->acces_autorise()) {
            return redirect()->to('/');
        }

        $this->id_fiche = (string) $this->request->getPost('lstFiches');
        return $this->commun();
    }

    /** Enregistre les quantités des frais forfaitisés */
    public function maj_fraisforfait()
    {
        if (!$this->acces_autorise()) {
            return redirect()->to('/');
        }

        $data = [];
        if ($this->charger_fiche_postee($data)) {
            $lesFrais = $this->request->getPost('lesFrais');

            $valeursOk = is_array($lesFrais) && count($lesFrais) > 0;
            if ($valeursOk) {
                foreach ($lesFrais as $quantite) {
                    if (!is_string($quantite) || !ctype_digit($quantite) || (int) $quantite > 1000) {
                        $valeursOk = false;
                        break;
                    }
                }
            }

            if (!$valeursOk) {
                $data['erreurs'][] = 'Valeur numérique attendue (entre 0 et 1000)';
            } elseif ($this->gsb_model->maj_frais_forfait((int) $this->id_fiche, $lesFrais)) {
                $data['infos'][] = 'La modification a été prise en compte';
            } else {
                $data['erreurs'][] = 'Problème de modification des frais forfaitisés';
            }
        }
        return $this->commun($data);
    }

    /** Refuse un frais hors forfait */
    public function refuser()
    {
        if (!$this->acces_autorise()) {
            return redirect()->to('/');
        }

        $data = [];
        if ($this->charger_fiche_postee($data)) {
            $idLigne = (int) $this->request->getPost('idLigne');

            if ($this->gsb_model->refuser_frais_hors_forfait($idLigne, (int) $this->id_fiche)) {
                $data['infos'][] = 'Le frais hors forfait a été refusé';
            } else {
                $data['erreurs'][] = 'Impossible de refuser ce frais';
            }
        }
        return $this->commun($data);
    }

    /** Reporte un frais hors forfait */
    public function reporter()
    {
        if (!$this->acces_autorise()) {
            return redirect()->to('/');
        }

        $data = [];
        if ($this->charger_fiche_postee($data)) {
            $idLigne = (int) $this->request->getPost('idLigne');

            if ($this->gsb_model->reporter_frais_hors_forfait($idLigne, (int) $this->id_fiche)) {
                $data['infos'][] = 'Le frais hors forfait a été reporté';
            } else {
                $data['erreurs'][] = 'Impossible de reporter ce frais';
            }
        }
        return $this->commun($data);
    }

    /** Valide la fiche (CL vers VA) */
    public function valider()
    {
        if (!$this->acces_autorise()) {
            return redirect()->to('/');
        }

        $data = [];
        if ($this->charger_fiche_postee($data)) {
            if ($this->gsb_model->valider_fiche_frais((int) $this->id_fiche)) {
                $data['infos'][] = 'La fiche de frais a été validée';
                // On passe à la fiche suivante à valider
                $this->id_fiche = null;
            } else {
                $data['erreurs'][] = 'Impossible de valider la fiche';
            }
        }
        return $this->commun($data);
    }

    /** L'accès est réservé aux comptables connectés */
    private function acces_autorise(): bool
    {
        return session()->get('isLoggedIn') && session()->get('role') === 'COMP';
    }

    /**
     * Charge la fiche envoyée par le formulaire (champ idFiche) si elle est toujours clôturée.
     * Sinon ajoute une erreur dans $data et retourne false.
     */
    private function charger_fiche_postee(array &$data): bool
    {
        $idFiche = (string) $this->request->getPost('idFiche');
        $fiche = ctype_digit($idFiche) ? $this->gsb_model->get_fiche((int) $idFiche) : null;

        if (empty($fiche) || $fiche['idEtat'] !== 'CL') {
            $data['erreurs'][] = "Cette fiche n'est pas à l'état clôturé";
            $this->id_fiche = null;
            return false;
        }

        $this->id_fiche = $idFiche;
        return true;
    }

    /** Traitement commun pour l'affichage de la page */
    private function commun(array $data = [])
    {
        // Fiches clôturées en attente de validation
        $les_fichesfrais = $this->gsb_model->get_fichesfrais('CL');

        if (count($les_fichesfrais) == 0) {
            $data['infos'][] = 'Toutes les fiches de frais ont été validées';
        }

        echo view('structures/page_entete');
        echo view('structures/messages', $data);
        echo view('sommaire');

        $data['titre'] = 'Validation des fiches de frais';
        echo view('structures/contenu_entete', $data);

        if (count($les_fichesfrais) == 0) {
            echo view('structures/page_pied');
            return;
        }

        // Liste déroulante (clé = idFiche, valeur = Nom Prénom - Mois Année)
        $options = [];
        $ficheCourante = null;
        foreach ($les_fichesfrais as $une_fichefrais) {
            $nom_mois = $this->gsb_lib->get_nom_mois($une_fichefrais['mois']);
            $options[$une_fichefrais['idFiche']] = $une_fichefrais['visiteur'] . ' - ' . $nom_mois . ' ' . $une_fichefrais['annee'];

            if ((string) $une_fichefrais['idFiche'] === (string) $this->id_fiche) {
                $ficheCourante = $une_fichefrais;
            }
        }

        // Par défaut (ou si la fiche demandée n'est pas à valider), première fiche de la liste
        if ($ficheCourante === null) {
            $ficheCourante = $les_fichesfrais[0];
            $this->id_fiche = (string) $ficheCourante['idFiche'];
        }
        $idFiche = (int) $this->id_fiche;

        $data['lst_contenu'] = $options;
        $data['lst_select'] = $this->id_fiche;
        $data['lst_action'] = 'validationfrais/selectionner';
        $data['lst_id'] = 'lstFiches';
        $data['lst_label'] = 'Fiche à valider';
        $data['sc_titre'] = 'Fiche de frais à sélectionner :';

        echo view('structures/souscontenu_entete', $data);
        echo view('liste_deroulante', $data);
        echo view('structures/souscontenu_pied');

        // Détail de la fiche sélectionnée
        // Le montant n'est enregistré qu'à la validation : on affiche le total calculé
        $totalForfait = $this->gsb_model->calculer_total_forfait($idFiche);
        $totalHorsForfait = $this->gsb_model->calculer_total_hors_forfait($idFiche);

        $detailFiche = $this->gsb_model->get_les_infos_ficheFrais($idFiche);
        $detailFiche['dateModifFr'] = $this->gsb_lib->date_vers_francais($detailFiche['dateModif']);
        $detailFiche['montantFormate'] = $this->gsb_lib->format_montant($totalForfait + $totalHorsForfait);

        $lignes = $this->gsb_model->get_les_frais_hors_forfait($idFiche);
        foreach ($lignes as &$ligne) {
            $ligne['dateFraisFR'] = $this->gsb_lib->date_vers_francais($ligne['dateFrais']);
            $ligne['montantFormate'] = $this->gsb_lib->format_montant($ligne['montant']);
            $ligne['estRefuse'] = str_starts_with((string) $ligne['libelle'], GsbModel::PREFIXE_REFUS);
        }

        unset($ligne);
        $data['titreValide'] = 'Montant à valider';
        $data['sc_titre'] = 'Fiche de frais de ' . $ficheCourante['visiteur'] . ' (' . $this->gsb_lib->get_nom_mois($ficheCourante['mois']) . ' ' . $ficheCourante['annee'] . ') :';
        $data['fiche'] = $detailFiche;
        $data['idFiche'] = $idFiche;
        $data['fraisforfait'] = $this->gsb_model->get_les_frais_forfait($idFiche);
        $data['fraishorsforfait'] = $lignes;
        $data['actionForfait'] = 'validationfrais/maj_fraisforfait';
        $data['champsForfait'] = ['idFiche' => (string) $idFiche];
        $data['libelleBoutonForfait'] = 'Enregistrer les quantités';
        $data['totalForfait'] = $this->gsb_lib->format_montant($totalForfait);
        $data['totalHorsForfait'] = $this->gsb_lib->format_montant($totalHorsForfait);
        $data['totalGeneral'] = $this->gsb_lib->format_montant($totalForfait + $totalHorsForfait);

        echo view('structures/souscontenu_entete', $data);
        echo view('etat_fiche', $data);
        echo view('fraisforfait_edit', $data);
        echo view('fraishorsforfait_validation', $data);
        echo view('structures/souscontenu_pied');

        echo view('structures/page_pied');
    }
}