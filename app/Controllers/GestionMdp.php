<?php

namespace App\Controllers;

use App\Models\GsbModel;

class GestionMdp extends BaseController
{
    private ?string $id_visiteur;
    protected GsbModel $gsb_model;

    public function __construct()
    {
        helper(['url', 'form']); // helpers URL et form
        $this->id_visiteur = session()->get('idutilisateur');
        $this->gsb_model = new GsbModel();
    }
    public function index()
    {
        //Verifie si l'utilsateur est connecté et affiches les vues nécéssaires à la page
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/');
        }
        echo view('structures/page_entete');
        echo view('structures/messages');
        echo view('sommaire');
        $data['titre'] = "Mot de passe";
        echo view('structures/contenu_entete', $data);
        $data['sc_titre'] = 'Mot de passe à modifier :';
        echo view('structures/souscontenu_entete', $data);
        echo view('gestion_mdp');
        echo view('structures/page_pied');
    }


    /**
     * Valide la saisie du formulaire de connexion avec une longueur minimum de mot de passe et un matches pour valider le nouveau mot de passe.
     */
    public function valider_modification_mdp()
    {
        $reglesSaisie = [
            'pwdMdpActuel' => [
                'rules' => 'required|min_length[3]',
                'label' => 'Mot de passe actuel'
            ],
            'pwdMdpNouveau' => [
                'rules' => 'required|min_length[3]',
                'label' => 'Nouveau mot de passe'
            ],
            'pwdMdpConfirm' => [
                'rules' => 'required|min_length[3]|matches[pwdMdpNouveau]',
                'label' => 'Confirmation du nouveau mot de passe'
            ]
        ];
        
        if (!$this->validate($reglesSaisie)) {
        //Redirection avec input et validation

            return redirect()->back()->withInput()->with('validation', $this->validator);
        }

        $mdpActuel = $this->request->getPost('pwdMdpActuel');
        $mdpNouveau = $this->request->getPost('pwdMdpNouveau');
        $mdpConfirm = $this->request->getPost('pwdMdpConfirm');

        $mdpBDD = $this->gsb_model->get_detail_visiteur(session()->get('idutilisateur'))['mdp'];

        // Condition de verification afin de voir si le mot de passe saisis coincide avec celui en base de donnée
        if ($mdpActuel != $mdpBDD) {
            return redirect()->back()->withInput()->with('erreurs', 'Le mot de passe actuel est incorrect.');
        }

        
        // Mise à jour de nouveau mot de passe
        $mdpModifOK = $this-> gsb_model->modifier_mdp($mdpNouveau, $this->id_visiteur);
        //Condition de la vérification du nouveau smot de passe
        if ($mdpModifOK) {

            return redirect()->to('/accueil')->with('infos', 'Votre mot de passe a bien été modifié');
        } else {
            return redirect()->back()->withInput()->with('erreurs', 'Erreur lors de la modification du mot de passe');
        }
    }
}