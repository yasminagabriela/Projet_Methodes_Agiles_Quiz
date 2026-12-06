<?php
// Résultat d'un quiz remis.
// La correction détaillée est gardée dans la session et ne s'affiche qu'une fois.
define('RACINE', '../../'); // chemin vers la racine du projet
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';

require_login();

$quizId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$resultats = $_SESSION['quiz_resultats'] ?? null;

if ($resultats !== null && ($quizId === 0 || $resultats['quizId'] === $quizId)) {
    // Juste après la remise : résultats complets avec la correction
    unset($_SESSION['quiz_resultats']);

    $quizTitre = $resultats['quizTitre'];
    $score = $resultats['score'];
    $total = $resultats['total'];
    $pourcentage = $resultats['pourcentage'];
    $correction = $resultats['correction'];
    $dejaRemis = false;
} else {
    // Visite plus tard : récupérer la tentative enregistrée
    $stmt = $pdo->prepare("
        SELECT q.titre, t.score, t.total, t.pourcentage
        FROM tentatives t
        JOIN quiz q ON q.id = t.quiz_id
        WHERE t.user_id = ? AND t.quiz_id = ?
    ");
    $stmt->execute([$_SESSION['user_id'], $quizId]);
    $tentative = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$tentative) {
        header('Location: ' . RACINE . 'index.php');
        exit;
    }

    $quizTitre = $tentative['titre'];
    $score = (int) $tentative['score'];
    $total = (int) $tentative['total'];
    $pourcentage = (int) $tentative['pourcentage'];
    $correction = [];
    $dejaRemis = true;
}

// Message selon le résultat
$message = $pourcentage >= 80
    ? "Excellent travail !"
    : ($pourcentage >= 50
        ? "Bien joué !"
        : "Continuez à vous entraîner !");

// Calcul du cercle de progression
$circonference = 2 * pi() * 54;
$progression = $circonference * $pourcentage / 100;
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation du quiz - Qivvi</title>
    <link rel="stylesheet" href="<?= RACINE ?>assets/css/styles.css?v=13">
</head>

<body>

    <?php include __DIR__ . '/../../includes/header.php'; ?>

    <main class="quiz-confirmation-page">
        <section class="quiz-result-banner">

            <div class="quiz-score-ring"
                role="img"
                aria-label="Score : <?= $score ?> sur <?= $total ?>">

                <svg viewBox="0 0 140 140" aria-hidden="true">
                    <circle
                        cx="70" cy="70" r="54"
                        fill="none"
                        stroke="currentColor"
                        stroke-opacity="0.18"
                        stroke-width="12" />

                    <circle
                        cx="70" cy="70" r="54"
                        fill="none"
                        stroke="var(--accent)"
                        stroke-width="12"
                        stroke-linecap="round"
                        stroke-dasharray="<?= $progression ?> <?= $circonference ?>"
                        transform="rotate(-90 70 70)" />
                </svg>
                <span class="quiz-score-number"><?= $score ?> / <?= $total ?></span>
            </div>
            <h1><?= $dejaRemis ? 'Vous avez déjà remis ce quiz' : 'Merci ! Vos réponses sont enregistrées' ?></h1>

            <p>
                <?= htmlspecialchars($message) ?>
                <?= $pourcentage ?> % de bonnes réponses au quiz
                « <?= htmlspecialchars($quizTitre) ?> ».
            </p>

            <?php if ($dejaRemis): ?>
                <p>Une seule tentative est permise par quiz.</p>
            <?php endif; ?>
        </section>

        <?php if (!empty($correction)): ?>
            <section class="quiz-correction">
                <h2>Correction</h2>

                <?php foreach ($correction as $index => $question): ?>

                    <?php $estCorrecte = $question['est_correcte']; ?>

                    <article class="quiz-correction-card <?= $estCorrecte ? 'is-correct' : 'is-incorrect' ?>">
                        <div class="quiz-correction-header">
                            <span class="quiz-correction-number"><?= $index + 1 ?></span>
                            <h3><?= htmlspecialchars($question['question']) ?></h3>
                            <span class="quiz-verdict"><?= $estCorrecte ? 'Correct · 1 / 1' : 'Incorrect · 0 / 1' ?></span>
                        </div>
                        <div class="quiz-correction-choices">

                            <?php foreach ($question['reponses'] as $choixIndex => $reponse): ?>

                                <?php
                                $bonneReponse = in_array(
                                    (int) $reponse['id'],
                                    $question['correcte'],
                                    true
                                );

                                $maReponse = in_array(
                                    (int) $reponse['id'],
                                    $question['choisie'],
                                    true
                                );

                                $classe = $bonneReponse
                                    ? 'correct-answer'
                                    : ($maReponse ? 'wrong-answer' : '');
                                ?>

                                <div class="quiz-correction-choice <?= $classe ?>">
                                    <span class="quiz-correction-letter"><?= chr(65 + $choixIndex) ?></span>
                                    <span class="quiz-correction-text"><?= htmlspecialchars($reponse['texte']) ?></span>

                                    <?php if ($bonneReponse): ?>
                                        <span class="quiz-answer-status">✓ <?= $maReponse ? 'Votre réponse' : 'Bonne réponse' ?></span>
                                    <?php elseif ($maReponse): ?>
                                        <span class="quiz-answer-status">✕ Votre réponse</span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </article>

                <?php endforeach; ?>

            </section>
        <?php endif; ?>

        <div class="quiz-confirmation-actions">
            <a href="<?= RACINE ?>index.php" class="quiz-back-button">Retour à l'accueil</a>
        </div>

    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

    <script type="module" src="<?= RACINE ?>assets/js/main.js"></script>
</body>

</html>