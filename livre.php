<?php
// =====================================================================
//  livre.php : la fiche d'un livre
// =====================================================================
require_once __DIR__ . '/inc/init.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$livre = $id ? trouver_livre($bdd, $id) : null;

if ($livre === null) {
    flash('erreur', 'Ce livre n\'existe pas (ou plus) dans la bibliothèque.');
    rediriger('catalogue.php');
}

// Tu cherches l'emprunt en cours (DateRetour encore vide) pour afficher
// la date de retour prévue. Tu n'affiches pas le nom de l'élève :
// cette page est publique.
$req = $bdd->prepare(
    'SELECT DatePrevue FROM EMPRUNT
     WHERE IdLIVRE = :id AND DateRetour IS NULL
     ORDER BY DateDebut DESC LIMIT 1'
);
$req->execute(['id' => $livre['IdLIVRE']]);
$retourPrevu = $req->fetchColumn() ?: null;

// Tu comptes combien de fois ce livre a déjà été emprunté.
$req = $bdd->prepare('SELECT COUNT(*) FROM EMPRUNT WHERE IdLIVRE = :id');
$req->execute(['id' => $livre['IdLIVRE']]);
$nbEmprunts = (int) $req->fetchColumn();

$titrePage  = $livre['TitreLivre'];
$pageActive = 'catalogue';
$iconePage  = 'catalogue';
$filAriane  = ['Catalogue' => 'catalogue.php'];
require __DIR__ . '/inc/entete.php';
?>

<div class="fiche-livre">
    <?= couverture($livre, 'grande') ?>

    <dl class="fiche-infos">
        <dt>Titre</dt>
        <dd><?= e($livre['TitreLivre']) ?></dd>

        <dt>État</dt>
        <dd><?= badge_etat((int) $livre['CdETAT'], $livre['LibEtat']) ?></dd>

        <?php if ($retourPrevu): ?>
            <dt>Retour prévu</dt>
            <dd>le <?= e(date_fr($retourPrevu)) ?></dd>
        <?php endif; ?>

        <dt>Déjà emprunté</dt>
        <dd><?= $nbEmprunts === 0 ? 'jamais : sois le premier !' : $nbEmprunts . ' fois' ?></dd>

        <dt>Numéro</dt>
        <dd>n° <?= (int) $livre['IdLIVRE'] ?></dd>
    </dl>
</div>

<?php if ((int) $livre['CdETAT'] === ETAT_DISPONIBLE): ?>
    <p class="encart encart-ok">Ce livre est sur l'étagère : demande-le à la maîtresse pour l'emprunter.</p>
<?php elseif ((int) $livre['CdETAT'] === ETAT_EMPRUNTE): ?>
    <p class="encart encart-attente">Ce livre est déjà emprunté. Patience, il reviendra bientôt !</p>
<?php else: ?>
    <p class="encart encart-neutre">Ce livre n'est pas disponible pour le moment.</p>
<?php endif; ?>

<p class="actions">
    <a class="bouton bouton-secondaire" href="catalogue.php">Retour au catalogue</a>
    <?php if (est_connectee()): ?>
        <a class="bouton" href="livre_form.php?id=<?= (int) $livre['IdLIVRE'] ?>"><?= icone('crayon') ?> Modifier ce livre</a>
    <?php endif; ?>
</p>

<?php require __DIR__ . '/inc/pied.php'; ?>
