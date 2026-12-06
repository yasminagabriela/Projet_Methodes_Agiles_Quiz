<?php
// API : ajoute une question à un quiz existant, ou modifie une question (JSON)
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/reponseJson.php';

header('Content-Type: application/json; charset=utf-8');

// POST seulement
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    repondre(405, ['erreur' => 'Méthode non autorisée']);
}

// Il faut être connecté & enseignant
if (!is_logged_in()) {
    repondre(401, ['erreur' => 'Non connecté']);
}
if (($_SESSION['role'] ?? '') !== 'enseignant') {
    repondre(403, ['erreur' => 'Réservé aux enseignants']);
}

// Lire le JSON : { id ou quiz_id, enonce, type, reponses: [{ texte, est_correcte }] }
// Avec id : modification. Avec quiz_id seulement : ajout.
$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    repondre(400, ['erreur' => 'JSON invalide']);
}

$questionId = (int) ($data['id'] ?? 0);
$quizId = (int) ($data['quiz_id'] ?? 0);
if ($questionId <= 0 && $quizId <= 0) {
    repondre(400, ['erreur' => 'Question invalide']);
}

// Validation (mêmes règles que enregistrerQuiz.php)

$enonce = trim($data['enonce'] ?? '');
if ($enonce === '') {
    repondre(400, ['erreur' => "L'énoncé est obligatoire"]);
}

$type = $data['type'] ?? '';
if (!in_array($type, ['choix_multiple', 'vrai_faux'], true)) {
    repondre(400, ['erreur' => 'Type de question invalide']);
}

// entre 2 et 5 réponses
$reponses = $data['reponses'] ?? null;
if (!is_array($reponses) || count($reponses) < 2 || count($reponses) > 5) {
    repondre(400, ['erreur' => 'Il faut entre 2 et 5 réponses']);
}

$nbCorrectes = 0;
foreach ($reponses as $r) {
    $texte = is_array($r) ? trim($r['texte'] ?? '') : '';
    if ($texte === '' || mb_strlen($texte) > 255) {
        repondre(400, ['erreur' => 'Chaque réponse doit avoir un texte (255 caractères max)']);
    }
    if (($r['est_correcte'] ?? false) === true) {
        $nbCorrectes++;
    }
}
if ($nbCorrectes === 0) {
    repondre(400, ['erreur' => 'Au moins une réponse doit être correcte']);
}
if ($type === 'vrai_faux' && (count($reponses) !== 2 || $nbCorrectes !== 1)) {
    repondre(400, ['erreur' => 'Un vrai/faux a 2 réponses avec seulement une correcte']);
}

try {
    if ($questionId > 0) {
        // La question doit exister ET appartenir à un quiz de l'utilisateur connecté
        $stmt = $pdo->prepare(
            'SELECT q.quiz_id
             FROM questions q
             JOIN quiz z ON z.id = q.quiz_id
             WHERE q.id = ? AND z.user_id = ?'
        );
        $stmt->execute([$questionId, $_SESSION['user_id']]);
        $quizId = (int) $stmt->fetchColumn();

        if ($quizId === 0) {
            repondre(404, ['erreur' => 'Question introuvable']);
        }
    } else {
        // Le quiz doit exister ET appartenir à l'utilisateur connecté
        $stmt = $pdo->prepare('SELECT id FROM quiz WHERE id = ? AND user_id = ?');
        $stmt->execute([$quizId, $_SESSION['user_id']]);

        if (!$stmt->fetch()) {
            repondre(404, ['erreur' => 'Quiz introuvable']);
        }
    }

    // Enregistrer la question puis ses réponses (transaction)
    $pdo->beginTransaction();

    if ($questionId > 0) {
        $pdo->prepare('UPDATE questions SET enonce = ?, type = ? WHERE id = ?')
            ->execute([$enonce, $type, $questionId]);
    } else {
        $pdo->prepare('INSERT INTO questions (enonce, type, quiz_id) VALUES (?, ?, ?)')
            ->execute([$enonce, $type, $quizId]);
        $questionId = (int) $pdo->lastInsertId();
    }

    // Les anciennes réponses sont remplacées par les nouvelles
    $pdo->prepare('DELETE FROM reponses WHERE question_id = ?')->execute([$questionId]);

    $stmtReponse = $pdo->prepare('INSERT INTO reponses (texte, est_correcte, question_id) VALUES (?, ?, ?)');
    foreach ($reponses as $r) {
        $estCorrect = ($r['est_correcte'] ?? false) === true ? 1 : 0;
        $stmtReponse->execute([trim($r['texte']), $estCorrect, $questionId]);
    }

    // Un quiz modifié redevient un brouillon : les étudiants n'y ont plus accès
    $pdo->prepare("UPDATE quiz SET statut = 'brouillon' WHERE id = ?")->execute([$quizId]);

    $pdo->commit();

    repondre(200, ['ok' => true, 'quiz_id' => $quizId]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    repondre(500, ['erreur' => 'Erreur lors de l\'enregistrement de la question']);
}