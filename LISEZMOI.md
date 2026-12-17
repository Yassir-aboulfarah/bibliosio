# BiblioSio

Application web PHP de la bibliothèque de la classe (atelier professionnel BTS SIO SLAM), consacrée aux **livres**.

## Ce que fait l'application

| Page | Rôle | Accès |
|---|---|---|
| `index.php` | Accueil : recherche, sélection de livres disponibles, mode d'emploi | Public |
| `catalogue.php` | Catalogue : recherche par titre, filtre par état, pagination (12 livres par page) | Public |
| `livre.php?id=…` | Fiche d'un livre : état, date de retour prévue, nombre d'emprunts | Public |
| `connexion.php` / `deconnexion.php` | Connexion de la maîtresse (table `MAITRESSE`) | Public |
| `maitresse.php` | Tableau de bord : changer l'état, modifier ou supprimer chaque livre | Maîtresse |
| `livre_form.php` | Ajouter un livre ou le modifier (titre, état, couverture) | Maîtresse |
| `livre_etat.php`, `livre_supprimer.php` | Traitements des formulaires du tableau de bord | Maîtresse |

## Installation (WAMP, XAMPP, MAMP ou Laragon)

1. Copie le dossier `bibliosio` dans le dossier web (`www` sous WAMP, `htdocs` sous XAMPP).
2. Dans phpMyAdmin, exécute le script **`creation_bibliotheque_S5bPlus.sql`** du projet : il crée la base `ecole`, les tables (dont `MAITRESSE`) et le jeu d'essai.
3. Ouvre `inc/config.php` et vérifie l'utilisateur et le mot de passe MySQL (`root` / vide sous WAMP et XAMPP, `root` / `root` sous MAMP).
4. Vérifie que PHP peut écrire dans `images/livres/` : c'est là que vont les couvertures envoyées.
5. Ouvre `http://localhost/bibliosio/` dans le navigateur.

Compte de la maîtresse créé par le script : identifiant `maitresse`, mot de passe `Biblio-CP-2026`. Change-le dès les premiers essais (nouveau hash avec `password_hash()` puis `UPDATE MAITRESSE`).

PHP 8.0 ou plus est nécessaire, avec les extensions `pdo_mysql` et `fileinfo` (actives par défaut sous WAMP et XAMPP).

## Organisation des fichiers

```
bibliosio/
├── index.php, catalogue.php, livre.php        pages publiques
├── connexion.php, deconnexion.php             connexion de la maîtresse
├── maitresse.php, livre_form.php,
│   livre_etat.php, livre_supprimer.php        espace maîtresse
├── inc/
│   ├── config.php      réglages (base de données, constantes)
│   ├── init.php        session + connexion PDO (inclus en premier partout)
│   ├── fonctions.php   fonctions communes (échappement, CSRF, couvertures, icônes)
│   ├── entete.php      haut de page (logo, menu, titre)
│   ├── pied.php        colonne de droite + pied de page
│   └── carte_livre.php vignette d'un livre
├── css/style.css       la charte graphique
├── js/bibliosio.js     menu mobile, agrandir le texte, confirmations
└── images/livres/      couvertures envoyées
```

## Sécurité mise en place

- **Injection SQL** : toutes les requêtes avec une donnée du visiteur sont préparées (PDO, paramètres nommés).
- **XSS** : tout texte affiché passe par la fonction `e()` (`htmlspecialchars`).
- **CSRF** : chaque formulaire POST contient un jeton vérifié par `csrf_verifier()`.
- **Mots de passe** : `password_verify()` sur le hash de la table `MAITRESSE`, et `session_regenerate_id()` à la connexion.
- **Force brute** : après 5 échecs, la connexion est bloquée 30 secondes.
- **Envoi de fichiers** : type réel vérifié avec `finfo` (JPG, PNG, WEBP, GIF), 2 Mo au plus, nom de fichier aléatoire.
- **Intégrité** : un livre qui figure dans `EMPRUNT` ne peut pas être supprimé (clé étrangère `ON DELETE RESTRICT`) : l'application le signale et conseille l'état « Indisponible ».

## Couvertures

Les valeurs du jeu d'essai (`LIV1`, `LIV2`…) ne correspondent à aucun fichier : l'application dessine alors une couverture colorée avec le titre. Dès que tu envoies une image depuis l'espace maîtresse, elle la remplace.

## Charte graphique

Bandeau violet `#4b2483`, accents orange-rouge `#e2401c` sous les titres et sur l'onglet actif, fond lavande `#f2eff7`, cartes blanches arrondies, police Dosis (Google Fonts, avec une police de secours si le poste n'a pas Internet).
