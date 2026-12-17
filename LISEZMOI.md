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
| `mot_de_passe.php` | Changer le mot de passe de la maîtresse | Maîtresse |
| `emprunt.php` | Prêter un livre disponible à un élève, avec la date de retour prévue | Maîtresse |
| `emprunt_retour.php` | Noter le retour d'un livre (bouton « Rendu ») | Maîtresse |
| `eleves.php`, `eleve_compte.php` | Créer le compte d'un élève, lui donner un nouveau mot de passe, fermer le compte | Maîtresse |
| `connexion_eleve.php` | Connexion d'un élève | Public |
| `eleve.php` | Espace élève : ses livres en cours (date de retour, retard) et ses anciens emprunts | Élève |

## Installation (WAMP, XAMPP, MAMP ou Laragon)

1. Copie le dossier `bibliosio` dans le dossier web (`www` sous WAMP, `htdocs` sous XAMPP).
2. Dans phpMyAdmin, exécute le script **`creation_bibliotheque_S5bPlus.sql`** du projet : il crée la base `ecole`, les tables (dont `MAITRESSE`) et le jeu d'essai.
3. Copie `inc/config_bdd.exemple.php` en **`inc/config_bdd.php`** et vérifie l'utilisateur, le mot de passe et le port MySQL (`root` / vide sous WAMP et XAMPP, `root` / `root` sous MAMP ; port 3307 si ta base est dans MariaDB sous WAMP).
4. Vérifie que PHP peut écrire dans `images/livres/` : c'est là que vont les couvertures envoyées.
5. Ouvre `http://localhost/bibliosio/` dans le navigateur.

Compte de la maîtresse créé par le script : identifiant `maitresse`, mot de passe `Biblio-CP-2026`. Change-le dès les premiers essais depuis **Espace maîtresse > Changer mon mot de passe** : tant que c'est le mot de passe de départ, le tableau de bord affiche un avertissement.

## Mise en ligne (alwaysdata ou InfinityFree)

GitHub stocke le code mais n'exécute pas le PHP : l'application est déployée chez un hébergeur PHP + MySQL.

1. Crée un compte gratuit sur alwaysdata (100 Mo, sans carte bancaire). Le site sera `https://COMPTE.alwaysdata.net`.
2. **Bases de données > MySQL** : crée la base `COMPTE_ecole`.
3. Dans **phpMyAdmin**, sélectionne cette base, puis importe **`sql/creation_bibliotheque_S5bPlus_hebergeur.sql`** (la même chose que le script local, sans `CREATE DATABASE` ni `USE`, interdits chez un hébergeur).
4. **Change le mot de passe de la maîtresse avant d'envoyer les fichiers** : en local, change-le avec la page « Changer mon mot de passe », copie la valeur `MdpMaitresse` dans le phpMyAdmin local (table `MAITRESSE`), puis dans le phpMyAdmin de l'hébergeur : table `MAITRESSE` > **Modifier** > colle cette valeur dans `MdpMaitresse` > **Exécuter**. Le site n'est ainsi jamais en ligne avec `Biblio-CP-2026`.
5. Envoie les fichiers dans le dossier `www` en SFTP avec FileZilla (hôte `ssh-COMPTE.alwaysdata.net`, port 22).
6. Sur le serveur, ouvre `inc/config_bdd.php` (FileZilla : clic droit > Afficher/Éditer) et mets l'hôte `mysql-COMPTE.alwaysdata.net`, la base `COMPTE_ecole`, l'utilisateur et le mot de passe MySQL d'alwaysdata. Ta version locale ne change pas, et ce fichier ne va jamais sur GitHub.
7. Teste en ligne : le catalogue, une fiche, la connexion avec le nouveau mot de passe (pas d'avertissement rouge), puis l'ajout d'un livre avec une image (ça vérifie que PHP peut écrire dans `images/livres/`).

Avec **InfinityFree**, c'est la même méthode : l'hôte MySQL, le nom de la base et l'utilisateur sont affichés dans le panneau (rubrique MySQL Databases), et les fichiers vont dans le dossier `htdocs`, en FTP.

Base déjà installée avant les comptes élèves ? Lance une fois `sql/maj_comptes_eleves.sql` (phpMyAdmin > SQL) : il ajoute les colonnes `LoginEleve` et `MdpEleve` à la table ELEVE.

Attention : sur le serveur Linux, les noms de tables respectent les majuscules (`LIVRE` n'est pas `livre`). Le code utilise exactement les noms du script SQL.

PHP 8.0 ou plus est nécessaire, avec les extensions `pdo_mysql`, `fileinfo` et `mbstring` (actives par défaut sous WAMP et XAMPP ; sous Ubuntu : `sudo apt install php-mysql php-mbstring`).

## Organisation des fichiers

```
bibliosio/
├── index.php, catalogue.php, livre.php        pages publiques
├── connexion.php, deconnexion.php             connexion de la maîtresse
├── maitresse.php, livre_form.php,
│   livre_etat.php, livre_supprimer.php,
│   mot_de_passe.php                           espace maîtresse
├── inc/
│   ├── config.php      réglages de l'application (constantes)
│   ├── config_bdd.php  connexion à la base : NON publié sur GitHub (.gitignore)
│   ├── config_bdd.exemple.php  modèle à copier en config_bdd.php
│   ├── .htaccess       interdit l'ouverture directe du dossier inc
│   ├── init.php        session + connexion PDO (inclus en premier partout)
│   ├── fonctions.php   fonctions communes (échappement, CSRF, couvertures, icônes)
│   ├── entete.php      haut de page (logo, menu, titre)
│   ├── pied.php        colonne de droite + pied de page
│   └── carte_livre.php vignette d'un livre
├── css/style.css       la charte graphique
├── js/bibliosio.js     menu mobile, agrandir le texte, confirmations
├── images/livres/      couvertures envoyées (.htaccess : aucun PHP exécuté ici)
└── sql/                script de la base (local + hébergeur), protégé par .htaccess
```

## Sécurité mise en place

- **Injection SQL** : toutes les requêtes avec une donnée du visiteur sont préparées (PDO, paramètres nommés).
- **XSS** : tout texte affiché passe par la fonction `e()` (`htmlspecialchars`).
- **CSRF** : chaque formulaire POST contient un jeton vérifié par `csrf_verifier()`.
- **Mots de passe** : `password_verify()` sur le hash de la table `MAITRESSE`, et `session_regenerate_id()` à la connexion.
- **Force brute** : après 5 échecs, la connexion est bloquée 30 secondes.
- **Envoi de fichiers** : type réel vérifié avec `finfo` (JPG, PNG, WEBP, GIF), 2 Mo au plus, nom de fichier aléatoire.
- **Intégrité** : un livre qui figure dans `EMPRUNT` ne peut pas être supprimé (clé étrangère `ON DELETE RESTRICT`) : l'application le signale et conseille l'état « Indisponible ».
- **Secrets** : le mot de passe de la base est dans `inc/config_bdd.php`, exclu de Git par `.gitignore`. Seul le modèle sans mot de passe est publié.
- **Erreurs** : le visiteur ne voit jamais le détail d'une erreur SQL ; il est écrit dans le journal du serveur.

## Ce que j'ai ajouté à la version de départ

| Ajout | Pourquoi |
|---|---|
| `inc/config_bdd.php` séparé + `.gitignore` + modèle `config_bdd.exemple.php` | Aucun mot de passe sur GitHub ; un seul fichier à changer entre le local et l'hébergeur |
| Port MySQL réglable (`BDD_PORT`) | WAMP place MariaDB sur le port 3307 |
| `sql/creation_bibliotheque_S5bPlus_hebergeur.sql` | Import chez alwaysdata (pas de `CREATE DATABASE` ni de `USE`) |
| `.htaccess` dans `inc/`, `sql/` et `images/livres/` | Fichiers internes et script SQL non téléchargeables ; aucun PHP exécuté dans le dossier des couvertures |
| Déconnexion par formulaire POST avec jeton CSRF | Règle du cours : GET lit, POST modifie (un lien ou une image piégée ne peut plus déconnecter) |
| `mot_de_passe.php` + avertissement « mot de passe de départ » | Changer le mot de passe sans passer par phpMyAdmin, 12 caractères minimum |
| Déconnexion après 30 minutes sans activité | L'ordinateur de la classe peut rester allumé devant les élèves |
| En-têtes `nosniff`, `X-Frame-Options`, `Referrer-Policy` | Protections supplémentaires du navigateur (type de fichier, clickjacking) |
| Comptes élèves (`eleves.php`, `connexion_eleve.php`, `eleve.php`) + colonnes `LoginEleve` et `MdpEleve` dans ELEVE | Chaque élève voit ses propres emprunts. La maîtresse crée les comptes (pas d'e-mail en primaire) ; le mot de passe est tiré au hasard, affiché une seule fois, stocké en hash |
| Prêt et retour des livres (`emprunt.php`, `emprunt_retour.php`) | La table EMPRUNT est enfin remplie par l'application : la fiche affiche la date de retour prévue, le tableau de bord montre l'élève et les retards |

## Liens

- Application en ligne : https://bibliosio-yassir.infinityfreeapp.com (hébergée chez InfinityFree)
- Dépôt GitHub : https://github.com/Yassir-aboulfarah/bibliosio

## Couvertures

Les valeurs du jeu d'essai (`LIV1`, `LIV2`…) ne correspondent à aucun fichier : l'application dessine alors une couverture colorée avec le titre. Dès que tu envoies une image depuis l'espace maîtresse, elle la remplace.

## Charte graphique

Bandeau violet `#4b2483`, accents orange-rouge `#e2401c` sous les titres et sur l'onglet actif, fond lavande `#f2eff7`, cartes blanches arrondies, police Dosis (Google Fonts, avec une police de secours si le poste n'a pas Internet).

## Crédits des images

- Logo (le hibou qui lit) : création originale pour BiblioSio.
- Couvertures `images/livres/LIV*.png` : œuvres du **domaine public** trouvées sur Wikimedia Commons
  (illustrations des éditions d'époque pour 7 classiques, peintures de paysages anciennes pour les autres),
  avec le titre et l'auteur ajoutés en bas par `outils/couvertures_domaine_public.py`.
- La liste complète (œuvre, artiste, lien vers le fichier) est dans **`CREDITS_IMAGES.md`**, écrit par ce script.
- Les couvertures des éditeurs actuels ne sont pas utilisées : elles sont protégées par le droit d'auteur.
