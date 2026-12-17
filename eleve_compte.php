<?php
// =====================================================================
//  eleve_compte.php : traitement des boutons de la page eleves.php
//  action = creer  : identifiant + mot de passe tiré au hasard
//  action = mdp    : nouveau mot de passe (l'élève l'a oublié)
//  action = fermer : le compte est supprimé (l'élève et ses emprunts restent)
// =====================================================================
require_once __DIR__ . '/inc/init.php';
exiger_connexion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {   // GET lit, POST modifie
    rediriger('eleves.php');
}
csrf_verifier();

$id     = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$action = (string) ($_POST['action'] ?? '');

$req = $bdd->prepare('SELECT IdELEVE, PrenomEleve, NomEleve, LoginEleve FROM ELEVE WHERE IdELEVE = :id');
$req->execute(['id' => $id ?: 0]);
$eleve = $req->fetch();

if (!$eleve || !in_array($action, ['creer', 'mdp', 'fermer'], true)) {
    flash('erreur', 'Action impossible : élève ou action inconnue.');
    rediriger('eleves.php');
}

if ($action === 'fermer') {
    $req = $bdd->prepare('UPDATE ELEVE SET LoginEleve = NULL, MdpEleve = NULL WHERE IdELEVE = :id');
    $req->execute(['id' => $id]);
    flash('succes', 'Le compte de ' . $eleve['PrenomEleve'] . ' est fermé.');
    rediriger('eleves.php');
}

// Créer le compte ou changer le mot de passe : on garde l'identifiant s'il existe déjà.
$login = $eleve['LoginEleve'] ?: generer_login_eleve($bdd, $eleve['PrenomEleve'], $eleve['NomEleve']);
$mdp   = generer_mdp_eleve();

$req = $bdd->prepare('UPDATE ELEVE SET LoginEleve = :login, MdpEleve = :hash WHERE IdELEVE = :id');
$req->execute(['login' => $login, 'hash' => password_hash($mdp, PASSWORD_DEFAULT), 'id' => $id]);

// Le mot de passe en clair ne passe que par la session, pour être affiché une seule fois.
$_SESSION['compte_eleve_cree'] = ['prenom' => $eleve['PrenomEleve'], 'login' => $login, 'mdp' => $mdp];
rediriger('eleves.php');
