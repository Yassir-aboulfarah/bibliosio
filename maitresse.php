<?php
// =====================================================================
//  maitresse.php : le tableau de bord de la maîtresse
//  Tu y gères les livres : changer l'état, modifier, supprimer, ajouter,
//  prêter un livre à un élève et noter son retour.
// =====================================================================
require_once __DIR__ . '/inc/init.php';
exiger_connexion();

$etats = liste_etats($bdd);

// Tu récupères tous les livres, avec la date de retour prévue et l'élève
// quand un emprunt est en cours (DateRetour vide). Le nom de l'élève n'est
// affiché qu'ici, dans l'espace réservé à la maîtresse, jamais sur le site public.
$livres = $bdd->query(
    'SELECT L.IdLIVRE, L.TitreLivre, L.CdETAT, L.ImageLivre, E.LibEtat,
            (SELECT MAX(EM.DatePrevue) FROM EMPRUNT EM
             WHERE EM.IdLIVRE = L.IdLIVRE AND EM.DateRetour IS NULL) AS RetourPrevu,
            (SELECT CONCAT(EL.PrenomEleve, \' \', EL.NomEleve) FROM EMPRUNT EM
             JOIN ELEVE EL ON EL.IdELEVE = EM.IdELEVE
             WHERE EM.IdLIVRE = L.IdLIVRE AND EM.DateRetour IS NULL
             ORDER BY EM.DateDebut DESC LIMIT 1) AS Emprunteur
     FROM LIVRE L JOIN ETAT E ON E.CdETAT = L.CdETAT
     ORDER BY L.TitreLivre'
)->fetchAll();

// Le mot de passe de départ est écrit dans le script SQL et dans le LISEZMOI :
// tout le monde le connaît. Tant qu'il n'est pas changé, tu affiches un avertissement.
$req = $bdd->prepare('SELECT MdpMaitresse FROM MAITRESSE WHERE IdMAITRESSE = :id');
$req->execute(['id' => $_SESSION['maitresse_id']]);
$mdpDeDepart = password_verify(MDP_DE_DEPART, (string) $req->fetchColumn());

$aujourdhui = date('Y-m-d');

$titrePage  = 'Espace maîtresse';
$pageActive = 'maitresse';
$iconePage  = 'maitresse';
require __DIR__ . '/inc/entete.php';
?>

<?php if ($mdpDeDepart): ?>
    <div class="alerte alerte-erreur" role="alert">
        Tu utilises encore le mot de passe de départ, connu de tout le monde.
        <a href="mot_de_passe.php">Change-le maintenant</a>, surtout avant la mise en ligne.
    </div>
<?php endif; ?>

<p class="actions">
    <a class="bouton" href="livre_form.php"><?= icone('plus') ?> Ajouter un livre</a>
    <a class="bouton bouton-secondaire" href="emprunt.php"><?= icone('fleche') ?> Prêter un livre</a>
    <a class="bouton bouton-secondaire" href="eleves.php"><?= icone('utilisateur') ?> Les élèves</a>
</p>

<h2>Les <?= count($livres) ?> livres de la bibliothèque</h2>

<div class="tableau-defilant">
    <table class="tableau">
        <caption class="visuellement-cache">Liste des livres avec leur état et les actions possibles</caption>
        <thead>
            <tr>
                <th scope="col">N°</th>
                <th scope="col">Couverture</th>
                <th scope="col">Titre</th>
                <th scope="col">État</th>
                <th scope="col">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($livres as $livre): ?>
                <tr>
                    <td><?= (int) $livre['IdLIVRE'] ?></td>
                    <td><?= couverture($livre, 'mini') ?></td>
                    <td>
                        <a href="livre.php?id=<?= (int) $livre['IdLIVRE'] ?>"><?= e($livre['TitreLivre']) ?></a>
                        <?php if ($livre['Emprunteur']): ?>
                            <br><small>Prêté à <?= e($livre['Emprunteur']) ?></small>
                        <?php endif; ?>
                        <?php if ($livre['RetourPrevu']): ?>
                            <br><small>Retour prévu le <?= e(date_fr($livre['RetourPrevu'])) ?></small>
                            <?php if ($livre['RetourPrevu'] < $aujourdhui): ?>
                                <span class="badge badge-retard">En retard</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <!-- Changement rapide de l'état -->
                        <form class="form-etat" method="post" action="livre_etat.php">
                            <?= csrf_champ() ?>
                            <input type="hidden" name="id" value="<?= (int) $livre['IdLIVRE'] ?>">
                            <label class="visuellement-cache" for="etat-<?= (int) $livre['IdLIVRE'] ?>">
                                État de <?= e($livre['TitreLivre']) ?>
                            </label>
                            <select id="etat-<?= (int) $livre['IdLIVRE'] ?>" name="etat" data-envoi-auto>
                                <?php foreach ($etats as $et): ?>
                                    <option value="<?= (int) $et['CdETAT'] ?>"<?= (int) $et['CdETAT'] === (int) $livre['CdETAT'] ? ' selected' : '' ?>>
                                        <?= e($et['LibEtat']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="bouton-mini">OK</button>
                        </form>
                    </td>
                    <td class="cellule-actions">
                        <?php if ($livre['Emprunteur']): ?>
                            <form method="post" action="emprunt_retour.php">
                                <?= csrf_champ() ?>
                                <input type="hidden" name="id" value="<?= (int) $livre['IdLIVRE'] ?>">
                                <button type="submit" class="bouton-mini"
                                        aria-label="Noter le retour de <?= e($livre['TitreLivre']) ?>"><?= icone('fleche') ?> Rendu</button>
                            </form>
                        <?php elseif ((int) $livre['CdETAT'] === ETAT_DISPONIBLE): ?>
                            <a class="bouton-mini" href="emprunt.php?livre=<?= (int) $livre['IdLIVRE'] ?>"
                               aria-label="Prêter <?= e($livre['TitreLivre']) ?>"><?= icone('fleche') ?> Prêter</a>
                        <?php endif; ?>
                        <a class="bouton-mini" href="livre_form.php?id=<?= (int) $livre['IdLIVRE'] ?>"
                           aria-label="Modifier <?= e($livre['TitreLivre']) ?>"><?= icone('crayon') ?> Modifier</a>
                        <form method="post" action="livre_supprimer.php"
                              data-confirmer="Supprimer définitivement « <?= e($livre['TitreLivre']) ?> » ?">
                            <?= csrf_champ() ?>
                            <input type="hidden" name="id" value="<?= (int) $livre['IdLIVRE'] ?>">
                            <button type="submit" class="bouton-mini danger"
                                    aria-label="Supprimer <?= e($livre['TitreLivre']) ?>"><?= icone('poubelle') ?> Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/inc/pied.php'; ?>
