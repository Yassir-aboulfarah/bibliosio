<?php
// =====================================================================
//  config.php : les réglages de BiblioSio
//  Tu adaptes ces valeurs à ton serveur (WAMP, XAMPP, MAMP, Laragon...).
// =====================================================================

// Connexion à la base "ecole" créée par creation_bibliotheque_S5bPlus.sql
define('BDD_HOTE', 'localhost');
define('BDD_NOM', 'ecole');
define('BDD_UTILISATEUR', 'root');   // sous WAMP/XAMPP : root
define('BDD_MOT_DE_PASSE', '');      // sous WAMP/XAMPP : vide ; sous MAMP : root

// Nom de l'application, affiché dans l'en-tête et l'onglet du navigateur
define('APP_NOM', 'BiblioSio');

// Nombre de livres par page dans le catalogue
define('LIVRES_PAR_PAGE', 12);

// Dossier où tu ranges les couvertures envoyées depuis l'espace maîtresse
define('DOSSIER_COUVERTURES', __DIR__ . '/../images/livres/');
define('URL_COUVERTURES', 'images/livres/');

// Taille maximale d'une couverture : 2 Mo
define('TAILLE_MAX_COUVERTURE', 2 * 1024 * 1024);

// Codes des états (table ETAT)
define('ETAT_DISPONIBLE', 1);
define('ETAT_EMPRUNTE', 2);
define('ETAT_INDISPONIBLE', 3);
