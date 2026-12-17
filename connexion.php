<?php
// =====================================================================
//  connexion.php : la fenêtre de connexion de l'espace maîtresse
//  (table MAITRESSE, mot de passe stocké sous forme de hash)
// =====================================================================
require_once __DIR__ . '/inc/init.php';

if (est_connectee()) {
    rediriger('maitresse.php');
}

$erreur = '';
$login  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $login = trim((string) ($_POST['login'] ?? ''));
    $mdp   = (string) ($_POST['mdp'] ?? '');

    // Tu freines les essais à répétition : après 5 échecs, tu imposes
    // une attente de 30 secondes.
    $echecs = $_SESSION['echecs_connexion'] ?? 0;
    $attente = ($_SESSION['dernier_echec'] ?? 0) + 30 - time();

    if ($echecs >= 5 && $attente > 0) {
        $erreur = "Trop d'essais. Patiente encore $attente secondes.";
    } else {
        $req = $bdd->prepare('SELECT IdMAITRESSE, LoginMaitresse, MdpMaitresse FROM MAITRESSE WHERE LoginMaitresse = :login');
        $req->execute(['login' => $login]);
        $compte = $req->fetch();

        // password_verify compare le mot de passe tapé avec le hash enregistré.
        if ($compte && password_verify($mdp, $compte['MdpMaitresse'])) {
            // Tu changes l'identifiant de session à la connexion
            // (protection contre la fixation de session).
            session_regenerate_id(true);
            unset($_SESSION['eleve_id'], $_SESSION['eleve_prenom']);   // une seule personne connectée à la fois
            $_SESSION['maitresse_id']    = (int) $compte['IdMAITRESSE'];
            $_SESSION['maitresse_login'] = $compte['LoginMaitresse'];
            $_SESSION['derniere_activite'] = time();
            unset($_SESSION['echecs_connexion'], $_SESSION['dernier_echec']);
            flash('succes', 'Bienvenue dans l\'espace maîtresse !');
            rediriger('maitresse.php');
        }

        // Tu restes vague : tu ne dis pas si c'est l'identifiant ou le mot de passe qui est faux.
        $_SESSION['echecs_connexion'] = $echecs + 1;
        $_SESSION['dernier_echec'] = time();
        $erreur = 'Identifiant ou mot de passe incorrect.';
    }
}

$titrePage  = 'Se connecter';
$pageActive = 'maitresse';
$iconePage  = 'utilisateur';
require __DIR__ . '/inc/entete.php';
?>

<p>Cet espace est réservé à la maîtresse : il permet d'ajouter, de modifier et de retirer des livres.</p>
<p>Tu es un élève ? <a href="connexion_eleve.php">Connecte-toi ici</a>.</p>

<?php if ($erreur): ?>
    <div class="alerte alerte-erreur" role="alert"><?= e($erreur) ?></div>
<?php endif; ?>

<form class="formulaire etroit" method="post" action="connexion.php">
    <?= csrf_champ() ?>
    <div class="champ">
        <label for="login">Identifiant</label>
        <input type="text" id="login" name="login" value="<?= e($login) ?>" required autocomplete="username" autofocus>
    </div>
    <div class="champ">
        <label for="mdp">Mot de passe</label>
        <input type="password" id="mdp" name="mdp" required autocomplete="current-password">
    </div>
    <button type="submit" class="bouton"><?= icone('maitresse') ?> Se connecter</button>
</form>

<?php require __DIR__ . '/inc/pied.php'; ?>
