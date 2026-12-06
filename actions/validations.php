<?php

// Traitement du formulaire de connexion
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/auth.php';

// Accès direct à ce fichier, sans envoyer le formulaire : retour à la connexion
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit;
}

// Lire les champs du formulaire
$username = trim($_POST['nom'] ?? '');
$password = $_POST['mdp'] ?? '';
$role      = $_POST['role'] ?? 'etudiant';

// Refuser un rôle inconnu ou un champ vide
if ($role !== 'etudiant' && $role !== 'enseignant') {
    header('Location: ../login.php?error=invalid_credentials');
    exit;
}

if ($username === '' || $password === '') {
    header('Location: ../login.php?error=invalid_credentials');
    exit;
}

// Connexion réussie : tableau de bord. Sinon : message d'erreur.
if (attempt_login($pdo, $username, $password, $role)) {
    header('Location: ../index.php');
    exit;
}

header('Location: ../login.php?error=invalid_credentials&role=' . $role);
exit;
