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
    public function index()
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
     * Affiche l’écran de connexion
     */
    public function modifMdp()
    {
        return view('structures/page_entete')
            . view('structures/messages')
            . view('connexion')
            . view('structures/page_pied');
    }

    /**
     * Valide la saisie du formulaire de connexion
     */
    public function valider()
    {
        $reglesSaisie = [
            'txtLogin' => [
                'rules' => 'required|min_length[3]',
                'label' => 'Login'
            ],
            'pwdMdp' => [
                'rules' => 'required|min_length[3]',
                'label' => 'Mot de passe'
            ]
        ];

        if (!$this->validate($reglesSaisie)) {
            // Redirection avec input et validation
            return redirect()->back()->withInput()->with('validation', $this->validator);
        }

        $login = $this->request->getPost('txtLogin');
        $mdp = $this->request->getPost('pwdMdp');

        $utilisateur = $this-> gsb_model->get_infos_utilisateur($login, $mdp);

        if ($utilisateur) {
            session()->set([
                'idutilisateur' => $utilisateur['idutilisateur'],
                'nom' => $utilisateur['nom'],
                'prenom' => $utilisateur['prenom'],
                'role' => $utilisateur['idrole'],
                'libelleRole' => $utilisateur['libelle'],
                'isLoggedIn' => true,
            ]);
            return redirect()->to('/accueil');
        }

        return redirect()->back()->withInput()->with('erreurs', 'Login ou mot de passe incorrect');
    }

    /**
     * Déconnecte l’utilisateur
     */
    
     private function commun()
    {
       

        echo view('structures/page_entete');
        echo view('structures/messages');


        // Pied de page
        echo view('structures/page_pied');
    }

    public function deconnexion()
    {
        session()->remove(['idutilisateur', 'nom', 'prenom', 'role', 'isLoggedIn']);
        return redirect()->to('/')->with('infos', 'Vous avez bien été déconnecté.');
    }

}
