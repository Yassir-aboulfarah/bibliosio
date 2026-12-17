<?php
// =====================================================================
//  connexion_eleve.php : la connexion d'un élève
//  Le compte est créé par la maîtresse (page eleves.php) : l'élève reçoit
//  son identifiant et son mot de passe. Le mot de passe est stocké en hash.
// =====================================================================
require_once __DIR__ . '/inc/init.php';

if (est_eleve_connecte()) {
    rediriger('eleve.php');
}

$erreur = '';
$login  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $login = trim((string) ($_POST['login'] ?? ''));
    $mdp   = (string) ($_POST['mdp'] ?? '');

    // Même frein que pour la maîtresse : après 5 échecs, 30 secondes d'attente.
    $echecs  = $_SESSION['echecs_connexion'] ?? 0;
    $attente = ($_SESSION['dernier_echec'] ?? 0) + 30 - time();

    if ($echecs >= 5 && $attente > 0) {
        $erreur = "Trop d'essais. Patiente encore $attente secondes.";
    } else {
        $req = $bdd->prepare(
            'SELECT IdELEVE, PrenomEleve, MdpEleve FROM ELEVE
             WHERE LoginEleve = :login AND MdpEleve IS NOT NULL'
        );
        $req->execute(['login' => $login]);
        $eleve = $req->fetch();

        if ($eleve && password_verify($mdp, $eleve['MdpEleve'])) {
            session_regenerate_id(true);                                   // contre la fixation de session
            unset($_SESSION['maitresse_id'], $_SESSION['maitresse_login']); // une seule personne connectée
            $_SESSION['eleve_id']          = (int) $eleve['IdELEVE'];
            $_SESSION['eleve_prenom']      = $eleve['PrenomEleve'];
            $_SESSION['derniere_activite'] = time();
            unset($_SESSION['echecs_connexion'], $_SESSION['dernier_echec']);
            flash('succes', 'Bonjour ' . $eleve['PrenomEleve'] . ' !');
            rediriger('eleve.php');
        }

        // Même message, que l'identifiant ou le mot de passe soit faux.
        $_SESSION['echecs_connexion'] = $echecs + 1;
        $_SESSION['dernier_echec']    = time();
        $erreur = 'Identifiant ou mot de passe incorrect.';
    }
}

$titrePage  = 'Connexion élève';
$pageActive = 'eleve';
$iconePage  = 'utilisateur';
require __DIR__ . '/inc/entete.php';
?>

<p>Connecte-toi pour voir les livres que tu as empruntés et la date où tu dois les rendre.
   Ton identifiant et ton mot de passe te sont donnés par la maîtresse.</p>

<?php if ($erreur): ?>
    <div class="alerte alerte-erreur" role="alert"><?= e($erreur) ?></div>
<?php endif; ?>

<form class="formulaire etroit" method="post" action="connexion_eleve.php">
    <?= csrf_champ() ?>
    <div class="champ">
        <label for="login">Identifiant</label>
        <input type="text" id="login" name="login" value="<?= e($login) ?>" required autocomplete="username"
               placeholder="ex. : aude.a" autofocus>
    </div>
    <div class="champ">
        <label for="mdp">Mot de passe</label>
        <input type="password" id="mdp" name="mdp" required autocomplete="current-password">
    </div>
    <button type="submit" class="bouton"><?= icone('utilisateur') ?> Se connecter</button>
</form>

<p><small>Tu es la maîtresse ? <a href="connexion.php">Connexion maîtresse</a>.</small></p>

<?php require __DIR__ . '/inc/pied.php'; ?>
