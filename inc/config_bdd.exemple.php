<?php
// =====================================================================
//  config_bdd.exemple.php : MODÈLE des paramètres de connexion
//  1. Copie ce fichier et renomme la copie en config_bdd.php
//  2. Remplis tes valeurs
//  config_bdd.php contient le mot de passe : il est dans .gitignore,
//  il n'est donc JAMAIS envoyé sur GitHub. Ce modèle, lui, est publié.
// =====================================================================

// --- En local (WAMP, XAMPP, Laragon) ---
define('BDD_HOTE', 'localhost');
define('BDD_PORT', 3306);            // WAMP : 3306 = MySQL, 3307 = MariaDB
define('BDD_NOM', 'ecole');
define('BDD_UTILISATEUR', 'root');   // sous WAMP/XAMPP : root
define('BDD_MOT_DE_PASSE', '');      // sous WAMP/XAMPP : vide ; sous MAMP : root

// --- En ligne chez alwaysdata : remplace les 5 lignes ci-dessus par ---
// define('BDD_HOTE', 'mysql-COMPTE.alwaysdata.net');
// define('BDD_PORT', 3306);
// define('BDD_NOM', 'COMPTE_ecole');
// define('BDD_UTILISATEUR', 'COMPTE');
// define('BDD_MOT_DE_PASSE', 'ton_mot_de_passe_mysql');
