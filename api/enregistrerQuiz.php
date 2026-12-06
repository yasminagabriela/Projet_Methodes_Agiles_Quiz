<?php
// API : enregistre un nouveau quiz avec ses questions et ses réponses (JSON)
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/reponseJson.php';

header('Content-Type: application/json; charset=utf-8');

// 1. Accepter seulement les requêtes POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    repondre(405, ['erreur' => 'Méthode non autorisée']);
}

// 2. Il faut être connecté et enseignant
if (!is_logged_in()) {
    repondre(401, ['erreur' => 'Non connecté']);
}
if (($_SESSION['role'] ?? '') !== 'enseignant') {
    repondre(403, ['erreur' => 'Réservé aux enseignants']);
}

// 3. Lire le corps JSON de la requête
$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    repondre(400, ['erreur' => 'JSON invalide']);
}

// 4. Valider les données (ne jamais faire confiance au navigateur)

// titre
$titre = trim($data['titre'] ?? '');
if ($titre === '' || mb_strlen($titre) > 100) {
    repondre(400, ['erreur' => 'Le titre est obligatoire (100 caractères max)']);
}

// description
$description = trim($data['description'] ?? '');
$description = $description === '' ? null : $description;


// questions 
$questions = $data['questions'] ?? null;
if (!is_array($questions) || count($questions) === 0) {
    repondre(400, ['erreur' => 'Le quiz doit contenir au moins une question']);
}

$typesValides = ['choix_multiple', 'vrai_faux'];

foreach ($questions as $i => $q) {
    $num = $i + 1;
    if (!is_array($q) || trim($q['enonce'] ?? '') === '') {
        repondre(400, ['erreur' => "Question $num : l'énoncé est obligatoire"]);
    }
    if (!in_array($q['type'] ?? '', $typesValides, true)) {
        repondre(400, ['erreur' => "Question $num : type invalide"]);
    }

    // entre 2 et 5 réponses
    $reponses = $q['reponses'] ?? null;
    if (!is_array($reponses) || count($reponses) < 2 || count($reponses) > 5) {
        repondre(400, ['erreur' => "Question $num : il faut entre 2 et 5 réponses"]);
    }

    // au moins une réponse doit être correcte
    $nbCorrectes = 0;
    foreach ($reponses as $r) {
        $texte = trim($r['texte'] ?? '');
        if ($texte === '' || mb_strlen($texte) > 255) {
            repondre(400, ['erreur' => "Question $num : chaque réponse doit avoir un texte (255 caractères max)"]);
        }
        if (($r['est_correcte'] ?? false) === true) {
            $nbCorrectes++;
        }
    }
    if ($nbCorrectes === 0) {
        repondre(400, ['erreur' => "Question $num : au moins une réponse doit être correcte"]);
    }
    if ($q['type'] === 'vrai_faux' && (count($reponses) !== 2 || $nbCorrectes !== 1)) {
        repondre(400, ['erreur' => "Question $num : un vrai/faux a 2 réponses avec seulement une correcte"]);
    }
}

// 5. Tout insérer dans une transaction : tout réussit, ou rien n'est enregistré
try {
    $pdo->beginTransaction();

    // Les requêtes préparées (avec ?) protègent contre les injections SQL
    $stmt = $pdo->prepare('INSERT INTO quiz (titre, description, user_id, statut) VALUES (?, ?, ?, ?)');
    $stmt->execute([$titre, $description, $_SESSION['user_id'], 'brouillon']);
    $quizId = $pdo->lastInsertId();

    // Préparées une seule fois, exécutées dans les boucles
    $stmtQuestion = $pdo->prepare('INSERT INTO questions (enonce, type, quiz_id) VALUES (?, ?, ?)');
    $stmtReponse  = $pdo->prepare('INSERT INTO reponses (texte, est_correcte, question_id) VALUES (?, ?, ?)');

    foreach ($questions as $q) {
        $stmtQuestion->execute([trim($q['enonce']), $q['type'], $quizId]);
        $questionId = $pdo->lastInsertId();

        foreach ($q['reponses'] as $r) {
            $estCorrect = ($r['est_correcte'] ?? false) === true ? 1 : 0;
            $stmtReponse->execute([trim($r['texte']), $estCorrect, $questionId]);
        }
    }

    // Valider la transaction
    $pdo->commit();
    repondre(201, ['id' => (int)$quizId]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    repondre(500, ['erreur' => 'Erreur lors de la création du quiz']);
}
