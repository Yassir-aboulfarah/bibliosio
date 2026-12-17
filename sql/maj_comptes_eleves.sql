-- =====================================================================
--  maj_comptes_eleves.sql
--  Pour une base DÉJÀ installée : ajoute les comptes élèves à la table ELEVE.
--  À lancer UNE seule fois (phpMyAdmin > SQL, ou en ligne de commande).
--  Une base créée avec le nouveau script de création n'en a pas besoin.
-- =====================================================================
SET NAMES utf8mb4;

ALTER TABLE ELEVE
   ADD COLUMN LoginEleve VARCHAR(45)  NULL AFTER ImageEleve,   -- identifiant (vide = pas de compte)
   ADD COLUMN MdpEleve   VARCHAR(255) NULL AFTER LoginEleve,   -- HASH du mot de passe
   ADD UNIQUE KEY uq_login_eleve (LoginEleve);

DESCRIBE ELEVE;
