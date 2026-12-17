<?php
// =====================================================================
//  init.php : tu l'inclus en premier dans chaque page.
//  Il charge les réglages, ouvre la session et la connexion à la base.
// =====================================================================

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/fonctions.php';

// Tu rends le cookie de session plus sûr : inaccessible au JavaScript
// (httponly) et non envoyé par les autres sites (samesite).
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();

// Tu ouvres la connexion avec PDO.
//  - ERRMODE_EXCEPTION : une erreur SQL déclenche une exception (pas d'erreur silencieuse)
//  - FETCH_ASSOC       : tu récupères les lignes sous forme de tableaux associatifs
//  - EMULATE_PREPARES à false : les requêtes préparées sont faites par MySQL lui-même
try {
    $bdd = new PDO(
        'mysql:host=' . BDD_HOTE . ';dbname=' . BDD_NOM . ';charset=utf8mb4',
        BDD_UTILISATEUR,
        BDD_MOT_DE_PASSE,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // Tu n'affiches jamais le détail de l'erreur au visiteur (il contient
    // des informations sur ton serveur) : tu le notes dans le journal.
    error_log('BiblioSio - connexion BDD impossible : ' . $e->getMessage());
    http_response_code(500);
    exit('<p style="font-family:sans-serif">La bibliothèque est momentanément indisponible : '
       . 'la connexion à la base de données a échoué. Vérifie les réglages de inc/config.php.</p>');
}
