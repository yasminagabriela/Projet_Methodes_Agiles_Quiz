<?php
// Déconnexion : on détruit la session puis on retourne à la page de connexion
require_once __DIR__ . '/includes/auth.php';
logout();
header('Location: login.php');
exit;
