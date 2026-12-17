-- =====================================================================
--  creation_bibliotheque_S5bPlus.sql
--  Script de création de la base de données "ecole"
--  Application Web : gestion de la bibliothèque de la classe (BTS SIO SLAM)
--  SGBD : MySQL 8 / MariaDB 10.2 ou plus (via phpMyAdmin)
--
--  Version S5bPlus : le script de base + la table MAITRESSE
--  (défi 1 « Protéger l'espace » : la fenêtre de connexion).
--
--  Ce script te permet de tout reconstruire en une seule fois :
--  la base, les tables, les clés et le jeu d'essai.
--  Tu peux le relancer autant de fois que tu veux : il repart de zéro.
--
--  Compte de la maîtresse créé :  identifiant  maitresse
--                                 mot de passe Biblio-CP-2026
-- =====================================================================


-- Tu indiques que ce script est écrit en UTF-8 (accents, tirets « – »),
-- sinon un client MySQL réglé en latin1 abîme les accents (Ã©).
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. Tu crées la base de données
-- ---------------------------------------------------------------------
-- Tu utilises IF NOT EXISTS pour ne pas avoir d'erreur si la base existe déjà.
-- Tu choisis l'encodage utf8mb4 : il gère tous les caractères
-- (accents, emojis...), alors que l'ancien "utf8" de MySQL est limité.
CREATE DATABASE IF NOT EXISTS ecole
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

-- Tu te places dans la base "ecole" : toutes les tables seront créées dedans.
USE ecole;


-- ---------------------------------------------------------------------
-- 2. Tu supprimes les anciennes tables (si elles existent)
-- ---------------------------------------------------------------------
-- Tu supprimes d'abord les tables qui dépendent des autres (EMPRUNT
-- dépend de ELEVE et LIVRE, LIVRE dépend de ETAT). Sinon, MySQL refuse
-- à cause des clés étrangères.
-- MAITRESSE ne dépend de personne : tu peux la supprimer à n'importe quel moment.
-- Attention : tu perds toutes les données de ces tables !
DROP TABLE IF EXISTS EMPRUNT;
DROP TABLE IF EXISTS LIVRE;
DROP TABLE IF EXISTS ELEVE;
DROP TABLE IF EXISTS ETAT;
DROP TABLE IF EXISTS MAITRESSE;


-- ---------------------------------------------------------------------
-- 3. Tu crées les tables
-- ---------------------------------------------------------------------
-- Tu crées les tables dans l'ordre inverse : d'abord celles qui ne
-- dépendent de personne (ETAT, ELEVE), puis LIVRE, puis EMPRUNT.
-- Tu utilises le moteur InnoDB car c'est le seul qui vérifie vraiment
-- les clés étrangères (MyISAM les ignore).

-- Tu crées la table ETAT : elle contient les états possibles d'un livre
-- (disponible, emprunté, indisponible).
CREATE TABLE ETAT (
   CdETAT   INT          NOT NULL AUTO_INCREMENT,  -- tu numérotes automatiquement chaque état
   LibEtat  VARCHAR(45)  NOT NULL,                 -- tu donnes obligatoirement un libellé
   PRIMARY KEY (CdETAT),                           -- CdETAT identifie chaque état de façon unique
   UNIQUE (LibEtat)                                -- tu interdis deux états avec le même libellé
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tu crées la table ELEVE : une ligne par élève de la classe.
CREATE TABLE ELEVE (
   IdELEVE      INT           NOT NULL AUTO_INCREMENT,  -- tu numérotes automatiquement chaque élève
   NomEleve     VARCHAR(45)   NOT NULL,                 -- le nom est obligatoire
   PrenomEleve  VARCHAR(45)   NOT NULL,                 -- le prénom est obligatoire
   ImageEleve   VARCHAR(255)  NULL,                     -- tu stockes le chemin de la photo (facultatif)
   LoginEleve   VARCHAR(45)   NULL,                     -- identifiant du compte élève (vide = pas de compte)
   MdpEleve     VARCHAR(255)  NULL,                     -- HASH du mot de passe, jamais le mot de passe
   PRIMARY KEY (IdELEVE),
   UNIQUE KEY uq_login_eleve (LoginEleve)               -- deux élèves ne peuvent pas avoir le même identifiant
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tu crées la table LIVRE : une ligne par livre de la bibliothèque.
CREATE TABLE LIVRE (
   IdLIVRE     INT           NOT NULL AUTO_INCREMENT,  -- tu numérotes automatiquement chaque livre
   TitreLivre  VARCHAR(100)  NOT NULL,                 -- le titre est obligatoire
   CdETAT      INT           NOT NULL,                 -- tu relies chaque livre à un état
   ImageLivre  VARCHAR(255)  NULL,                     -- tu stockes le chemin de l'image (facultatif)
   PRIMARY KEY (IdLIVRE),
   -- Tu déclares la clé étrangère : CdETAT doit exister dans la table ETAT.
   -- ON DELETE RESTRICT : tu ne peux pas supprimer un état encore utilisé par un livre.
   -- ON UPDATE CASCADE  : si tu changes le numéro d'un état, les livres suivent.
   CONSTRAINT fk_livre_etat
      FOREIGN KEY (CdETAT) REFERENCES ETAT(CdETAT)
      ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tu crées la table EMPRUNT : elle vient de l'association EMPRUNTER du MCD
-- (cardinalités 0,n - 0,n entre ELEVE et LIVRE).
CREATE TABLE EMPRUNT (
   IdELEVE     INT   NOT NULL,   -- tu reprends l'identifiant de l'élève
   IdLIVRE     INT   NOT NULL,   -- tu reprends l'identifiant du livre
   DateDebut   DATE  NOT NULL,   -- tu notes obligatoirement le jour de l'emprunt
   DatePrevue  DATE  NOT NULL,   -- tu notes obligatoirement la date de retour prévue
   DateRetour  DATE  NULL,       -- tu laisses NULL tant que le livre n'est pas rendu
   -- Ta clé primaire est composée de IdELEVE + IdLIVRE + DateDebut.
   -- Avec DateDebut dans la clé, un élève peut emprunter le même livre
   -- plusieurs fois (à des dates différentes) : chaque emprunt a sa propre
   -- ligne et tu gardes tout l'historique.
   PRIMARY KEY (IdELEVE, IdLIVRE, DateDebut),
   -- Tu vérifies que l'élève et le livre existent bien avant d'enregistrer l'emprunt.
   -- Tu ne peux pas supprimer un élève ou un livre qui a un emprunt.
   CONSTRAINT fk_emprunt_eleve
      FOREIGN KEY (IdELEVE) REFERENCES ELEVE(IdELEVE)
      ON UPDATE CASCADE ON DELETE RESTRICT,
   CONSTRAINT fk_emprunt_livre
      FOREIGN KEY (IdLIVRE) REFERENCES LIVRE(IdLIVRE)
      ON UPDATE CASCADE ON DELETE RESTRICT,
   -- Tu contrôles la cohérence des dates : tu ne peux pas prévoir
   -- ou rendre un livre avant de l'avoir emprunté.
   -- (Contrôle actif à partir de MySQL 8.0.16 / MariaDB 10.2.)
   CONSTRAINT chk_dates_prevue CHECK (DatePrevue >= DateDebut),
   CONSTRAINT chk_dates_retour CHECK (DateRetour IS NULL OR DateRetour >= DateDebut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- S5bPlus - Tu crées la table MAITRESSE : une ligne par compte qui peut
-- ouvrir l'espace de la maîtresse (fenêtre de connexion connexion.php).
CREATE TABLE MAITRESSE (
   IdMAITRESSE     INT           NOT NULL AUTO_INCREMENT,  -- tu numérotes automatiquement chaque compte
   LoginMaitresse  VARCHAR(45)   NOT NULL,                 -- l'identifiant tapé à la connexion
   MdpMaitresse    VARCHAR(255)  NOT NULL,                 -- tu stockes le HASH, jamais le mot de passe
   PRIMARY KEY (IdMAITRESSE),
   UNIQUE (LoginMaitresse)                                 -- tu interdis deux comptes avec le même identifiant
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- 4. Tu insères le jeu d'essai
-- ---------------------------------------------------------------------
-- Tu insères d'abord les états, car les livres en ont besoin
-- (sinon la clé étrangère refuse les livres).
-- Tu reprends les trois états demandés dans l'énoncé.
INSERT INTO `ETAT` (`CdETAT`, `LibEtat`) VALUES
(1, 'Disponible'),
(2, 'Emprunté'),
(3, 'Indisponible');

-- Tu insères les 27 élèves. Tu donnes toi-même les identifiants
-- pour pouvoir les réutiliser dans les emprunts.
INSERT INTO `ELEVE` (`IdELEVE`, `NomEleve`, `PrenomEleve`, `ImageEleve`) VALUES
(1, 'A', 'Aude', 'IMAGE1'),
(2, 'B', 'Béatrice', 'IMAGE2'),
(3, 'C', 'Christophe', 'IMAGE3'),
(4, 'D', 'Denis', 'IMAGE4'),
(5, 'E', 'Estelle', 'IMAGE5'),
(6, 'F', 'Florian', 'IMAGE6'),
(7, 'G', 'Gwladys', 'IMAGE7'),
(8, 'H', 'Hugo', 'IMAGE8'),
(9, 'I', 'Ingrind', 'IMAGE9'),
(10, 'J', 'Jules', 'IMAGE10'),
(11, 'K', 'Kassandra', 'IMAGE11'),
(12, 'L', 'Laurent', 'IMAGE12'),
(13, 'M', 'Maud', 'IMAGE13'),
(14, 'N', 'Nicolas', 'IMAGE14'),
(15, 'O', 'Océane', 'IMAGE15'),
(16, 'P', 'Paul', 'IMAGE16'),
(17, 'Q', 'Quentin', 'IMAGE17'),
(18, 'R', 'Romane', 'IMAGE18'),
(19, 'S', 'Sara', 'IMAGE19'),
(20, 'T', 'Thomas', 'IMAGE20'),
(21, 'U', 'Ugo', 'IMAGE21'),
(22, 'V', 'Vanessa', 'IMAGE22'),
(23, 'W', 'Wendy', 'IMAGE23'),
(24, 'X', 'Xavier', 'IMAGE24'),
(25, 'Y', 'Yona', 'IMAGE25'),
(26, 'Z', 'Zack', 'IMAGE26'),
(27, 'AA', 'Laurent', 'IMAGE27');

-- Tu insères les 36 livres (de vrais titres d'auteurs : Camus, Kafka, Hugo...). Pour l'instant, tu les mets tous à l'état 1
-- (Disponible), puisque la table EMPRUNT est encore vide.
INSERT INTO `LIVRE` (`IdLIVRE`, `TitreLivre`, `CdETAT`, `ImageLivre`) VALUES
(1, 'L''Étranger – Albert Camus', 1, 'LIV1.png'),
(2, 'La Peste – Albert Camus', 1, 'LIV2.png'),
(3, 'Le Mythe de Sisyphe – Albert Camus', 1, 'LIV3.png'),
(4, 'La Métamorphose – Franz Kafka', 1, 'LIV4.png'),
(5, 'Le Procès – Franz Kafka', 1, 'LIV5.png'),
(6, 'Le Château – Franz Kafka', 1, 'LIV6.png'),
(7, 'Les Misérables – Victor Hugo', 1, 'LIV7.png'),
(8, 'Notre-Dame de Paris – Victor Hugo', 1, 'LIV8.png'),
(9, 'Le Petit Prince – Antoine de Saint-Exupéry', 1, 'LIV9.png'),
(10, 'Madame Bovary – Gustave Flaubert', 1, 'LIV10.png'),
(11, 'Germinal – Émile Zola', 1, 'LIV11.png'),
(12, 'Candide – Voltaire', 1, 'LIV12.png'),
(13, 'Le Comte de Monte-Cristo – Alexandre Dumas', 1, 'LIV13.png'),
(14, 'Les Trois Mousquetaires – Alexandre Dumas', 1, 'LIV14.png'),
(15, 'Vingt mille lieues sous les mers – Jules Verne', 1, 'LIV15.png'),
(16, 'Le Tour du monde en quatre-vingts jours – Jules Verne', 1, 'LIV16.png'),
(17, 'Le Rouge et le Noir – Stendhal', 1, 'LIV17.png'),
(18, 'Le Père Goriot – Honoré de Balzac', 1, 'LIV18.png'),
(19, 'Bel-Ami – Guy de Maupassant', 1, 'LIV19.png'),
(20, 'Les Fleurs du mal – Charles Baudelaire', 1, 'LIV20.png'),
(21, '1984 – George Orwell', 1, 'LIV21.png'),
(22, 'La Ferme des animaux – George Orwell', 1, 'LIV22.png'),
(23, 'Crime et Châtiment – Fiodor Dostoïevski', 1, 'LIV23.png'),
(24, 'Don Quichotte – Miguel de Cervantès', 1, 'LIV24.png'),
(25, 'Le Vieil Homme et la Mer – Ernest Hemingway', 1, 'LIV25.png'),
(26, 'Cent ans de solitude – Gabriel García Márquez', 1, 'LIV26.png'),
(27, 'L''Alchimiste – Paulo Coelho', 1, 'LIV27.png'),
(28, 'Orgueil et Préjugés – Jane Austen', 1, 'LIV28.png'),
(29, 'Frankenstein – Mary Shelley', 1, 'LIV29.png'),
(30, 'Le Hobbit – J.R.R. Tolkien', 1, 'LIV30.png'),
(31, 'L''Enfant noir – Camara Laye', 1, 'LIV31.png'),
(32, 'La Boîte à merveilles – Ahmed Sefrioui', 1, 'LIV32.png'),
(33, 'L''Enfant de sable – Tahar Ben Jelloun', 1, 'LIV33.png'),
(34, 'Les Mille et Une Nuits – Anonyme', 1, 'LIV34.png'),
(35, 'Le Petit Nicolas – René Goscinny', 1, 'LIV35.png'),
(36, 'Harry Potter à l''école des sorciers – J.K. Rowling', 1, 'LIV36.png');

-- Tu n'insères aucun emprunt pour l'instant : la table EMPRUNT reste vide.
-- Tu l'alimenteras plus tard depuis l'application PHP.

-- S5bPlus - Tu insères le compte de la maîtresse.
-- Le mot de passe Biblio-CP-2026 n'apparaît nulle part : tu stockes
-- seulement son hash, fabriqué en PHP avec :
--    password_hash('Biblio-CP-2026', PASSWORD_DEFAULT)
-- Pour changer de mot de passe, tu fabriques un nouveau hash et tu fais
-- un UPDATE (voir le cours S5bPlus, défi 1, étape 1).
INSERT INTO `MAITRESSE` (`LoginMaitresse`, `MdpMaitresse`) VALUES
('maitresse', '$2y$10$yWDZWcN2EP3PpBVM./oll.YNRdj.OhvCoam7P9JdZUAm.4FG/qCY2');


-- ---------------------------------------------------------------------
-- 5. Tu vérifies ton travail
-- ---------------------------------------------------------------------
-- Tu comptes les lignes de chaque table.
-- Tu dois obtenir : 3 états, 27 élèves, 36 livres, 0 emprunt et 1 compte maîtresse.
SELECT 'ETAT' AS table_verifiee, COUNT(*) AS nb_lignes FROM ETAT
UNION ALL SELECT 'ELEVE',     COUNT(*) FROM ELEVE
UNION ALL SELECT 'LIVRE',     COUNT(*) FROM LIVRE
UNION ALL SELECT 'EMPRUNT',   COUNT(*) FROM EMPRUNT
UNION ALL SELECT 'MAITRESSE', COUNT(*) FROM MAITRESSE;
