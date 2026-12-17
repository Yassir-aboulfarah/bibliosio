-- =====================================================================
--  maj_vrais_livres.sql
--  Pour une base DÉJÀ installée avec l'ancien jeu d'essai (LIVRE A, LIVRE B...).
--  1. Les livres prennent de vrais titres (titre – auteur).
--  2. Chaque livre est relié à sa couverture images/livres/LIV1.png ... LIV36.png.
--  Tu ne touches qu'aux livres du jeu d'essai qui n'ont pas encore été modifiés.
--  (Une base créée avec le nouveau script de création n'en a pas besoin.)
-- =====================================================================

-- Tu indiques que ce script est écrit en UTF-8 (accents, tirets « – »),
-- sinon un client MySQL réglé en latin1 abîme les accents (Ã©).
SET NAMES utf8mb4;

UPDATE LIVRE SET ImageLivre = CONCAT('LIV', IdLIVRE, '.png')
WHERE IdLIVRE BETWEEN 1 AND 36 AND ImageLivre = CONCAT('LIV', IdLIVRE);

UPDATE LIVRE SET TitreLivre = CASE IdLIVRE
    WHEN 1 THEN 'L''Étranger – Albert Camus'
    WHEN 2 THEN 'La Peste – Albert Camus'
    WHEN 3 THEN 'Le Mythe de Sisyphe – Albert Camus'
    WHEN 4 THEN 'La Métamorphose – Franz Kafka'
    WHEN 5 THEN 'Le Procès – Franz Kafka'
    WHEN 6 THEN 'Le Château – Franz Kafka'
    WHEN 7 THEN 'Les Misérables – Victor Hugo'
    WHEN 8 THEN 'Notre-Dame de Paris – Victor Hugo'
    WHEN 9 THEN 'Le Petit Prince – Antoine de Saint-Exupéry'
    WHEN 10 THEN 'Madame Bovary – Gustave Flaubert'
    WHEN 11 THEN 'Germinal – Émile Zola'
    WHEN 12 THEN 'Candide – Voltaire'
    WHEN 13 THEN 'Le Comte de Monte-Cristo – Alexandre Dumas'
    WHEN 14 THEN 'Les Trois Mousquetaires – Alexandre Dumas'
    WHEN 15 THEN 'Vingt mille lieues sous les mers – Jules Verne'
    WHEN 16 THEN 'Le Tour du monde en quatre-vingts jours – Jules Verne'
    WHEN 17 THEN 'Le Rouge et le Noir – Stendhal'
    WHEN 18 THEN 'Le Père Goriot – Honoré de Balzac'
    WHEN 19 THEN 'Bel-Ami – Guy de Maupassant'
    WHEN 20 THEN 'Les Fleurs du mal – Charles Baudelaire'
    WHEN 21 THEN '1984 – George Orwell'
    WHEN 22 THEN 'La Ferme des animaux – George Orwell'
    WHEN 23 THEN 'Crime et Châtiment – Fiodor Dostoïevski'
    WHEN 24 THEN 'Don Quichotte – Miguel de Cervantès'
    WHEN 25 THEN 'Le Vieil Homme et la Mer – Ernest Hemingway'
    WHEN 26 THEN 'Cent ans de solitude – Gabriel García Márquez'
    WHEN 27 THEN 'L''Alchimiste – Paulo Coelho'
    WHEN 28 THEN 'Orgueil et Préjugés – Jane Austen'
    WHEN 29 THEN 'Frankenstein – Mary Shelley'
    WHEN 30 THEN 'Le Hobbit – J.R.R. Tolkien'
    WHEN 31 THEN 'L''Enfant noir – Camara Laye'
    WHEN 32 THEN 'La Boîte à merveilles – Ahmed Sefrioui'
    WHEN 33 THEN 'L''Enfant de sable – Tahar Ben Jelloun'
    WHEN 34 THEN 'Les Mille et Une Nuits – Anonyme'
    WHEN 35 THEN 'Le Petit Nicolas – René Goscinny'
    WHEN 36 THEN 'Harry Potter à l''école des sorciers – J.K. Rowling'
END
WHERE IdLIVRE BETWEEN 1 AND 36 AND TitreLivre LIKE 'LIVRE _';

SELECT IdLIVRE, TitreLivre, ImageLivre FROM LIVRE WHERE IdLIVRE <= 36 ORDER BY IdLIVRE;
