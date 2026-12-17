<?php
// =====================================================================
//  eleve.php : l'espace de l'élève connecté
//  Il voit SES livres en cours (avec la date de retour) et ses anciens emprunts.
//  La requête filtre toujours sur l'élève de la session : il ne peut pas
//  voir les emprunts des autres, même en changeant l'adresse.
// =====================================================================
require_once __DIR__ . '/inc/init.php';
exiger_eleve();

$req = $bdd->prepare(
    'SELECT L.IdLIVRE, L.TitreLivre, L.CdETAT, L.ImageLivre, EM.DateDebut, EM.DatePrevue, EM.DateRetour
     FROM EMPRUNT EM JOIN LIVRE L ON L.IdLIVRE = EM.IdLIVRE
     WHERE EM.IdELEVE = :eleve
     ORDER BY EM.DateRetour IS NOT NULL, EM.DateDebut DESC'
);
$req->execute(['eleve' => $_SESSION['eleve_id']]);
$emprunts = $req->fetchAll();

$enCours  = array_filter($emprunts, fn($em) => $em['DateRetour'] === null);
$anciens  = array_filter($emprunts, fn($em) => $em['DateRetour'] !== null);
$aujourdhui = date('Y-m-d');

$titrePage  = 'Mon espace';
$pageActive = 'eleve';
$iconePage  = 'utilisateur';
require __DIR__ . '/inc/entete.php';
?>

<p class="bonjour">Bonjour <?= e($_SESSION['eleve_prenom']) ?> !</p>

<h2>Mes livres en ce moment</h2>
<?php if (!$enCours): ?>
    <p>Tu n'as aucun livre en ce moment. <a href="catalogue.php?etat=<?= ETAT_DISPONIBLE ?>">Regarde les livres disponibles</a>
       et demande à la maîtresse celui qui te plaît.</p>
<?php else: ?>
    <ul class="grille-livres">
        <?php foreach ($enCours as $em): ?>
            <li><a class="carte-livre" href="livre.php?id=<?= (int) $em['IdLIVRE'] ?>">
                <?= couverture($em) ?>
                <span class="carte-livre-titre"><?= e($em['TitreLivre']) ?></span>
                <small>À rendre le <?= e(date_fr($em['DatePrevue'])) ?></small>
                <?php if ($em['DatePrevue'] < $aujourdhui): ?>
                    <span class="badge badge-retard">En retard</span>
                <?php endif; ?>
            </a></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<h2>Mes anciens emprunts</h2>
<?php if (!$anciens): ?>
    <p>Pas encore d'ancien emprunt.</p>
<?php else: ?>
    <div class="tableau-defilant">
        <table class="tableau">
            <caption class="visuellement-cache">Les livres que tu as déjà rendus</caption>
            <thead><tr><th scope="col">Livre</th><th scope="col">Emprunté le</th><th scope="col">Rendu le</th></tr></thead>
            <tbody>
                <?php foreach ($anciens as $em): ?>
                    <tr>
                        <td><a href="livre.php?id=<?= (int) $em['IdLIVRE'] ?>"><?= e($em['TitreLivre']) ?></a></td>
                        <td><?= e(date_fr($em['DateDebut'])) ?></td>
                        <td><?= e(date_fr($em['DateRetour'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/inc/pied.php'; ?>
