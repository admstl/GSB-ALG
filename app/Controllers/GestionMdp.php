<?php
namespace App\Controllers;

use App\Models\GsbModel;

class GestionMdp extends BaseController
{
    protected GsbModel $gsb_model;

    public function __construct()
    {
        helper(['url', 'form']); // helpers URL et form

        $this->gsb_model = new GsbModel();
    }
    public function modifMdp()
    {
    // Vérifie si l’utilisateur est connecté
        if (!session()->get('isLoggedIn')) {
           return redirect()->to('/');
        }
            echo view('structures/page_entete');
            echo view('structures/messages');
            echo view('sommaire');
            echo view('gestion_mdp');
            echo view('structures/page_pied');
     
    }
    

    /**
     * Valide la saisie du formulaire de connexion
     */
    public function valider_modification_mdp()
    {
        $reglesSaisie = [
            'pwdMdpActuel' => [
                'rules' => 'required|min_length[3]',
                'label' => 'Mot de passe en cours'
            ],
            'pwdMdpNouveau' => [
                'rules' => 'required|min_length[3]',
                'label' => 'Nouveau mot de passe'
            ],
            'pwdMdpConfirm' => [
                'rules' => 'required|min_length[3]',
                'label' => 'Nouveau mot de passe'
            ]
        ];

        if (!$this->validate($reglesSaisie)) {
            // Redirection avec input et validation
            return redirect()->back()->withInput()->with('validation', $this->validator);
        }

        $mdpActuel = $this->request->getPost('pwdMdpActuel');
        $mdpNouveau = $this->request->getPost('pwdMdpNouveau');
        $mdpConfirm = $this->request->getPost('pwdMdpConfirm');

        $mdpModifOK = $this-> gsb_model->modifier_mdp($mdpNouveau);
        
        if ($mdpModifOK) {

            return redirect()->to('/accueil');
        }

        return redirect()->back()->withInput()->with('erreurs', 'Erreur lors de la modification du mot de passe');
    }

    /**
     * Déconnecte l’utilisateur
     */
    public function deconnexion()
    {
        session()->remove(['idutilisateur', 'nom', 'prenom', 'role', 'isLoggedIn']);
        return redirect()->to('/')->with('infos', 'Vous avez bien été déconnecté.');
    }

}
