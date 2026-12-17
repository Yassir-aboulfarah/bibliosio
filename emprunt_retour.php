<?php
// =====================================================================
//  emprunt_retour.php : l'élève a rendu le livre (bouton « Rendu »)
//  Tu notes la date de retour dans EMPRUNT et le livre redevient « Disponible ».
// =====================================================================
require_once __DIR__ . '/inc/init.php';
exiger_connexion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {   // GET lit, POST modifie
    rediriger('maitresse.php');
}
csrf_verifier();

$id    = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$livre = $id ? trouver_livre($bdd, $id) : null;
if ($livre === null) {
    flash('erreur', 'Retour impossible : livre inconnu.');
    rediriger('maitresse.php');
}

// Les deux modifications ensemble : soit tout réussit, soit rien ne change.
try {
    $bdd->beginTransaction();
    $req = $bdd->prepare('UPDATE EMPRUNT SET DateRetour = :aujourdhui WHERE IdLIVRE = :id AND DateRetour IS NULL');
    $req->execute(['aujourdhui' => date('Y-m-d'), 'id' => $id]);
    $emprunts = $req->rowCount();

    $req = $bdd->prepare('UPDATE LIVRE SET CdETAT = :dispo WHERE IdLIVRE = :id');
    $req->execute(['dispo' => ETAT_DISPONIBLE, 'id' => $id]);
    $bdd->commit();
} catch (PDOException $ex) {
    if ($bdd->inTransaction()) { $bdd->rollBack(); }
    error_log('emprunt_retour.php : ' . $ex->getMessage());
    flash('erreur', 'Le retour n\'a pas pu être enregistré.');
    rediriger('maitresse.php');
}

flash('succes', $emprunts > 0
    ? '« ' . $livre['TitreLivre'] . ' » est rendu : il est de nouveau disponible.'
    : '« ' . $livre['TitreLivre'] . ' » n\'avait pas d\'emprunt en cours : il est maintenant disponible.');
rediriger('maitresse.php');
