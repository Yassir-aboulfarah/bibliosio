<?php
// =====================================================================
//  index.php : la page d'accueil de BiblioSio
// =====================================================================
require_once __DIR__ . '/inc/init.php';

// Tu comptes les livres de la bibliothèque et ceux qui sont disponibles.
$total = (int) $bdd->query('SELECT COUNT(*) FROM LIVRE')->fetchColumn();

$req = $bdd->prepare('SELECT COUNT(*) FROM LIVRE WHERE CdETAT = :etat');
$req->execute(['etat' => ETAT_DISPONIBLE]);
$nbDispo = (int) $req->fetchColumn();

// Tu choisis 6 livres disponibles au hasard pour donner envie de lire.
$req = $bdd->prepare(
    'SELECT L.IdLIVRE, L.TitreLivre, L.CdETAT, L.ImageLivre, E.LibEtat
     FROM LIVRE L JOIN ETAT E ON E.CdETAT = L.CdETAT
     WHERE L.CdETAT = :etat
     ORDER BY RAND() LIMIT 6'
);
$req->execute(['etat' => ETAT_DISPONIBLE]);
$selection = $req->fetchAll();

$titrePage  = 'Bienvenue sur ' . APP_NOM;
$pageActive = 'accueil';
$iconePage  = 'accueil';
require __DIR__ . '/inc/entete.php';
?>

<section>
    <h2>La bibliothèque de la classe</h2>
    <p>
        Retrouve tous les livres de la classe, regarde lesquels sont
        <strong>disponibles</strong> et choisis ta prochaine lecture.
        La bibliothèque compte aujourd'hui <strong><?= $total ?> livre<?= $total > 1 ? 's' : '' ?></strong>,
        dont <strong><?= $nbDispo ?></strong> prêt<?= $nbDispo > 1 ? 's' : '' ?> à être emprunté<?= $nbDispo > 1 ? 's' : '' ?>.
    </p>

    <form class="recherche-principale" action="catalogue.php" method="get" role="search">
        <label for="q">Quel livre cherches-tu ?</label>
        <div class="champ-recherche grand">
            <input type="search" id="q" name="q" placeholder="Tape un titre…">
            <button type="submit"><?= icone('recherche') ?> Chercher</button>
        </div>
    </form>
</section>

<section>
    <h2>Des livres qui t'attendent</h2>
    <?php if ($selection): ?>
        <ul class="grille-livres">
            <?php foreach ($selection as $livre): ?>
                <li><?php require __DIR__ . '/inc/carte_livre.php'; ?></li>
            <?php endforeach; ?>
        </ul>
        <p><a class="bouton" href="catalogue.php?etat=<?= ETAT_DISPONIBLE ?>">Voir tous les livres disponibles <?= icone('fleche') ?></a></p>
    <?php else: ?>
        <p class="vide">Tous les livres sont empruntés pour le moment. Reviens bientôt !</p>
    <?php endif; ?>
</section>

<section>
    <h2>Comment ça marche ?</h2>
    <ol class="etapes">
        <li><span><strong>Je cherche</strong> un livre dans le catalogue.</span></li>
        <li><span><strong>Je vérifie</strong> qu'il est marqué <?= badge_etat(ETAT_DISPONIBLE, 'Disponible') ?>.</span></li>
        <li><span><strong>Je le demande</strong> à la maîtresse, qui note l'emprunt.</span></li>
    </ol>
</section>

<?php require __DIR__ . '/inc/pied.php'; ?>
