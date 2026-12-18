<?php

namespace App\Models;

use CodeIgniter\Model;
use App\Libraries\Gsb_lib;
use DateTime;

class GsbModel extends Model
{
    /** Texte ajouté au début du libellé d'un frais refusé */
    public const PREFIXE_REFUS = 'REFUSÉ : ';

    /** 
     * Retourne les informations d'un utilisateur avec son rôle
     * @param string $login identifiant du compte
     * @param string $mdp mot de passe du compte
     * @return string 
     */
    public function get_infos_utilisateur(string $login, string $mdp)
    {
        return $this->db->table('utilisateur')
            ->select('idutilisateur, nom, prenom, dateMdpModif, login, utilisateur.idrole, libelle')
            ->join('role', 'utilisateur.idrole = role.idrole')
            ->where('login', $login)
            ->where('mdp', $mdp)
            ->get()
            ->getRowArray();
    }
    /**
     * Retourne les détails d'un visiteur
     * @param string $id
     * @return string 
     */
    public function get_detail_visiteur(string $id)
    {
        return $this->db->table('utilisateur')
            ->where('idutilisateur', $id)
            ->get()
            ->getRowArray();
    }

    /** 
     * Mois disponibles pour un visiteur 
     * @param string $idVisiteur
     * @return array 
     */
    public function get_les_mois_disponibles(string $idVisiteur)
    {
        return $this->db->table('fichefrais')
            ->select('CONCAT(annee,mois) AS "anneemois", annee, mois')
            ->where('idVisiteur', $idVisiteur)
            ->orderBy('annee', 'DESC')
            ->orderBy('mois', 'DESC')
            ->get()
            ->getResultArray();
    }

    /** 
     * Id fiche de frais pour une année et un mois 
     * @param string $idVisiteur
     * @param int $annee
     * @param int $mois
     * @return array 
     */
    public function get_id_ficheFrais(string $idVisiteur, int $annee, int $mois)
    {
        return $this->db->table('fichefrais')
            ->select('fichefrais.idFiche, fichefrais.idEtat')
            ->where('fichefrais.idVisiteur', $idVisiteur)
            ->where('fichefrais.annee', $annee)
            ->where('fichefrais.mois', $mois)
            ->get()
            ->getRowArray();
    }
    /** 
     * Infos fiche de frais pour un mois 
     * @param int $idFiche
     * @return array
     */
    public function get_les_infos_ficheFrais(int $idFiche)
    {
        return $this->db->table('fichefrais')
            ->select('fichefrais.idFiche, fichefrais.idEtat, fichefrais.dateModif, fichefrais.nbJustificatifs, fichefrais.montantValide, etatfrais.libelle')
            ->join('etatfrais', 'fichefrais.idEtat = etatfrais.idetat')
            ->where('fichefrais.idFiche', $idFiche)
            ->get()
            ->getRowArray();
    }

    /** 
     * Frais forfait pour un mois 
     * @param int $idFiche
     * @return array
     */
    public function get_les_frais_forfait(int $idFiche)
    {
        return $this->db->table('lignefraisforfait')
            ->select('fraisforfait.idfraisforfait, fraisforfait.libelle, lignefraisforfait.quantite')
            ->join('fraisforfait', 'fraisforfait.idfraisforfait = lignefraisforfait.idFraisForfait')
            ->where('lignefraisforfait.idFiche', $idFiche)
            ->orderBy('lignefraisforfait.idFraisForfait', 'ASC')
            ->get()
            ->getResultArray();
    }

    /** 
     * Frais hors forfait pour un mois 
     * @param int $idFiche
     * @return array 
     */
    public function get_les_frais_hors_forfait(int $idFiche)
    {
        return $this->db->table('lignefraishorsforfait')
            ->where('idFiche', $idFiche)
            ->get()
            ->getResultArray();
    }

    /**
     * Vérifie si premier frais du mois 
     * @param string $idVisiteur
     * @param int $annee
     * @param int $mois
     * @return int 
     */
    public function est_premier_frais_mois(string $idVisiteur, int $annee, int $mois)
    {
        $row = $this->db->table('fichefrais')
            ->select('count(*) AS nblignesfrais')
            ->where('idVisiteur', $idVisiteur)
            ->where('annee', $annee)
            ->where('mois', $mois)
            ->get()
            ->getRowArray();
        return (int) $row['nblignesfrais'] === 0;
    }

    /**
     * Dernier mois saisi
     * @param string $idVisiteur
     * @return string dernier mois saisi
     */
    public function dernier_mois_saisi(string $idVisiteur)
    {
        $row = $this->db->table('fichefrais')
            ->select('max(annee * 100 + mois) AS dernierAnneeMois')
            ->where('idVisiteur', $idVisiteur)
            ->get()
            ->getRowArray();
        return $row['dernierAnneeMois'];
    }

    /**
     * Tous les id de frais forfait
     * @return array
     */
    public function get_les_id_frais_forfait()
    {
        return $this->db->table('fraisforfait')
            ->select('idfraisforfait')
            ->orderBy('idfraisforfait')
            ->get()
            ->getResultArray();
    }

    /**
     * Crée nouvelles lignes de frais
     * @param string $idVisiteur
     * @param int $annee
     * @param int $mois
     * @return bool
     */
    public function cree_nouvelles_lignes_frais(string $idVisiteur, int $annee, int $mois)
    {
        $dernierMois = $this->dernier_mois_saisi($idVisiteur);

        if ($dernierMois != null) {
            $gsb_lib = new Gsb_lib();
            $num_annee = $gsb_lib->get_annee_from_anneemois($dernierMois);
            $num_mois = $gsb_lib->get_mois_from_anneemois($dernierMois);

            $laDerniereFiche = $this->get_id_ficheFrais($idVisiteur, $num_annee, $num_mois);

            if ($laDerniereFiche != null && $laDerniereFiche['idEtat'] == 'CR') {
                $idDerniereFiche = $laDerniereFiche['idFiche'];
                $this->maj_etat_fiche_frais($idDerniereFiche, 'CL');
            }
        }

        return $this->creer_fiche($idVisiteur, $annee, $mois);
    }

    /** Crée une fiche "CR" avec ses frais forfaitisés à 0 */
    private function creer_fiche(string $idVisiteur, int $annee, int $mois): bool
    {
        $resultat = $this->db->table('fichefrais')->insert([
            'idVisiteur'      => $idVisiteur,
            'annee'           => $annee,
            'mois'            => $mois,
            'nbJustificatifs' => 0,
            'montantValide'   => 0,
            'dateModif'       => date('Y-m-d'),
            'idEtat'          => 'CR'
        ]);
        if (!$resultat) {
            return false;
        }

        $idFiche = $this->db->insertID();
        foreach ($this->get_les_id_frais_forfait() as $frais) {
            $ok = $this->db->table('lignefraisforfait')->insert([
                'idFiche'        => $idFiche,
                'idFraisForfait' => $frais['idfraisforfait'],
                'quantite'       => 0
            ]);
            if (!$ok) {
                return false;
            }
        }
        return true;
    }

    /**
     * Met à jour l'état d'une fiche
     * @param int $idFiche
     * @param string $etat
     * @return void
     */
    public function maj_etat_fiche_frais(int $idFiche, string $etat)
    {
        $this->db->table('fichefrais')->update(
            ['idEtat' => $etat, 'dateModif' => date('Y-m-d')],
            ['idFiche' => $idFiche]
        );
    }

    /**
     * Met à jour les frais forfait
     * @param int $idFiche
     * @param array $lesFrais
     * @return bool
     */
    public function maj_frais_forfait(int $idFiche, array $lesFrais)
    {
        $majOK = true;
        foreach (array_keys($lesFrais) as $idFrais) {
            $res = $this->db->table('lignefraisforfait')->update(
                ['quantite' => $lesFrais[$idFrais]],
                ['idFiche' => $idFiche, 'idFraisForfait' => $idFrais]
            );
            if (!$res) {
                $majOK = false;
                break;
            }
        }
        return $majOK;
    }

    /**
     * Supprime un frais hors forfait
     * @param string $idFrais
     * @return bool|string
     */
    public function supprimer_frais_hors_forfait(string $idFrais)
    {
        return $this->db->table('lignefraishorsforfait')->delete(['idLigneFHF' => $idFrais]);
    }

    /**
     * Crée un nouveau frais hors forfait
     * @param int $idFiche
     * @param string $libelle
     * @param DateTime $date
     * @param float $montant
     * @return bool|\CodeIgniter\Database\BaseResult|\CodeIgniter\Database\Query
     */
    public function creer_nouveau_frais_hors_forfait(int $idFiche, string $libelle, DateTime $date, float $montant)
    {
        $resultat = $this->db->table('lignefraishorsforfait')->insert([
            'idFiche' => $idFiche,
            'libelle' => $libelle,
            'dateFrais' => $date,
            'montant' => $montant
        ]);
        return $resultat;
    }
    public function get_fichesfrais(string $idEtat)
    {
        return $this->db->table('fichefrais')
            ->select('fichefrais.idFiche, fichefrais.idVisiteur, CONCAT(utilisateur.nom, " ", utilisateur.prenom) AS visiteur, annee, mois, fichefrais.montantValide')
            ->join('utilisateur', 'fichefrais.idVisiteur = utilisateur.idutilisateur')
            ->where('fichefrais.idEtat', $idEtat)
            ->orderBy('annee', 'DESC')
            ->orderBy('mois', 'DESC')
            ->orderBy('utilisateur.nom', 'ASC')
            ->get()
            ->getResultArray();
    }

    /** Modification du mdp et mis a jour de la date */
    public function modifier_mdp(string $nouveau_mdp, string $idutilisateur)
    {
        // $majOK = true;
        $majOK = $this->db->table('utilisateur')->update(
            ['mdp' => $nouveau_mdp,
            'dateMdpModif' => date('Y-m-d')],
            ['idutilisateur' => $idutilisateur]
        );
        return $majOK;
    }

    /** Retourne une fiche à partir de son identifiant */
    public function get_fiche(int $idFiche): ?array
    {
        return $this->db->table('fichefrais')
            ->select('idFiche, idVisiteur, annee, mois, idEtat')
            ->where('idFiche', $idFiche)
            ->get()
            ->getRowArray();
    }

    /** Retourne une ligne hors forfait non refusée appartenant à la fiche */
    private function get_ligne_a_traiter(int $idLigne, int $idFiche): ?array
    {
        $ligne = $this->db->table('lignefraishorsforfait')
            ->where('idLigneFHF', $idLigne)
            ->where('idFiche', $idFiche)
            ->get()
            ->getRowArray();

        if ($ligne === null || str_starts_with((string) $ligne['libelle'], self::PREFIXE_REFUS)) {
            return null;
        }
        return $ligne;
    }

    /** Préfixe le libellé, coupé à 30 caractères */
    public function refuser_frais_hors_forfait(int $idLigne, int $idFiche): bool
    {
        $ligne = $this->get_ligne_a_traiter($idLigne, $idFiche);
        if ($ligne === null) {
            return false;
        }

        $libelle = mb_substr(self::PREFIXE_REFUS . $ligne['libelle'], 0, 30);

        return $this->db->table('lignefraishorsforfait')
            ->update(['libelle' => $libelle], ['idLigneFHF' => $idLigne]);
    }

    /** Déplace une ligne vers le premier mois suivant encore ouvert */
    public function reporter_frais_hors_forfait(int $idLigne, int $idFiche): bool
    {
        $fiche = $this->get_fiche($idFiche);
        if ($fiche === null || $this->get_ligne_a_traiter($idLigne, $idFiche) === null) {
            return false;
        }

        $annee = (int) $fiche['annee'];
        $mois  = (int) $fiche['mois'];
        do {
            $mois++;
            if ($mois > 12) {
                $mois = 1;
                $annee++;
            }
            $cible = $this->get_id_ficheFrais($fiche['idVisiteur'], $annee, $mois);
        } while ($cible !== null && $cible['idEtat'] !== 'CR');

        $this->db->transStart();
        if ($cible === null) {
            $this->creer_fiche($fiche['idVisiteur'], $annee, $mois);
            $cible = $this->get_id_ficheFrais($fiche['idVisiteur'], $annee, $mois);
        }
        $this->db->table('lignefraishorsforfait')
            ->update(['idFiche' => $cible['idFiche']], ['idLigneFHF' => $idLigne]);
        $this->db->transComplete();

        return $this->db->transStatus();
    }

    /** Frais hors forfait d'une fiche qui ne sont pas refusés */
    private function get_frais_hors_forfait_retenus(int $idFiche): array
    {
        return array_filter(
            $this->get_les_frais_hors_forfait($idFiche),
            fn (array $ligne): bool => !str_starts_with((string) $ligne['libelle'], self::PREFIXE_REFUS)
        );
    }

    /** Total des frais forfaitisés d'une fiche (quantité x tarif) */
    public function calculer_total_forfait(int $idFiche): float
    {
        $forfait = $this->db->table('lignefraisforfait')
            ->select('SUM(lignefraisforfait.quantite * fraisforfait.montant) AS total')
            ->join('fraisforfait', 'fraisforfait.idfraisforfait = lignefraisforfait.idFraisForfait')
            ->where('lignefraisforfait.idFiche', $idFiche)
            ->get()
            ->getRowArray();

        return (float) $forfait['total'];
    }

    /** Total des frais hors forfait non refusés d'une fiche */
    public function calculer_total_hors_forfait(int $idFiche): float
    {
        return array_sum(array_column($this->get_frais_hors_forfait_retenus($idFiche), 'montant'));
    }

    /** Total à rembourser : forfaits et frais hors forfait non refusés */
    public function calculer_montant_valide(int $idFiche): float
    {
        return $this->calculer_total_forfait($idFiche) + $this->calculer_total_hors_forfait($idFiche);
    }

    /** Fait passer une fiche de "CL" à "VA" ; un justificatif par frais hors forfait retenu */
    public function valider_fiche_frais(int $idFiche): bool
    {
        $this->db->table('fichefrais')->update(
            [
                'idEtat'          => 'VA',
                'nbJustificatifs' => count($this->get_frais_hors_forfait_retenus($idFiche)),
                'montantValide'   => $this->calculer_montant_valide($idFiche),
                'dateModif'       => date('Y-m-d')
            ],
            ['idFiche' => $idFiche, 'idEtat' => 'CL']
        );
        return $this->db->affectedRows() === 1;
    }
}