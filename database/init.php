<?php
// Sécurité : ce script s'exécute seulement depuis l'ordinateur qui héberge le projet
if (PHP_SAPI !== 'cli' && !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Accès refusé');
}

// Créer la base de données
$pdo = new PDO('mysql:host=localhost', 'root', '');
$pdo->exec("CREATE DATABASE IF NOT EXISTS quizbd");


// Se connecter à la base de données
require __DIR__ . '/../config/db.php';


// Créer la table 'users'
$pdo->exec("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(20) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('etudiant', 'enseignant') NOT NULL DEFAULT 'etudiant'
)");

// Créer le compte enseignant Farid
if (!$pdo->query("SELECT id FROM users WHERE username = 'Farid'")->fetch()) {
    $motDePasse = password_hash('Farid', PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("
        INSERT INTO users (username, password, role)
        VALUES (?, ?, 'enseignant')
    ");

    $stmt->execute(['Farid', $motDePasse]);
}

// Créer le compte étudiant Test
if (!$pdo->query("SELECT id FROM users WHERE username = 'Test'")->fetch()) {
    $motDePasse = password_hash('Test', PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("
        INSERT INTO users (username, password, role)
        VALUES (?, ?, 'etudiant')
    ");

    $stmt->execute(['Test', $motDePasse]);
}

// Créer la table 'quiz'
$pdo->exec("CREATE TABLE IF NOT EXISTS quiz (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(100) NOT NULL,
    description TEXT,
    user_id INT NOT NULL,
    statut VARCHAR(20) NOT NULL DEFAULT 'brouillon',
    FOREIGN KEY (user_id) REFERENCES users(id)
)");

// Créer la table 'questions'
$pdo->exec("CREATE TABLE IF NOT EXISTS questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    enonce TEXT NOT NULL,
    type ENUM('choix_multiple', 'vrai_faux') NOT NULL,
    quiz_id INT NOT NULL,
    FOREIGN KEY (quiz_id) REFERENCES quiz(id)
    ON DELETE CASCADE
)");

// Créer la table 'reponses'
$pdo->exec("CREATE TABLE IF NOT EXISTS reponses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    texte VARCHAR(255) NOT NULL,
    est_correcte BOOL NOT NULL DEFAULT FALSE,
    question_id INT NOT NULL,
    FOREIGN KEY (question_id) REFERENCES questions(id)
    ON DELETE CASCADE
)");

// Créer la table 'tentatives' (une ligne chaque fois qu'un étudiant remet un quiz)
$pdo->exec("CREATE TABLE IF NOT EXISTS tentatives (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    quiz_id INT NOT NULL,
    score INT NOT NULL,
    total INT NOT NULL,
    pourcentage INT NOT NULL,
    date_remise DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY une_tentative (user_id, quiz_id),
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE,
    FOREIGN KEY (quiz_id) REFERENCES quiz(id)
    ON DELETE CASCADE
)");

// Une seule tentative par étudiant et par quiz : ajouter la contrainte
// si la table existait déjà sans elle
$indexExiste = $pdo->query("SHOW INDEX FROM tentatives WHERE Key_name = 'une_tentative'")->fetch();

if (!$indexExiste) {
    // Garder seulement la première tentative de chaque étudiant pour chaque quiz
    $pdo->exec("
        DELETE t1 FROM tentatives t1
        JOIN tentatives t2
            ON t1.user_id = t2.user_id
            AND t1.quiz_id = t2.quiz_id
            AND t1.id > t2.id
    ");

    $pdo->exec("ALTER TABLE tentatives ADD UNIQUE KEY une_tentative (user_id, quiz_id)");
}