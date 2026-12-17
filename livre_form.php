<?php
// =====================================================================
//  livre_form.php : ajouter un livre (sans id) ou le modifier (avec ?id=)
// =====================================================================
require_once __DIR__ . '/inc/init.php';
exiger_connexion();

$etats = liste_etats($bdd);
$etatsValides = array_map('intval', array_column($etats, 'CdETAT'));

// 1. Tu sais si tu es en ajout ou en modification.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: null;
$livre = null;
if ($id !== null) {
    $livre = trouver_livre($bdd, $id);
    if ($livre === null) {
        flash('erreur', 'Ce livre n\'existe pas.');
        rediriger('maitresse.php');
    }
}

$titre   = $livre['TitreLivre'] ?? '';
$cdEtat  = (int) ($livre['CdETAT'] ?? ETAT_DISPONIBLE);
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();

    // 2. Tu contrôles les données reçues.
    $titre  = trim((string) ($_POST['titre'] ?? ''));
    $cdEtat = (int) ($_POST['etat'] ?? 0);
    $retirerImage = !empty($_POST['retirer_image']);

    if ($titre === '') {
        $erreurs[] = 'Le titre est obligatoire.';
    } elseif (mb_strlen($titre) > 100) {
        $erreurs[] = 'Le titre ne doit pas dépasser 100 caractères.';
    }
    if (!in_array($cdEtat, $etatsValides, true)) {
        $erreurs[] = 'Choisis un état dans la liste.';
    }

    // 3. Tu contrôles la couverture envoyée (facultative).
    $nouvelleImage = null;
    $fichier = $_FILES['couverture'] ?? null;
    if ($fichier && $fichier['error'] !== UPLOAD_ERR_NO_FILE) {
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        if ($fichier['error'] !== UPLOAD_ERR_OK) {
            $erreurs[] = 'L\'envoi de la couverture a échoué.';
        } elseif ($fichier['size'] > TAILLE_MAX_COUVERTURE) {
            $erreurs[] = 'La couverture doit peser moins de 2 Mo.';
        } else {
            // Tu ne fais pas confiance au nom ni au type annoncés par le navigateur :
            // tu lis le vrai contenu du fichier avec finfo.
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
            if (!isset($types[$mime])) {
                $erreurs[] = 'La couverture doit être une image JPG, PNG, WEBP ou GIF.';
            } else {
                // Tu inventes un nom de fichier aléatoire : impossible d'écraser un autre fichier.
                $nouvelleImage = 'livre-' . bin2hex(random_bytes(8)) . '.' . $types[$mime];
            }
        }
    }

    // 4. Si tout est bon, tu enregistres.
    if (!$erreurs) {
        $ancienneImage = $livre['ImageLivre'] ?? null;
        $image = $ancienneImage;

        if ($nouvelleImage !== null) {
            if (!is_dir(DOSSIER_COUVERTURES)) {
                mkdir(DOSSIER_COUVERTURES, 0755, true);
            }
            if (move_uploaded_file($fichier['tmp_name'], DOSSIER_COUVERTURES . $nouvelleImage)) {
                $image = $nouvelleImage;
            } else {
                $erreurs[] = 'Impossible d\'enregistrer la couverture (droits du dossier images/livres ?).';
            }
        } elseif ($retirerImage) {
            $image = null;
        }

        if (!$erreurs) {
            if ($livre === null) {
                $req = $bdd->prepare('INSERT INTO LIVRE (TitreLivre, CdETAT, ImageLivre) VALUES (:titre, :etat, :image)');
                $req->execute(['titre' => $titre, 'etat' => $cdEtat, 'image' => $image]);
                $id = (int) $bdd->lastInsertId();
                flash('succes', '« ' . $titre . ' » a été ajouté à la bibliothèque.');
            } else {
                $req = $bdd->prepare('UPDATE LIVRE SET TitreLivre = :titre, CdETAT = :etat, ImageLivre = :image WHERE IdLIVRE = :id');
                $req->execute(['titre' => $titre, 'etat' => $cdEtat, 'image' => $image, 'id' => $id]);
                flash('succes', '« ' . $titre . ' » a été modifié.');
            }

            // Tu supprimes l'ancienne couverture si elle a été remplacée ou retirée.
            $ancienFichier = fichier_couverture($ancienneImage);
            if ($ancienFichier !== null && $image !== $ancienneImage) {
                @unlink(DOSSIER_COUVERTURES . $ancienFichier);
            }
            rediriger('livre.php?id=' . $id);
        }
    }
}

$titrePage  = $livre ? 'Modifier un livre' : 'Ajouter un livre';
$pageActive = 'maitresse';
$iconePage  = $livre ? 'crayon' : 'plus';
$filAriane  = ['Espace maîtresse' => 'maitresse.php'];
require __DIR__ . '/inc/entete.php';
?>

<?php if ($erreurs): ?>
    <div class="alerte alerte-erreur" role="alert">
        <ul><?php foreach ($erreurs as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form class="formulaire" method="post" enctype="multipart/form-data"
      action="livre_form.php<?= $livre ? '?id=' . (int) $livre['IdLIVRE'] : '' ?>">
    <?= csrf_champ() ?>

    <div class="champ">
        <label for="titre">Titre du livre <span class="obligatoire">*</span></label>
        <input type="text" id="titre" name="titre" value="<?= e($titre) ?>" maxlength="100" required>
    </div>

    <div class="champ">
        <label for="etat">État <span class="obligatoire">*</span></label>
        <select id="etat" name="etat" required>
            <?php foreach ($etats as $et): ?>
                <option value="<?= (int) $et['CdETAT'] ?>"<?= (int) $et['CdETAT'] === $cdEtat ? ' selected' : '' ?>>
                    <?= e($et['LibEtat']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="champ">
        <label for="couverture">Couverture (facultative)</label>
        <?php if ($livre): ?>
            <div class="apercu-couverture"><?= couverture($livre, 'mini') ?></div>
        <?php endif; ?>
        <input type="file" id="couverture" name="couverture" accept="image/jpeg,image/png,image/webp,image/gif">
        <p class="aide">Image JPG, PNG, WEBP ou GIF de moins de 2 Mo. Sans image, une couverture colorée est créée automatiquement.</p>
        <?php if ($livre && fichier_couverture($livre['ImageLivre'])): ?>
            <label class="case"><input type="checkbox" name="retirer_image" value="1"> Retirer la couverture actuelle</label>
        <?php endif; ?>
    </div>

    <p class="actions">
        <button type="submit" class="bouton"><?= $livre ? 'Enregistrer les modifications' : 'Ajouter le livre' ?></button>
        <a class="bouton bouton-secondaire" href="maitresse.php">Annuler</a>
    </p>
</form>

<?php require __DIR__ . '/inc/pied.php'; ?>
