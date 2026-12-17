<?php
// =====================================================================
//  pied.php : le bas de chaque page (colonne de droite + pied de page)
// =====================================================================
// Tu comptes les livres par état pour les raccourcis de la colonne.
$compteurs = $bdd->query(
    'SELECT E.CdETAT, E.LibEtat, COUNT(L.IdLIVRE) AS nb
     FROM ETAT E LEFT JOIN LIVRE L ON L.CdETAT = E.CdETAT
     GROUP BY E.CdETAT, E.LibEtat ORDER BY E.CdETAT'
)->fetchAll();
?>
        </div><!-- /.contenu -->
    </main>

    <aside class="colonne" aria-label="Compte et raccourcis">
        <ul class="liens-compte">
            <?php if (est_connectee()): ?>
                <li class="bonjour">Bonjour <?= e($_SESSION['maitresse_login']) ?></li>
                <li><a href="maitresse.php"><?= icone('maitresse') ?> Espace maîtresse</a></li>
                <li><a href="livre_form.php"><?= icone('plus') ?> Ajouter un livre</a></li>
                <li><a href="eleves.php"><?= icone('utilisateur') ?> Les élèves</a></li>
                <li><a href="mot_de_passe.php"><?= icone('crayon') ?> Changer mon mot de passe</a></li>
                <li>
                    <!-- Se déconnecter modifie quelque chose (la session) : c'est un formulaire POST, pas un lien -->
                    <form class="form-deconnexion" method="post" action="deconnexion.php">
                        <?= csrf_champ() ?>
                        <button type="submit"><?= icone('sortie') ?> Se déconnecter</button>
                    </form>
                </li>
            <?php elseif (est_eleve_connecte()): ?>
                <li class="bonjour">Bonjour <?= e($_SESSION['eleve_prenom']) ?></li>
                <li><a href="eleve.php"><?= icone('utilisateur') ?> Mon espace</a></li>
                <li>
                    <form class="form-deconnexion" method="post" action="deconnexion.php">
                        <?= csrf_champ() ?>
                        <button type="submit"><?= icone('sortie') ?> Se déconnecter</button>
                    </form>
                </li>
            <?php else: ?>
                <li><a href="connexion_eleve.php"><?= icone('utilisateur') ?> Connexion élève</a></li>
                <li><a href="connexion.php"><?= icone('maitresse') ?> Connexion maîtresse</a></li>
            <?php endif; ?>
        </ul>

        <h2 class="titre-colonne">Les livres par état</h2>
        <ul class="liens-etats">
            <?php foreach ($compteurs as $c): ?>
                <li>
                    <a href="catalogue.php?etat=<?= (int) $c['CdETAT'] ?>">
                        <?= badge_etat((int) $c['CdETAT'], $c['LibEtat']) ?>
                        <span class="nb"><?= (int) $c['nb'] ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>

        <form class="recherche-colonne" action="catalogue.php" method="get" role="search">
            <label for="q-colonne">Chercher un titre</label>
            <div class="champ-recherche">
                <input type="search" id="q-colonne" name="q" placeholder="Ex. : Camus, Le Petit Prince">
                <button type="submit" aria-label="Lancer la recherche"><?= icone('recherche') ?></button>
            </div>
        </form>
    </aside>
</div>

<footer class="pied">
    <ul>
        <li><a href="index.php">Accueil</a></li>
        <li><a href="catalogue.php">Catalogue</a></li>
        <li><a href="catalogue.php?etat=<?= ETAT_DISPONIBLE ?>">Livres disponibles</a></li>
        <li><a href="eleve.php">Espace élève</a></li>
        <li><a href="maitresse.php">Espace maîtresse</a></li>
    </ul>
    <p><?= e(APP_NOM) ?> · Atelier professionnel BTS SIO SLAM · <?= date('Y') ?></p>
</footer>
</body>
</html>
