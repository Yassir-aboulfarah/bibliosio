<?php
// =====================================================================
//  emprunt.php : la maîtresse prête un livre à un élève
//  Tu choisis l'élève, un livre disponible et la date de retour prévue.
//  Tu enregistres l'emprunt (table EMPRUNT) et le livre passe « Emprunté ».
// =====================================================================
require_once __DIR__ . '/inc/init.php';
exiger_connexion();

$aujourdhui = new DateTime('today');
$dateMin    = (clone $aujourdhui)->modify('+1 day');
$dateMax    = (clone $aujourdhui)->modify('+' . EMPRUNT_DUREE_MAX . ' days');

// Les élèves (par nom) et les livres que l'on peut prêter (état Disponible)
$eleves = $bdd->query('SELECT IdELEVE, NomEleve, PrenomEleve FROM ELEVE ORDER BY PrenomEleve, NomEleve')->fetchAll();
$req = $bdd->prepare('SELECT IdLIVRE, TitreLivre FROM LIVRE WHERE CdETAT = :dispo ORDER BY TitreLivre');
$req->execute(['dispo' => ETAT_DISPONIBLE]);
$livresDispo = $req->fetchAll();

// Valeurs du formulaire (le livre peut être choisi depuis le tableau de bord : ?livre=12)
$idEleve    = 0;
$idLivre    = filter_input(INPUT_GET, 'livre', FILTER_VALIDATE_INT) ?: 0;
$datePrevue = (clone $aujourdhui)->modify('+' . EMPRUNT_DUREE_CONSEILLEE . ' days')->format('Y-m-d');
$erreurs    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();

    $idEleve    = filter_input(INPUT_POST, 'eleve', FILTER_VALIDATE_INT) ?: 0;
    $idLivre    = filter_input(INPUT_POST, 'livre', FILTER_VALIDATE_INT) ?: 0;
    $datePrevue = trim((string) ($_POST['date_prevue'] ?? ''));

    // 1. Tu contrôles les données reçues (on ne fait jamais confiance au formulaire).
    if (!in_array($idEleve, array_map('intval', array_column($eleves, 'IdELEVE')), true)) {
        $erreurs[] = 'Choisis un élève dans la liste.';
    }
    if (!in_array($idLivre, array_map('intval', array_column($livresDispo, 'IdLIVRE')), true)) {
        $erreurs[] = 'Choisis un livre disponible dans la liste.';
    }
    $date = DateTime::createFromFormat('!Y-m-d', $datePrevue);
    if ($date === false || $date->format('Y-m-d') !== $datePrevue) {
        $erreurs[] = 'La date de retour n\'est pas valide.';
    } elseif ($date < $dateMin || $date > $dateMax) {
        $erreurs[] = 'La date de retour doit être entre le ' . $dateMin->format('d/m/Y')
                   . ' et le ' . $dateMax->format('d/m/Y') . '.';
    }

    // 2. Tu enregistres l'emprunt ET le changement d'état ensemble (transaction) :
    //    soit les deux réussissent, soit rien n'est modifié.
    if (!$erreurs) {
        try {
            $bdd->beginTransaction();
            $req = $bdd->prepare(
                'INSERT INTO EMPRUNT (IdELEVE, IdLIVRE, DateDebut, DatePrevue, DateRetour)
                 VALUES (:eleve, :livre, :debut, :prevue, NULL)'
            );
            $req->execute(['eleve' => $idEleve, 'livre' => $idLivre,
                           'debut' => $aujourdhui->format('Y-m-d'), 'prevue' => $datePrevue]);
            // Le « AND CdETAT = disponible » évite de prêter deux fois le même livre
            // si deux personnes valident en même temps.
            $req = $bdd->prepare('UPDATE LIVRE SET CdETAT = :emprunte WHERE IdLIVRE = :livre AND CdETAT = :dispo');
            $req->execute(['emprunte' => ETAT_EMPRUNTE, 'livre' => $idLivre, 'dispo' => ETAT_DISPONIBLE]);
            if ($req->rowCount() !== 1) {
                throw new RuntimeException('livre plus disponible');
            }
            $bdd->commit();

            $livre = trouver_livre($bdd, $idLivre);
            flash('succes', '« ' . $livre['TitreLivre'] . ' » est prêté. Retour prévu le ' . date_fr($datePrevue) . '.');
            rediriger('maitresse.php');
        } catch (PDOException $ex) {
            if ($bdd->inTransaction()) { $bdd->rollBack(); }
            // 23000 : la clé primaire (élève + livre + date) existe déjà
            $erreurs[] = $ex->getCode() === '23000'
                ? 'Cet élève a déjà emprunté ce livre aujourd\'hui.'
                : 'L\'emprunt n\'a pas pu être enregistré.';
            error_log('emprunt.php : ' . $ex->getMessage());
        } catch (RuntimeException $ex) {
            if ($bdd->inTransaction()) { $bdd->rollBack(); }
            $erreurs[] = 'Ce livre vient d\'être prêté ou n\'est plus disponible.';
        }
    }
}

$titrePage  = 'Prêter un livre';
$pageActive = 'maitresse';
$iconePage  = 'maitresse';
require __DIR__ . '/inc/entete.php';
?>

<?php if ($erreurs): ?>
    <div class="alerte alerte-erreur" role="alert">
        <ul><?php foreach ($erreurs as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<?php if (!$livresDispo): ?>
    <p>Aucun livre n'est disponible pour l'instant : ils sont tous prêtés ou indisponibles.</p>
    <p class="actions"><a class="bouton bouton-secondaire" href="maitresse.php">Retour au tableau de bord</a></p>
<?php else: ?>
<form class="formulaire" method="post" action="emprunt.php">
    <?= csrf_champ() ?>

    <div class="champ">
        <label for="eleve">Élève <span class="obligatoire">*</span></label>
        <select id="eleve" name="eleve" required>
            <option value="">— Choisis un élève —</option>
            <?php foreach ($eleves as $el): ?>
                <option value="<?= (int) $el['IdELEVE'] ?>"<?= (int) $el['IdELEVE'] === $idEleve ? ' selected' : '' ?>>
                    <?= e($el['PrenomEleve'] . ' ' . $el['NomEleve']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="champ">
        <label for="livre">Livre disponible <span class="obligatoire">*</span></label>
        <select id="livre" name="livre" required>
            <option value="">— Choisis un livre —</option>
            <?php foreach ($livresDispo as $li): ?>
                <option value="<?= (int) $li['IdLIVRE'] ?>"<?= (int) $li['IdLIVRE'] === $idLivre ? ' selected' : '' ?>>
                    <?= e($li['TitreLivre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="champ">
        <label for="date_prevue">Date de retour prévue <span class="obligatoire">*</span></label>
        <input type="date" id="date_prevue" name="date_prevue" value="<?= e($datePrevue) ?>"
               min="<?= $dateMin->format('Y-m-d') ?>" max="<?= $dateMax->format('Y-m-d') ?>" required>
        <small>Entre demain et dans <?= EMPRUNT_DUREE_MAX ?> jours (conseillé : <?= EMPRUNT_DUREE_CONSEILLEE ?> jours).</small>
    </div>

    <p class="actions">
        <button type="submit" class="bouton"><?= icone('plus') ?> Enregistrer l'emprunt</button>
        <a class="bouton bouton-secondaire" href="maitresse.php">Annuler</a>
    </p>
</form>
<?php endif; ?>

<?php require __DIR__ . '/inc/pied.php'; ?>
