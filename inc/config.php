<?php
// =====================================================================
//  config.php : les réglages de BiblioSio
//  Tu adaptes ces valeurs à ton serveur (WAMP, XAMPP, MAMP, Laragon...).
// =====================================================================

// Connexion à la base "ecole" créée par creation_bibliotheque_S5bPlus.sql
// Les paramètres de connexion (hôte, base, utilisateur, MOT DE PASSE) sont
// dans un fichier à part, config_bdd.php, qui n'est jamais publié sur GitHub
// (voir .gitignore). C'est le seul fichier à changer entre le local et l'hébergeur.
if (!is_file(__DIR__ . '/config_bdd.php')) {
    http_response_code(500);
    exit('<p style="font-family:sans-serif">Il manque le fichier inc/config_bdd.php : '
       . 'copie inc/config_bdd.exemple.php en inc/config_bdd.php et remplis tes paramètres.</p>');
}
require_once __DIR__ . '/config_bdd.php';

// Nom de l'application, affiché dans l'en-tête et l'onglet du navigateur
define('APP_NOM', 'BiblioSio');

// Nombre de livres par page dans le catalogue
define('LIVRES_PAR_PAGE', 12);

// Dossier où tu ranges les couvertures envoyées depuis l'espace maîtresse
define('DOSSIER_COUVERTURES', __DIR__ . '/../images/livres/');
define('URL_COUVERTURES', 'images/livres/');

// Taille maximale d'une couverture : 2 Mo
define('TAILLE_MAX_COUVERTURE', 2 * 1024 * 1024);

// Mot de passe de départ créé par le script SQL (public) : il doit être changé
// Les dates (emprunts, retours) sont celles de la France, même si le serveur est réglé autrement
date_default_timezone_set('Europe/Paris');

// Emprunts : durée conseillée et durée maximale, en jours
define('EMPRUNT_DUREE_CONSEILLEE', 14);
define('EMPRUNT_DUREE_MAX', 60);

define('MDP_DE_DEPART', 'Biblio-CP-2026');

// Longueur minimale d'un nouveau mot de passe (recommandation ANSSI : 12 caractères)
define('MDP_LONGUEUR_MIN', 12);

// Codes des états (table ETAT)
define('ETAT_DISPONIBLE', 1);
define('ETAT_EMPRUNTE', 2);
define('ETAT_INDISPONIBLE', 3);
