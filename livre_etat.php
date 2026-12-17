<?php
// =====================================================================
//  livre_etat.php : tu changes l'état d'un livre (formulaire du tableau de bord)
// =====================================================================
require_once __DIR__ . '/inc/init.php';
exiger_connexion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rediriger('maitresse.php');
}
csrf_verifier();

$id   = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$etat = filter_input(INPUT_POST, 'etat', FILTER_VALIDATE_INT);
$livre = $id ? trouver_livre($bdd, $id) : null;
$etatsValides = array_map('intval', array_column(liste_etats($bdd), 'CdETAT'));

if ($livre === null || !in_array($etat, $etatsValides, true)) {
    flash('erreur', 'Changement impossible : livre ou état inconnu.');
    rediriger('maitresse.php');
}

$req = $bdd->prepare('UPDATE LIVRE SET CdETAT = :etat WHERE IdLIVRE = :id');
$req->execute(['etat' => $etat, 'id' => $id]);

// Si le livre n'est plus « Emprunté », l'emprunt en cours est terminé aujourd'hui :
// sinon la fiche afficherait encore une date de retour pour un livre sur l'étagère.
if ($etat !== ETAT_EMPRUNTE) {
    $req = $bdd->prepare('UPDATE EMPRUNT SET DateRetour = :aujourdhui WHERE IdLIVRE = :id AND DateRetour IS NULL');
    $req->execute(['aujourdhui' => date('Y-m-d'), 'id' => $id]);
}

flash('succes', '« ' . $livre['TitreLivre'] . ' » a bien changé d\'état.');
rediriger('maitresse.php');
