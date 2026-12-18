<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Connexion::login'); 
$routes->get('connexion', 'Connexion::login');
$routes->post('/connexion/valider', 'Connexion::valider');  
$routes->get('/connexion/deconnexion', 'Connexion::deconnexion');  

$routes->get('/accueil', 'Accueil::index');  

$routes->get('gererfrais', 'GererFrais::index');
$routes->post('gererfrais/maj_fraisforfait', 'GererFrais::valider_maj_fraisforfait');
$routes->post('gererfrais/creation_fraishorsforfait', 'GererFrais::valider_creation_fraishorsforfait');
$routes->get('gererfrais/supp_fraishorsforfait/(:num)', 'GererFrais::supprimer_fraishorsforfait/$1');

$routes->get('etatfrais', 'EtatFrais::index');
$routes->post('etatfrais/mois', 'EtatFrais::selectionner_mois');

$routes->get('remboursementfrais', 'RemboursementFrais::index');
$routes->post('remboursementfrais/selectionner', 'RemboursementFrais::selectionner_fichesfrais');
$routes->post('remboursementfrais/rembourser', 'RemboursementFrais::rembourser');

$routes->get('validationfrais', 'ValidationFrais::index');
$routes->post('validationfrais/selectionner', 'ValidationFrais::selectionner');
$routes->post('validationfrais/maj_fraisforfait', 'ValidationFrais::maj_fraisforfait');
$routes->post('validationfrais/refuser', 'ValidationFrais::refuser');
$routes->post('validationfrais/reporter', 'ValidationFrais::reporter');
$routes->post('validationfrais/valider', 'ValidationFrais::valider');

$routes->get('gestionmdp', 'GestionMdp::index');
$routes->post('gestionmdp/modifiermdp','GestionMdp::valider_modification_mdp');