<?php
// =====================================================================
//  deconnexion.php : tu fermes la session de la maîtresse
// =====================================================================
require_once __DIR__ . '/inc/init.php';

// Tu vides la session, tu supprimes son cookie, puis tu la détruis.
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

// Tu rouvres une session neuve juste pour afficher le message.
session_start();
flash('info', 'Tu es déconnectée. À bientôt !');
rediriger('index.php');
