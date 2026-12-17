<?php
// =====================================================================
//  mot_de_passe.php : la maîtresse change son mot de passe
//  Tu vérifies l'ancien avec password_verify(), puis tu enregistres
//  le HASH du nouveau avec password_hash() (jamais le mot de passe en clair).
// =====================================================================
require_once __DIR__ . '/inc/init.php';
exiger_connexion();

$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $ancien       = (string) ($_POST['ancien'] ?? '');
    $nouveau      = (string) ($_POST['nouveau'] ?? '');
    $confirmation = (string) ($_POST['confirmation'] ?? '');

    // 1. Tu relis le hash du compte connecté. L'identifiant vient de la session,
    //    jamais du formulaire : on ne peut changer que SON mot de passe.
    $req = $bdd->prepare('SELECT MdpMaitresse FROM MAITRESSE WHERE IdMAITRESSE = :id');
    $req->execute(['id' => $_SESSION['maitresse_id']]);
    $hash = (string) $req->fetchColumn();

    // 2. Tu contrôles tout côté serveur (le formulaire peut être modifié avec F12).
    if (!password_verify($ancien, $hash)) {
        $erreurs[] = 'Le mot de passe actuel est incorrect.';
    }
    if (mb_strlen($nouveau) < MDP_LONGUEUR_MIN) {
        $erreurs[] = 'Le nouveau mot de passe doit contenir au moins ' . MDP_LONGUEUR_MIN . ' caractères.';
    }
    if ($nouveau !== $confirmation) {
        $erreurs[] = 'La confirmation ne correspond pas au nouveau mot de passe.';
    }
    if ($nouveau === $ancien || $nouveau === MDP_DE_DEPART) {
        $erreurs[] = 'Choisis un mot de passe différent de l\'ancien et du mot de passe de départ.';
    }

    // 3. Tout est bon : tu enregistres le nouveau hash (bcrypt avec un sel aléatoire).
    if (!$erreurs) {
        $req = $bdd->prepare('UPDATE MAITRESSE SET MdpMaitresse = :hash WHERE IdMAITRESSE = :id');
        $req->execute(['hash' => password_hash($nouveau, PASSWORD_DEFAULT), 'id' => $_SESSION['maitresse_id']]);

        // Nouveau numéro de session après un changement sensible.
        session_regenerate_id(true);
        flash('succes', 'Ton mot de passe a été changé.');
        rediriger('maitresse.php');
    }
}

$titrePage  = 'Changer mon mot de passe';
$pageActive = 'maitresse';
$iconePage  = 'maitresse';
$filAriane  = ['Espace maîtresse' => 'maitresse.php'];
require __DIR__ . '/inc/entete.php';
?>

<?php if ($erreurs): ?>
    <div class="alerte alerte-erreur" role="alert">
        <ul><?php foreach ($erreurs as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form class="formulaire etroit" method="post" action="mot_de_passe.php">
    <?= csrf_champ() ?>
    <div class="champ">
        <label for="ancien">Mot de passe actuel</label>
        <input type="password" id="ancien" name="ancien" required autocomplete="current-password" autofocus>
    </div>
    <div class="champ">
        <label for="nouveau">Nouveau mot de passe</label>
        <input type="password" id="nouveau" name="nouveau" required minlength="<?= MDP_LONGUEUR_MIN ?>" autocomplete="new-password">
        <p class="aide"><?= MDP_LONGUEUR_MIN ?> caractères minimum. Astuce : une phrase facile à retenir, par exemple « Mes-CP-adorent-lire-2027 ».</p>
    </div>
    <div class="champ">
        <label for="confirmation">Confirmation</label>
        <input type="password" id="confirmation" name="confirmation" required minlength="<?= MDP_LONGUEUR_MIN ?>" autocomplete="new-password">
    </div>
    <p class="actions">
        <button type="submit" class="bouton">Changer le mot de passe</button>
        <a class="bouton bouton-secondaire" href="maitresse.php">Annuler</a>
    </p>
</form>

<?php require __DIR__ . '/inc/pied.php'; ?>
