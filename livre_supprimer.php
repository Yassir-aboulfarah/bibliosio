<?php
// =====================================================================
//  livre_supprimer.php : tu retires un livre de la bibliothèque
// =====================================================================
require_once __DIR__ . '/inc/init.php';
exiger_connexion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rediriger('maitresse.php');
}
csrf_verifier();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$livre = $id ? trouver_livre($bdd, $id) : null;
if ($livre === null) {
    flash('erreur', 'Ce livre n\'existe pas.');
    rediriger('maitresse.php');
}

try {
    $req = $bdd->prepare('DELETE FROM LIVRE WHERE IdLIVRE = :id');
    $req->execute(['id' => $id]);

    // Tu supprimes aussi sa couverture si elle a été envoyée dans images/livres.
    $fichier = fichier_couverture($livre['ImageLivre']);
    if ($fichier !== null) {
        @unlink(DOSSIER_COUVERTURES . $fichier);
    }
    flash('succes', '« ' . $livre['TitreLivre'] . ' » a été supprimé.');
} catch (PDOException $e) {
    // Code 23000 : la clé étrangère fk_emprunt_livre (ON DELETE RESTRICT)
    // refuse la suppression, car le livre apparaît dans l'historique des emprunts.
    if ($e->getCode() === '23000') {
        flash('erreur', '« ' . $livre['TitreLivre'] . ' » a déjà été emprunté : tu ne peux pas le supprimer '
            . 'sans perdre l\'historique. Passe-le plutôt à l\'état « Indisponible ».');
    } else {
        error_log('BiblioSio - suppression livre : ' . $e->getMessage());
        flash('erreur', 'La suppression a échoué.');
    }
}
rediriger('maitresse.php');
