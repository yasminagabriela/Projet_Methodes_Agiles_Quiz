# Qivvi – Quiz App

Qivvi est une application web de quiz qui permet aux enseignants de créer et de gérer des quiz, et aux étudiants d'y répondre.

Ce projet est réalisé en équipe dans le cadre du cours **Méthodes Agiles** au Collège Ahuntsic.

Pour y accéder, cliquer ici : https://qivvi.freehosting.dev

## Screenshots

### Login Page
<img src="assets/images/login-page.png" alt="Page de connexion Qivvi" width="700">

### Dashboard
<img src="assets/images/dashboard-page.png" alt="Page de dashboard Qivvi" width="700">


## Fonctionnalités

### Disponibles

- **Connexion** avec choix du rôle (étudiant ou enseignant), validation des champs et messages d'erreur
- **Session utilisateur** : les pages protégées redirigent vers la connexion, bouton « Se déconnecter »
- **Mots de passe hachés** dans la base de données (`password_hash` / `password_verify`)
- **Changement de mot de passe** :
  - depuis la page de connexion (`reinitialiser.php`), avec le nom d'utilisateur et l'ancien mot de passe
  - une fois connecté (`mdp.php`), avec l'ancien mot de passe
- **Tableau de bord enseignant** (`index.php`) : cartes de statistiques et liste des quiz de l'enseignant
- **Création d'un quiz** (`quiz.php`) : titre, description, puis ajout de questions
- **Questions** à choix multiple ou vrai/faux, avec 2 à 5 réponses et sélection de la ou des bonnes réponses
- **Enregistrement** du quiz, de ses questions et de ses réponses en une seule transaction (`api/enregistrerQuiz.php`)
- **Aperçu d'un quiz** (`appercuQuiz.php`) : affichage des questions et de leurs réponses
- **Mode clair / sombre**, conservé pendant toute la session

## Technologies utilisées

- **HTML** : structure des pages
- **CSS** : mise en page, design et mode sombre
- **JavaScript** : interactions, formulaire de questions, appels à l'API et mode sombre
- **PHP** : traitement côté serveur (PDO)
- **MariaDB / MySQL** : base de données
- **XAMPP** : environnement de développement local
- **Git et GitHub** : gestion des versions et collaboration

## Structure du projet

```text
Projet_Methodes_Agiles_Quiz/
├── index.php            Tableau de bord et liste des quiz
├── login.php            Page de connexion
├── logout.php           Déconnexion
├── pages/
│   ├── enseignant/      quiz, appercuQuiz, modifierQuestion, resultats
│   ├── etudiant/        passerQuiz, confirmationQuiz
│   ├── apropos.php      Page « À propos »
│   ├── compte/          mdp, reinitialiser (mot de passe)
│   └── error.php        Page d'erreur
├── actions/             Traitement du formulaire de connexion
├── api/                 Points d'entrée JSON (enregistrer, supprimer)
├── includes/            auth, header, footer
├── config/db.php        Connexion à la base de données
├── database/init.php    Création des tables et des données de test
└── assets/
    ├── css/             styles.css importe un fichier par section
    ├── images/
    └── js/
        ├── main.js      Point d'entrée (modules ES)
        ├── core/        Chemins et appels au serveur
        ├── composants/  Thème, boîte de confirmation, rôle, onglets
        ├── questions/   Formulaire et liste des questions
        └── pages/       Logique propre à chaque page
```

## Base de données

La base `quizbd` contient cinq tables, créées par `database/init.php` :

| Table | Colonnes principales | Relation |
| --- | --- | --- |
| `users` | `username`, `password` (haché), `role` (`etudiant` ou `enseignant`) | — |
| `quiz` | `titre`, `description`, `user_id`, `statut` (`brouillon` ou `publie`) | un enseignant a plusieurs quiz |
| `questions` | `enonce`, `type` (`choix_multiple` ou `vrai_faux`), `quiz_id` | un quiz a plusieurs questions |
| `reponses` | `texte`, `est_correcte`, `question_id` | une question a plusieurs réponses |
| `tentatives` | `user_id`, `quiz_id`, `score`, `total`, `pourcentage`, `date_remise` | un étudiant a au plus une tentative par quiz |

La suppression d'un quiz supprime ses questions et ses tentatives. La suppression d'une question supprime ses réponses (`ON DELETE CASCADE`).

## Installation

1. Cloner le dépôt GitHub :

   ```bash
   git clone https://github.com/yasminagabriela/Projet_Methodes_Agiles_Quiz.git
   ```

2. Placer le projet dans le dossier `htdocs` de XAMPP.

3. Démarrer **Apache** et **MySQL** dans XAMPP.

4. Créer une base de données vide nommée `quizbd` (par exemple dans phpMyAdmin).

   Par défaut, `config/db.php` se connecte à `localhost` avec l'utilisateur `root` sans mot de passe. Pour utiliser la base en ligne, créer le fichier `config/db_online.php` (ignoré par Git) qui redéfinit `$serveur`, `$baseDeDonnees`, `$utilisateur` et `$motDePasse`.

5. Initialiser les tables et les données de test en ouvrant :

   ```text
   http://localhost/Projet_Methodes_Agiles_Quiz/database/init.php
   ```

   Pour des raisons de sécurité, ce script fonctionne seulement en local.

6. Ouvrir l'application dans un navigateur :

   ```text
   http://localhost/Projet_Methodes_Agiles_Quiz/
   ```

### Compte de test

`database/init.php` crée les comptes de test :

| Nom d'utilisateur | Mot de passe | Rôle |
| --- | --- | --- |
| `Farid` | `Farid` | enseignant |
| `Test` | `Test` | étudiant |

## Organisation du projet

Le développement est organisé en sprints selon la méthode Scrum.

- **Sprint 01** : connexion de l'enseignant (base de données, page de connexion, authentification, session, tableau de bord)
- **Sprint 02** : création d'un quiz (tables quiz, questions et réponses, interface de création, API, aperçu)
- **Sprint 03** : TODO
- **Sprint 04** : calcul automatique et affichage des résultats des étudiants dans le tableau de bord de l’enseignant

Les tâches sont réparties entre les membres de l'équipe à l'aide des **Issues GitHub**, regroupées par sprint. Les modifications sont intégrées à la branche principale à l'aide de **Pull Requests** ou de fusions.

## Équipe

- Maliha Mamun
- Sara Belhadj
- Talyssa Lacombe
- Yasmina Cabrera
- Jaynelle Latortue

## État du projet

Projet en cours de développement. La connexion et la création de quiz par l'enseignant sont fonctionnelles ; l'espace étudiant et la consultation des résultats restent à faire.
