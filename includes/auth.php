<?php
// Gestion de l'authentification et de la session

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,               // le cookie disparaît à la fermeture du navigateur
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

// Vérifie les identifiants ; ouvre la session et retourne true s'ils sont bons
function attempt_login(PDO $pdo, string $username, string $password, string $role): bool
{
    $stmt = $pdo->prepare('SELECT id, username, password, role FROM users WHERE username = ? AND role = ?');
    $stmt->execute([$username, $role]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        return false;
    }

    // Compare le mot de passe saisi au hachage enregistré
    $ok = password_verify($password, $user['password']);

    if ($ok) {
        session_regenerate_id(true);   // évite la fixation de session
        $_SESSION['user_id']  = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role']      = $user['role'];
    }
    return $ok;
}

// Indique si un utilisateur est connecté
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

// À appeler en haut des pages protégées : sinon, retour à la connexion
function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: ' . (defined('RACINE') ? RACINE : '') . 'login.php');
        exit;
    }
}

// Vide la session et supprime son cookie
function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
