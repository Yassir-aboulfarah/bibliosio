<?php
// =====================================================================
//  eleves.php : la maîtresse gère les comptes des élèves
//  Elle crée un compte (identifiant + mot de passe tiré au hasard),
//  donne un nouveau mot de passe à un élève qui l'a oublié, ou ferme un compte.
// =====================================================================
require_once __DIR__ . '/inc/init.php';
exiger_connexion();

$eleves = $bdd->query(
    'SELECT EL.IdELEVE, EL.PrenomEleve, EL.NomEleve, EL.LoginEleve,
            (SELECT COUNT(*) FROM EMPRUNT EM WHERE EM.IdELEVE = EL.IdELEVE AND EM.DateRetour IS NULL) AS EnCours
     FROM ELEVE EL ORDER BY EL.PrenomEleve, EL.NomEleve'
)->fetchAll();

// Le mot de passe qui vient d'être créé est affiché UNE seule fois, puis oublié :
// la base ne garde que son hash, personne ne pourra le relire.
$nouveauCompte = $_SESSION['compte_eleve_cree'] ?? null;
unset($_SESSION['compte_eleve_cree']);

$titrePage  = 'Les élèves';
$pageActive = 'maitresse';
$iconePage  = 'utilisateur';
require __DIR__ . '/inc/entete.php';
?>

<?php if ($nouveauCompte): ?>
    <div class="alerte alerte-succes" role="status">
        <p><strong>Compte de <?= e($nouveauCompte['prenom']) ?></strong> : donne-lui ces informations
           (note-les sur un papier). Le mot de passe ne sera plus jamais affiché.</p>
        <p>Identifiant : <code><?= e($nouveauCompte['login']) ?></code><br>
           Mot de passe : <code><?= e($nouveauCompte['mdp']) ?></code></p>
    </div>
<?php endif; ?>

<p>Chaque élève peut avoir un compte pour voir ses livres empruntés. Les élèves se connectent
   avec la page <a href="connexion_eleve.php">Connexion élève</a>.</p>

<div class="tableau-defilant">
    <table class="tableau">
        <caption class="visuellement-cache">Les élèves de la classe et leur compte</caption>
        <thead>
            <tr>
                <th scope="col">Élève</th>
                <th scope="col">Identifiant</th>
                <th scope="col">Livres en cours</th>
                <th scope="col">Compte</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($eleves as $el): ?>
                <tr>
                    <td><?= e($el['PrenomEleve'] . ' ' . $el['NomEleve']) ?></td>
                    <td><?= $el['LoginEleve'] ? '<code>' . e($el['LoginEleve']) . '</code>' : '<small>pas de compte</small>' ?></td>
                    <td><?= (int) $el['EnCours'] ?></td>
                    <td class="cellule-actions">
                        <?php if ($el['LoginEleve']): ?>
                            <form method="post" action="eleve_compte.php">
                                <?= csrf_champ() ?>
                                <input type="hidden" name="id" value="<?= (int) $el['IdELEVE'] ?>">
                                <button type="submit" name="action" value="mdp" class="bouton-mini">
                                    <?= icone('crayon') ?> Nouveau mot de passe</button>
                            </form>
                            <form method="post" action="eleve_compte.php"
                                  data-confirmer="Fermer le compte de <?= e($el['PrenomEleve']) ?> ?">
                                <?= csrf_champ() ?>
                                <input type="hidden" name="id" value="<?= (int) $el['IdELEVE'] ?>">
                                <button type="submit" name="action" value="fermer" class="bouton-mini danger">
                                    <?= icone('poubelle') ?> Fermer le compte</button>
                            </form>
                        <?php else: ?>
                            <form method="post" action="eleve_compte.php">
                                <?= csrf_champ() ?>
                                <input type="hidden" name="id" value="<?= (int) $el['IdELEVE'] ?>">
                                <button type="submit" name="action" value="creer" class="bouton-mini">
                                    <?= icone('plus') ?> Créer le compte</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/inc/pied.php'; ?>
