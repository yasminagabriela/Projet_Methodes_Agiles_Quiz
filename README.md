
# Qivvi – Quiz App

Qivvi est une application web de quiz qui permet aux enseignants de créer et de gérer des quiz, et aux étudiants d'y répondre et consulter leurs résultats.

Ce projet est réalisé en équipe dans le cadre du cours **Méthodes Agiles**, selon la méthodologie Scrum.

Pour y accéder, cliquer ici : https://qivvi.freehosting.dev

---

## Table des matières
- [Captures d'écran](#captures-décran)
- [Fonctionnalités](#fonctionnalités)
- [Technologies utilisées](#technologies-utilisées)
- [Structure du projet](#structure-du-projet)
- [Base de données](#base-de-données)
- [Installation](#installation)
- [Organisation du projet](#organisation-du-projet)
- [Tests et assurance qualité](#tests-et-assurance-qualité)
- [Équipe](#équipe)
- [État du projet](#état-du-projet)

---

## Captures d'écran

### Page de connexion
<img src="assets/images/login-page.png" alt="Page de connexion Qivvi" width="700">

### Tableau de bord enseignant
<img src="assets/images/dashboard-page.png" alt="Page de dashboard Qivvi" width="700">

## Fonctionnalités

### Authentification et sécurité

- Connexion avec choix du rôle : étudiant ou enseignant.
- Validation des champs et affichage des messages d'erreur.
- Gestion des sessions utilisateur.
- Protection des pages selon le rôle de l'utilisateur.
- Hachage des mots de passe avec `password_hash` et vérification avec `password_verify`.
- Changement de mot de passe depuis la page de connexion ou depuis un compte connecté.
- Déconnexion sécurisée.

### Espace enseignant

- Tableau de bord présentant les statistiques et la liste des quiz.
- Création de quiz avec un titre et une description.
- Modification et suppression des quiz.
- Ajout, modification et suppression de questions à choix multiple ou vrai/faux.
- Ajout de deux à cinq réponses par question.
- Sélection d'une ou plusieurs bonnes réponses.
- Enregistrement des quiz, des questions et des réponses dans la base de données.
- Aperçu des quiz avant leur publication.
- Gestion des statuts : brouillon et publié.
- Passage automatique d'un quiz publié en brouillon lors de sa modification.
- Publication et republication des quiz.
- Consultation des résultats des étudiants.
- Affichage de la moyenne de classe, des notes extrêmes et de la répartition des notes.
- Suivi des remises : nombre d'étudiants ayant remis le quiz et état de chacun (remis ou non remis).
- Liste des étudiants ayant obtenu une note supérieure ou égale à 60 %.
- Consultation du détail des réponses de chaque étudiant.
- Statistiques de réussite par question.

### Espace étudiant

- Consultation des quiz publiés.
- Participation aux quiz disponibles.
- Sélection et soumission des réponses.
- Calcul automatique du score et du pourcentage.
- Consultation des résultats après la soumission.
- Affichage des points obtenus par question.
- Affichage des bonnes et des mauvaises réponses.
- Enregistrement des tentatives et de leur détail dans la base de données.
- Restriction à une tentative par étudiant et par version publiée d'un quiz.
- Reprise possible après la modification et la republication d'un quiz.

### Interface utilisateur

- Interface simple et intuitive.
- Mode clair et mode sombre.
- Navigation adaptée au rôle de l'utilisateur.
- Messages de confirmation et d'erreur.
- Indicateurs visuels pour les bonnes et les mauvaises réponses.
- Affichage des réponses longues sans superposition des indicateurs.

---

## Technologies utilisées

| Technologie | Utilisation |
| --- | --- |
| HTML | Structure des pages web |
| CSS | Mise en page, design et thèmes |
| JavaScript | Interactions et gestion dynamique des formulaires |
| PHP | Traitement côté serveur et logique métier |
| PDO | Communication avec la base de données |
| MySQL / MariaDB | Stockage et gestion des données |
| XAMPP | Environnement de développement local |
| Git | Gestion des versions |
| GitHub | Collaboration, gestion des tâches et révision du code |

---

## Structure du projet

```text
Projet_Methodes_Agiles_Quiz/
├── index.php             Tableau de bord et liste des quiz
├── login.php             Page de connexion
├── logout.php            Déconnexion
├── pages/
│   ├── enseignant/       quiz, appercuQuiz, modifierQuestion, resultats
│   ├── etudiant/         passerQuiz, confirmationQuiz
│   ├── compte/           mdp, reinitialiser (mot de passe)
│   ├── apropos.php       Page « À propos »
│   └── error.php         Page d'erreur
├── actions/              Traitement du formulaire de connexion
├── api/                  Points d'entrée JSON (enregistrer, supprimer)
├── includes/             auth, header, footer
├── config/
│   └── db.php            Connexion à la base de données
├── database/
│   ├── init.php          Création des tables et des comptes de test (local)
│   ├── donneesDemo.php   Données de démonstration (local)
│   ├── init.sql          Création des tables et des comptes de test (en ligne)
│   └── donnees_demo.sql  Données de démonstration (en ligne)
└── assets/
    ├── css/              styles.css importe un fichier par section
    ├── images/
    └── js/
        ├── main.js       Point d'entrée (modules ES)
        ├── core/         Chemins et appels au serveur
        ├── composants/   Thème, boîte de confirmation, rôle, onglets
        ├── questions/    Formulaire et liste des questions
        └── pages/        Logique propre à chaque page
```

## Base de données

La base `quizbd` contient six tables, créées par `database/init.php` (ou `database/init.sql` en ligne) :

| Table | Colonnes principales | Relation |
| --- | --- | --- |
| `users` | `username`, `password` (haché), `role` (`etudiant` ou `enseignant`) | — |
| `quiz` | `titre`, `description`, `user_id`, `statut` (`brouillon` ou `publie`) | un enseignant a plusieurs quiz |
| `questions` | `enonce`, `type` (`choix_multiple` ou `vrai_faux`), `quiz_id` | un quiz a plusieurs questions |
| `reponses` | `texte`, `est_correcte`, `question_id` | une question a plusieurs réponses |
| `tentatives` | `user_id`, `quiz_id`, `score`, `total`, `pourcentage`, `date_remise` | un étudiant a au plus une tentative par quiz |
| `details_tentatives` | `tentative_id`, `numero`, `enonce`, `reponses_choisies`, `bonnes_reponses`, `est_correcte` | une tentative a un détail par question |

La suppression d'un quiz supprime ses questions et ses tentatives. La suppression d'une question supprime ses réponses, et la suppression d'une tentative supprime son détail (`ON DELETE CASCADE`).

Lorsqu'un quiz modifié est publié à nouveau, ses anciennes tentatives sont effacées et les étudiants peuvent le reprendre.

### Sécurité et intégrité des données

- Les mots de passe sont stockés sous forme de hachages.
- Les requêtes préparées PDO permettent de limiter les risques d'injection SQL.
- Les clés étrangères assurent la cohérence des relations entre les tables.
- Une contrainte d'unicité empêche l'enregistrement de plusieurs tentatives pour un même étudiant et un même quiz.
- Les transactions permettent de garantir la cohérence lors de l'enregistrement des quiz.

---

## Installation

1. Cloner le dépôt GitHub dans le dossier `htdocs` de XAMPP :

   ```bash
   git clone https://github.com/yasminagabriela/Projet_Methodes_Agiles_Quiz.git
   ```

2. Démarrer **Apache** et **MySQL** dans XAMPP.

3. Créer la base `quizbd`, les tables et les comptes de test en ouvrant :

   ```text
   http://localhost/Projet_Methodes_Agiles_Quiz/database/init.php
   ```

4. (Facultatif) Charger les données de démonstration :

   ```text
   http://localhost/Projet_Methodes_Agiles_Quiz/database/donneesDemo.php
   ```

5. Ouvrir l'application :

   ```text
   http://localhost/Projet_Methodes_Agiles_Quiz/
   ```

Par défaut, `config/db.php` se connecte à `localhost` avec l'utilisateur `root` sans mot de passe. Les scripts des étapes 3 et 4 fonctionnent seulement en local.

### Comptes de démonstration

Les comptes suivants permettent de tester les différents rôles de l'application.

| Nom d'utilisateur | Rôle |
| --- | --- |
| `Farid` | Enseignant |
| `PAUL` | Étudiant |
| `SAMIA` | Étudiant |
| `ILIANE` | Étudiant |
| `ILIAS` | Étudiant |

Les identifiants de connexion des comptes de démonstration sont définis dans les scripts d'initialisation et de démonstration.

---

## Organisation du projet

Le développement est organisé en quatre sprints selon la méthodologie Scrum.

### Sprint 01 – Authentification

- Création de la base de données.
- Développement de la page de connexion.
- Authentification des utilisateurs.
- Gestion des sessions.
- Création du tableau de bord enseignant.

### Sprint 02 – Création des quiz

- Création des tables quiz, questions et réponses.
- Développement de l'interface de création des quiz.
- Ajout et gestion des questions.
- Validation des formulaires.
- Enregistrement des quiz dans la base de données.
- Création de la page d'aperçu.

### Sprint 03 – Publication et participation

- Gestion des statuts des quiz.
- Publication des quiz.
- Développement de l'espace étudiant.
- Consultation des quiz disponibles.
- Participation aux quiz.
- Soumission des réponses.

### Sprint 04 – Résultats et finalisation

- Calcul du score et du pourcentage.
- Enregistrement des tentatives.
- Affichage des résultats des étudiants.
- Création de la page de résultats enseignant.
- Consultation des statistiques et de la moyenne de classe.
- Modification des quiz publiés.
- Réorganisation des fichiers et des dossiers.
- Refactorisation du code.
- Tests fonctionnels et correction des bugs.
- Mise à jour de la documentation.

---

## Équipe

- Maliha Mamun
- Sara Belhadj
- Talyssa Lacombe
- Yasmina Cabrera
- Jaynelle Latortue

---

## État du projet

Le projet est actuellement en phase de finalisation du Sprint 04.

Les principales fonctionnalités ont été développées, notamment l'authentification, la gestion des quiz, la participation des étudiants et la consultation des résultats.
