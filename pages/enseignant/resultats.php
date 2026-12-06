<?php
// Résultats d'un quiz : statistiques de la classe et liste des étudiants
define('RACINE', '../../'); // chemin vers la racine du projet
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
require_login();

// Seul un enseignant peut voir les résultats
if (($_SESSION['role'] ?? '') !== 'enseignant') {
    header('Location: ' . RACINE . 'index.php');
    exit;
}
$titreRole = 'Professeur';

$quizId = (int) ($_GET['id'] ?? 0);

// Le quiz doit exister ET appartenir à l'enseignant connecté
$stmt = $pdo->prepare('SELECT id, titre FROM quiz WHERE id = ? AND user_id = ?');
$stmt->execute([$quizId, $_SESSION['user_id']]);
$quiz = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$quiz) {
    header('Location: ' . RACINE . 'index.php');
    exit;
}

// Nombre de questions du quiz
$stmt = $pdo->prepare('SELECT COUNT(*) FROM questions WHERE quiz_id = ?');
$stmt->execute([$quizId]);
$nbQuestions = (int) $stmt->fetchColumn();

// Dernière tentative de chaque étudiant pour ce quiz
$stmt = $pdo->prepare("
    SELECT u.username, t.score, t.total, t.pourcentage, t.date_remise
    FROM tentatives t
    JOIN users u ON u.id = t.user_id
    WHERE t.id IN (
        SELECT MAX(id) FROM tentatives WHERE quiz_id = ? GROUP BY user_id
    )
    ORDER BY t.pourcentage DESC, u.username
");
$stmt->execute([$quizId]);
$tentatives = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques générales (sur tous les étudiants)
$nbRemis = count($tentatives);
$notes = array_map('intval', array_column($tentatives, 'pourcentage'));
$moyenne = $nbRemis > 0 ? round(array_sum($notes) / $nbRemis) . ' %' : '—';
$meilleure = $nbRemis > 0 ? max($notes) . ' %' : '—';
$plusFaible = $nbRemis > 0 ? min($notes) . ' %' : '—';

// Répartition des notes
$tranches = [
    '0 – 49 %'   => [0, 49],
    '50 – 69 %'  => [50, 69],
    '70 – 89 %'  => [70, 89],
    '90 – 100 %' => [90, 100],
];
$repartition = [];
foreach ($tranches as $label => [$min, $max]) {
    $nb = count(array_filter($notes, fn($n) => $n >= $min && $n <= $max));
    $repartition[] = [
        'label' => $label,
        'nb'    => $nb,
        'pct'   => $nbRemis > 0 ? round($nb / $nbRemis * 100) : 0,
    ];
}

// Étudiants ayant réussi le quiz (note >= 60 %)
$noteReussite = 60;
$reussis = array_filter($tentatives, fn($t) => (int) $t['pourcentage'] >= $noteReussite);

// Tous les étudiants, qu'ils aient remis le quiz ou non
// (LEFT JOIN : les colonnes de la tentative sont vides s'il n'y a pas de remise)
$stmt = $pdo->prepare("
    SELECT u.username, t.id AS tentative_id, t.score, t.total, t.pourcentage, t.date_remise
    FROM users u
    LEFT JOIN tentatives t ON t.user_id = u.id AND t.quiz_id = ?
    WHERE u.role = 'etudiant'
    ORDER BY u.username
");
$stmt->execute([$quizId]);
$listeEtudiants = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Détail des réponses de toutes les tentatives de ce quiz
$stmt = $pdo->prepare("
    SELECT d.tentative_id, d.numero, d.enonce, d.reponses_choisies, d.bonnes_reponses, d.est_correcte
    FROM details_tentatives d
    JOIN tentatives t ON t.id = d.tentative_id
    WHERE t.quiz_id = ?
    ORDER BY d.numero
");
$stmt->execute([$quizId]);

$details = [];       // détail de chaque tentative
$parQuestion = [];   // compteurs de chaque question
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $d) {
    $details[$d['tentative_id']][] = $d;

    $cle = $d['numero'] . '|' . $d['enonce'];
    $parQuestion[$cle] ??= ['numero' => $d['numero'], 'enonce' => $d['enonce'], 'reussies' => 0, 'total' => 0];
    $parQuestion[$cle]['total']++;
    $parQuestion[$cle]['reussies'] += (int) $d['est_correcte'];
}

// Statistiques par question : [énoncé, pourcentage, couleur, phrase]
$questions = [];
foreach ($parQuestion as $q) {
    $pct = (int) round($q['reussies'] / $q['total'] * 100);
    $questions[] = [
        htmlspecialchars($q['enonce']),
        $pct,
        $pct >= 80 ? 'bon' : ($pct >= 60 ? 'moyen' : 'faible'),
        $q['reussies'] . ' bonne(s) réponse(s) sur ' . $q['total'],
    ];
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Résultats - Qivvi</title>
    <link rel="stylesheet" href="<?= RACINE ?>assets/css/styles.css?v=13">
</head>

<body>

    <?php include __DIR__ . '/../../includes/header.php'; ?>

    <div class="dashboard-user">
        <span class="current-user"><?= $titreRole; ?></span>
        <button type="button" class="deconnecter" onclick="window.location.href='<?= RACINE ?>logout.php'">Se déconnecter</button>
    </div>

    <main class="dashboard-content">

        <!-- Retour au quiz -->
        <a class="resultats-retour"
            href="quiz.php?id=<?= $quizId ?>">
            ← Retour au quiz
        </a>

        <!-- Bannière -->
        <div class="dashboard-banner resultats-banner">
            <div>
                <h1>Résultats</h1>
                <p><?= htmlspecialchars($quiz['titre']) ?> · <?= $nbQuestions ?> question<?= $nbQuestions > 1 ? 's' : '' ?></p>
            </div>
        </div>

        <!-- Statistiques générales -->
        <div class="resultats-stats">
            <div class="resultats-stat">
                <h2><?= $nbRemis ?></h2>
                <p>Quiz remis</p>
            </div>
            <div class="resultats-stat">
                <h2><?= $moyenne ?></h2>
                <p>Moyenne de la classe</p>
            </div>
            <div class="resultats-stat">
                <h2><?= $meilleure ?></h2>
                <p>Meilleure note</p>
            </div>
            <div class="resultats-stat">
                <h2><?= $plusFaible ?></h2>
                <p>Note la plus faible</p>
            </div>
        </div>

        <!-- Répartition des notes -->
        <section class="resultats-section">

            <h2>Répartition des notes</h2>
            <div class="distribution">
                <?php foreach ($repartition as $tranche): ?>
                    <div class="distribution-row">
                        <span class="distribution-label"><?= $tranche['label'] ?></span>
                        <div class="distribution-track">
                            <div class="distribution-fill" style="width: <?= $tranche['pct'] ?>%"></div>
                        </div>
                        <span class="distribution-nb"><?= $tranche['nb'] ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Résultats par étudiant -->
        <section class="resultats-section">
            <h2>Remises : <?= $nbRemis ?> / <?= count($listeEtudiants) ?> étudiants</h2>
            <div class="resultats-table-wrap">
                <table class="resultats-table">
                    <thead>
                        <tr>
                            <th>Étudiant</th>
                            <th>Remise</th>
                            <th>Score</th>
                            <th>Note</th>
                            <th>Date de remise</th>
                            <th>Détail</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($listeEtudiants)): ?>
                            <tr>
                                <td colspan="6">Aucun compte étudiant.</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($listeEtudiants as $etudiant): ?>
                            <?php
                            $remis = $etudiant['date_remise'] !== null;
                            $note = (int) $etudiant['pourcentage'];
                            ?>
                            <tr>
                                <td>
                                    <div class="etudiant-cell">
                                        <span class="etudiant-avatar">
                                            <?= htmlspecialchars(mb_strtoupper(mb_substr($etudiant['username'], 0, 1))) ?>
                                        </span>
                                        <?= htmlspecialchars($etudiant['username']) ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="score-pill <?= $remis ? 'bon' : 'faible' ?>">
                                        <?= $remis ? '✓ Remis' : '✗ Non remis' ?>
                                    </span>
                                </td>
                                <td><?= $remis ? (int) $etudiant['score'] . ' / ' . (int) $etudiant['total'] : '—' ?></td>
                                <td><?= $remis ? $note . ' %' : '—' ?></td>
                                <td><?= $remis ? date('d/m/Y H:i', strtotime($etudiant['date_remise'])) : '—' ?></td>
                                <td>
                                    <?php if (empty($details[$etudiant['tentative_id'] ?? 0])): ?>
                                        —
                                    <?php else: ?>
                                        <details>
                                            <summary class="lien-detail">Voir le détail</summary>
                                            <?php foreach ($details[$etudiant['tentative_id']] as $d): ?>
                                                <p>
                                                    <strong>Q<?= (int) $d['numero'] ?> = <?= (int) $d['est_correcte'] ?></strong>
                                                    : <?= htmlspecialchars($d['enonce']) ?><br>
                                                    Réponse : <?= htmlspecialchars($d['reponses_choisies'] ?: 'aucune') ?><br>
                                                    Bonne réponse : <?= htmlspecialchars($d['bonnes_reponses']) ?>
                                                </p>
                                            <?php endforeach; ?>
                                        </details>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Étudiants ayant réussi -->
        <section class="resultats-section">
            <h2>Étudiants ayant réussi (note ≥ <?= $noteReussite ?> %) : <?= count($reussis) ?></h2>
            <div class="resultats-table-wrap">
                <table class="resultats-table">
                    <thead>
                        <tr>
                            <th>Étudiant</th>
                            <th>Score</th>
                            <th>Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reussis)): ?>
                            <tr>
                                <td colspan="3">Aucun étudiant n'a encore réussi ce quiz.</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($reussis as $etudiant): ?>
                            <?php $note = (int) $etudiant['pourcentage']; ?>
                            <tr>
                                <td><?= htmlspecialchars($etudiant['username']) ?></td>
                                <td><?= (int) $etudiant['score'] ?> / <?= (int) $etudiant['total'] ?></td>
                                <td><span class="score-pill <?= $note >= 80 ? 'bon' : 'moyen' ?>"><?= $note ?> %</span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Résultats par question -->
        <section class="resultats-section">
            <h2>Résultats par question</h2>
            <div class="question-stats">
                <?php if (empty($questions)): ?>
                    <p>Aucune statistique disponible pour le moment.</p>
                <?php endif; ?>
                <?php foreach ($questions as $index => $question): ?>
                    <div class="question-stat">
                        <div class="question-stat-top">
                            <h3>
                                Q<?= $index + 1 ?>.
                                <?= $question[0] ?>
                            </h3>
                            <span class="question-stat-pct">
                                <?= $question[1] ?> %
                            </span>
                        </div>

                        <div class="question-stat-track">
                            <div class="question-stat-fill <?= $question[2] ?>"
                                style="width: <?= $question[1] ?>%">
                            </div>
                        </div>
                        <p class="question-stat-note">
                            <?= $question[3] ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
    <?php include __DIR__ . '/../../includes/footer.php'; ?>
    <script type="module" src="<?= RACINE ?>assets/js/main.js"></script>

</body>

</html>