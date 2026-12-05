-- Qivvi : données de démonstration (2 quiz publiés et 4 étudiants)
-- ATTENTION : supprime tous les quiz, les résultats et les comptes étudiants.
-- Importer init.sql avant ce fichier.

SET NAMES utf8mb4;
START TRANSACTION;

DELETE FROM tentatives;
DELETE FROM reponses;
DELETE FROM questions;
DELETE FROM quiz;
DELETE FROM users WHERE role = 'etudiant';

-- Étudiants (mots de passe hachés)
INSERT INTO users (username, password, role) VALUES
('PAUL', '$2y$10$nSp2Uz72RUX6jjUDzCtOgOGPFSarTYSZy2zKsWedQueTVecsTHNhq', 'etudiant'),
('SAMIA', '$2y$10$w5ajcKjCWAYUi/yl7kesq.nlfCyM3oRmuRj/9FNxT6quRmbZamngK', 'etudiant'),
('ILIANE', '$2y$10$2syBg7Fr5ufRn6c15hyshevyd0WPOM3oIlwqe6.TE2c.SL9CaYwE6', 'etudiant'),
('ILIAS', '$2y$10$2gvze1AypHg7XKxf22LN6uHO/XV9CoBA6Pgdv1Q/1cjdp/TsayP/2', 'etudiant');

-- Les quiz appartiennent à l'enseignant Farid
SET @prof = (SELECT id FROM users WHERE username = 'Farid' AND role = 'enseignant');

-- ===== Quiz : Approche Agile =====
INSERT INTO quiz (titre, user_id, statut) VALUES ('Approche Agile', @prof, 'publie');
SET @quiz = LAST_INSERT_ID();

INSERT INTO questions (enonce, type, quiz_id) VALUES ('L''approche Agile est une approche basée sur la prédiction', 'vrai_faux', @quiz);
SET @question = LAST_INSERT_ID();
INSERT INTO reponses (texte, est_correcte, question_id) VALUES
('Faux', 1, @question),
('Vrai', 0, @question);

INSERT INTO questions (enonce, type, quiz_id) VALUES ('L''objectif de chaque sprint est de produire des fonctionnalités entièrement fonctionnelles', 'vrai_faux', @quiz);
SET @question = LAST_INSERT_ID();
INSERT INTO reponses (texte, est_correcte, question_id) VALUES
('Faux', 0, @question),
('Vrai', 1, @question);

INSERT INTO questions (enonce, type, quiz_id) VALUES ('En quelle année a été écrit le Manifeste Agile ?', 'choix_multiple', @quiz);
SET @question = LAST_INSERT_ID();
INSERT INTO reponses (texte, est_correcte, question_id) VALUES
('2000', 0, @question),
('2013', 0, @question),
('2005', 0, @question),
('2001', 1, @question),
('2017', 0, @question);

INSERT INTO questions (enonce, type, quiz_id) VALUES ('Quand une réunion est effectuée avec l''équipe Agile (exemple l''équipe de Scrum Master) ?', 'choix_multiple', @quiz);
SET @question = LAST_INSERT_ID();
INSERT INTO reponses (texte, est_correcte, question_id) VALUES
('Chaque fois que l''équipe suggère', 0, @question),
('À la fin de chaque Sprint', 1, @question),
('En cas de besoin', 0, @question),
('Chaque fois que le Product Owner suggère', 0, @question),
('Chaque fois que le Scrum Master suggère', 0, @question);

-- ===== Quiz : Approche Traditionnelle =====
INSERT INTO quiz (titre, user_id, statut) VALUES ('Approche Traditionnelle', @prof, 'publie');
SET @quiz = LAST_INSERT_ID();

INSERT INTO questions (enonce, type, quiz_id) VALUES ('Une définition du projet garantit :', 'choix_multiple', @quiz);
SET @question = LAST_INSERT_ID();
INSERT INTO reponses (texte, est_correcte, question_id) VALUES
('La compréhension des rôles et des responsabilités entre les différents membres de l''équipe du projet dans la réalisation des exigences du projet.', 0, @question),
('La compréhension commune de l''objectif, des exigences, des besoins financiers, des risques et des contraintes du projet.', 1, @question),
('La réduction des conflits entre les membres de l''équipe du projet.', 0, @question);

INSERT INTO questions (enonce, type, quiz_id) VALUES ('Qui est le principal décideur en cas de changement majeur dans la livraison du projet ?', 'choix_multiple', @quiz);
SET @question = LAST_INSERT_ID();
INSERT INTO reponses (texte, est_correcte, question_id) VALUES
('Le mandataire.', 0, @question),
('L''équipe du projet', 0, @question),
('Le chef de projet.', 0, @question),
('Le promoteur.', 1, @question);

INSERT INTO questions (enonce, type, quiz_id) VALUES ('Parmi les informations suivantes, lesquelles sont de la responsabilité du chef de projet ?', 'choix_multiple', @quiz);
SET @question = LAST_INSERT_ID();
INSERT INTO reponses (texte, est_correcte, question_id) VALUES
('Affecter le personnel', 0, @question),
('Planifier le projet', 0, @question),
('Identifier les tâches à réaliser', 0, @question),
('Évaluer la performance de l''équipe', 0, @question),
('Tous les choix sont corrects.', 1, @question);

INSERT INTO questions (enonce, type, quiz_id) VALUES ('Un projet est défini comme étant unique et temporaire, avec un début et une fin indéfinie.', 'vrai_faux', @quiz);
SET @question = LAST_INSERT_ID();
INSERT INTO reponses (texte, est_correcte, question_id) VALUES
('Faux', 1, @question),
('Vrai', 0, @question);

COMMIT;
