
# Qivvi – Quiz App

Qivvi est une application web interactive permettant aux enseignants de créer, modifier, publier et gérer des quiz, et aux étudiants d'y répondre et de consulter leurs résultats.

Ce projet est réalisé en équipe dans le cadre du cours **Méthodes Agiles** au Collège Ahuntsic, selon la méthodologie Scrum.

**Application en ligne :** [Accéder à Qivvi](https://qivvi.freehosting.dev)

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

<img src="images/login-page.png" alt="Page de connexion Qivvi" width="700">

### Tableau de bord enseignant

<img src="images/dashboard-page.png" alt="Tableau de bord enseignant Qivvi" width="700">

---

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
- Ajout de questions à choix multiple ou vrai/faux.
- Ajout de deux à cinq réponses par question.
- Sélection d'une ou plusieurs bonnes réponses.
- Enregistrement des quiz, des questions et des réponses dans la base de données.
- Aperçu des quiz avant leur publication.
- Gestion des statuts : brouillon et publié.
- Passage automatique d'un quiz publié en brouillon lors de sa modification.
- Publication et republication des quiz.
- Consultation des résultats des étudiants.
- Affichage des statistiques et de la moyenne de classe.
- Filtrage des étudiants ayant obtenu une note supérieure ou égale à 60 %.

### Espace étudiant

- Consultation des quiz publiés.
- Participation aux quiz disponibles.
- Sélection et soumission des réponses.
- Calcul automatique du score et du pourcentage.
- Consultation des résultats après la soumission.
- Affichage des bonnes et des mauvaises réponses.
- Enregistrement des tentatives dans la base de données.
- Restriction à une tentative par étudiant et par quiz.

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

Le projet est organisé en plusieurs dossiers afin de séparer les responsabilités et de faciliter la maintenance du code.

- `assets/` : ressources et fichiers JavaScript de l'application.
- `database/` : initialisation de la base de données et données de démonstration.
- `includes/` : composants réutilisables, authentification et connexion à la base de données.

### Scripts JavaScript

Les scripts JavaScript sont séparés selon leurs responsabilités afin d'améliorer la lisibilité et la maintenance du code.

- `formulaire.js` : gestion des formulaires de quiz.
- `liste.js` : gestion des interactions liées aux listes de quiz.

### Scripts de base de données

- `init.php` : initialisation des tables de la base de données.
- `donneesDemo.php` : insertion des données de démonstration.

---

## Base de données

L'application utilise une base de données relationnelle MySQL/MariaDB nommée `quizbd`.

### Tables

| Table | Colonnes principales | Description |
| --- | --- | --- |
| `users` | `id`, `username`, `password`, `role` | Comptes des enseignants et des étudiants |
| `quiz` | `id`, `titre`, `description`, `user_id`, `statut` | Informations et statuts des quiz |
| `questions` | `id`, `enonce`, `type`, `quiz_id` | Questions associées aux quiz |
| `reponses` | `id`, `texte`, `est_correcte`, `question_id` | Réponses possibles aux questions |
| `tentatives` | `id`, `user_id`, `quiz_id`, `score`, `total` | Tentatives et résultats des étudiants |

### Relations

- Un enseignant peut créer plusieurs quiz.
- Un quiz appartient à un enseignant.
- Un quiz peut contenir plusieurs questions.
- Une question peut contenir plusieurs réponses.
- Un étudiant peut participer à plusieurs quiz.
- Une tentative associe un étudiant à un quiz.

La suppression d'un quiz entraîne la suppression de ses questions, et la suppression d'une question entraîne la suppression de ses réponses grâce aux contraintes `ON DELETE CASCADE`.

### Sécurité et intégrité des données

- Les mots de passe sont stockés sous forme de hachages.
- Les requêtes préparées PDO permettent de limiter les risques d'injection SQL.
- Les clés étrangères assurent la cohérence des relations entre les tables.
- Une contrainte d'unicité empêche l'enregistrement de plusieurs tentatives pour un même étudiant et un même quiz.
- Les transactions permettent de garantir la cohérence lors de l'enregistrement des quiz.

---

## Installation

### Prérequis

- XAMPP
- PHP
- MySQL ou MariaDB
- Git
- Un navigateur web

### 1. Cloner le dépôt

Ouvrir un terminal dans le dossier `htdocs` de XAMPP :

```bash
cd C:\xampp\htdocs
```

Cloner le dépôt GitHub :

```bash
git clone https://github.com/yasminagabriela/Projet_Methodes_Agiles_Quiz.git
```

### 2. Démarrer les services

Dans le panneau de contrôle XAMPP, démarrer :

- Apache
- MySQL

### 3. Configurer la base de données

Accéder à phpMyAdmin :

```text
http://localhost/phpmyadmin/
```

Créer une base de données nommée `quizbd` si elle n'existe pas.

La configuration locale utilise par défaut les paramètres suivants :

| Paramètre | Valeur |
| --- | --- |
| Serveur | `localhost` |
| Base de données | `quizbd` |
| Utilisateur | `root` |
| Mot de passe | Vide |

### 4. Initialiser la base de données

Exécuter le fichier `init.php` dans le navigateur :

```text
http://localhost/Projet_Methodes_Agiles_Quiz/database/init.php
```

### 5. Insérer les données de démonstration

Exécuter le fichier `donneesDemo.php` :

```text
http://localhost/Projet_Methodes_Agiles_Quiz/database/donneesDemo.php
```

Ce script permet notamment de créer deux quiz publiés et quatre comptes étudiants afin de faciliter les tests de l'application.

### 6. Accéder à l'application

Ouvrir l'adresse suivante dans le navigateur :

```text
http://localhost/Projet_Methodes_Agiles_Quiz/
```

### Réinitialisation de la base de données

En cas de modification de la structure de la base de données :

1. Exporter une sauvegarde de la base `quizbd` depuis phpMyAdmin.
2. Supprimer la base de données locale.
3. Recréer la base de données si nécessaire.
4. Exécuter `init.php`.
5. Exécuter `donneesDemo.php`.

**Attention :** la suppression de la base de données entraîne la perte des données existantes. Il est recommandé d'effectuer une sauvegarde avant toute réinitialisation.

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

### Gestion des tâches et collaboration

La collaboration entre les membres de l'équipe repose sur les outils et pratiques suivants :

- **GitHub Issues** : création et répartition des tâches.
- **Milestones** : organisation des tâches par sprint.
- **GitHub Projects** : suivi de l'avancement du projet.
- **Branches Git** : développement indépendant des fonctionnalités.
- **Pull Requests** : intégration des modifications.
- **Code Reviews** : vérification du code avant son intégration.
- **Scrum** : planification, suivi et amélioration continue du projet.

---

## Tests et assurance qualité

Des tests fonctionnels sont réalisés afin de vérifier le comportement de l'application et de détecter les erreurs avant l'intégration des modifications.

### Scénarios de test

| Fonctionnalité | Résultat attendu |
| --- | --- |
| Connexion valide | Accès au tableau de bord correspondant au rôle |
| Connexion invalide | Affichage d'un message d'erreur |
| Déconnexion | Redirection vers la page de connexion |
| Création d'un quiz | Enregistrement dans la base de données |
| Modification d'un quiz publié | Passage automatique en brouillon |
| Publication d'un quiz | Quiz accessible aux étudiants |
| Quiz en brouillon | Quiz inaccessible aux étudiants |
| Soumission des réponses | Calcul du score et enregistrement de la tentative |
| Consultation des résultats | Affichage des résultats de l'étudiant |
| Résultats enseignant | Affichage des résultats et des statistiques |
| Filtrage des résultats | Affichage des étudiants ayant obtenu au moins 60 % |
| Réponses longues | Aucun chevauchement avec les indicateurs |
| Mode clair et sombre | Affichage correct dans les deux modes |
| Accès non autorisé | Redirection vers une page autorisée |

### Révision du code

Avant leur intégration à la branche principale, les modifications sont examinées par les membres de l'équipe.

La révision du code permet notamment de vérifier :

- Le respect des exigences fonctionnelles.
- La lisibilité et l'organisation du code.
- Le fonctionnement des nouvelles fonctionnalités.
- L'absence de régressions.
- La cohérence des données.
- La sécurité des accès.
- La correction des erreurs détectées pendant les tests.

---

## Équipe

Projet développé par :

- Maliha Mamun
- Sara Belhadj
- Talyssa Lydie Lacombe
- Yasmina Cabrera
- Jaynelle Latortue-Raymond

**Établissement :** Collège Ahuntsic

**Cours :** Méthodes Agiles

---

## État du projet

Le projet est actuellement en phase de finalisation du Sprint 04.

Les principales fonctionnalités ont été développées, notamment l'authentification, la gestion des quiz, la participation des étudiants et la consultation des résultats.

Les derniers tests fonctionnels, corrections de bugs et améliorations de la documentation sont en cours.

---

Développé dans le cadre du cours Méthodes Agiles au Collège Ahuntsic.
