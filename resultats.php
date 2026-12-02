<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_login();

$estEnseignant = ($_SESSION['role'] ?? '') === 'enseignant';
$titreRole = $estEnseignant ? 'Professeur' : 'Étudiant(e)';

if ($estEnseignant) {
    $stmt = $pdo->prepare("SELECT id, titre, description, statut FROM quiz WHERE user_id = ? ORDER BY id DESC");
    $stmt->execute([$_SESSION['user_id']]);
} else {
    // Les étudiants ne voient que les quiz publiés
    $stmt = $pdo->query("
    SELECT id, titre, description
    FROM quiz
    WHERE statut = 'publie'
    ORDER BY id DESC
");
}
$quizList = $stmt->fetchAll(PDO::FETCH_ASSOC);
$nbBrouillons = 0;
$nbPublies = 0;

if ($estEnseignant) {
    foreach ($quizList as $quiz) {
        if ($quiz['statut'] === 'brouillon') {
            $nbBrouillons++;
        } elseif ($quiz['statut'] === 'publie') {
            $nbPublies++;
        }
    }
}

$quizId = (int) ($_GET['id'] ?? 0);

// Données à intégrer lors du développement des résultats
$etudiants = [];
$questions = [];
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Résultats - Qivvi</title>
    <link rel="stylesheet" href="css/styles.css">
</head>

<body>

    <?php include __DIR__ . '/includes/header.php'; ?>

    <div class="dashboard-user">
        <span class="current-user"><?= $titreRole; ?></span>
        <button type="button" class="deconnecter" onclick="window.location.href='logout.php'">Se déconnecter</button>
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
                <p>Introduction à Scrum · 10 questions</p>
            </div>
        </div>

        <!-- Statistiques générales -->
        <div class="resultats-stats">
            <div class="resultats-stat">
                <h2>—</h2>
                <p>Quiz remis</p>
            </div>
            <div class="resultats-stat">
                <h2>—</h2>
                <p>Moyenne de la classe</p>
            </div>
            <div class="resultats-stat">
                <h2>—</h2>
                <p>Meilleure note</p>
            </div>
            <div class="resultats-stat">
                <h2>—</h2>
                <p>Note la plus faible</p>
            </div>
        </div>

        <!-- Répartition des notes -->
        <section class="resultats-section">

            <h2>Répartition des notes</h2>
            <div class="distribution">
                <div class="distribution-row">
                    <span class="distribution-label">0 – 49 %</span>
                    <div class="distribution-track">
                        <div class="distribution-fill" style="width: 0%"></div>                        
                    </div>
                    <span class="distribution-nb">1</span>
                </div>
                <div class="distribution-row">
                    <span class="distribution-label">50 – 69 %</span>
                    <div class="distribution-track">
                        <div class="distribution-fill" style="width: 0%"></div>
                    </div>
                    <span class="distribution-nb">2</span>
                </div>
                <div class="distribution-row">
                    <span class="distribution-label">70 – 89 %</span>
                    <div class="distribution-track">
                        <div class="distribution-fill" style="width: 0%"></div>
                    </div>
                    <span class="distribution-nb">2</span>
                </div>
                <div class="distribution-row">
                    <span class="distribution-label">90 – 100 %</span>
                    <div class="distribution-track">
                        <div class="distribution-fill" style="width: 0%"></div>
                    </div>
                    <span class="distribution-nb">3</span>
                </div>
            </div>
        </section>

        <!-- Résultats par étudiant -->
        <section class="resultats-section">
            <h2>Résultats par étudiant</h2>
            <div class="resultats-outils">
                <input type="text" placeholder="Rechercher un étudiant…">
                <select>
                    <option>Trier par nom</option>
                    <option>Trier par note (haut → bas)</option>
                    <option>Trier par note (bas → haut)</option>
                    <option>Trier par date de remise</option>
                </select>
            </div>
            <div class="resultats-table-wrap">
                <table class="resultats-table">
                    <thead>
                        <tr>
                            <th>Étudiant</th>
                            <th>Score</th>
                            <th>Note</th>
                            <th>Date de remise</th>
                            <th>Durée</th>
                            <th>Détail</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($etudiants)): ?>
                            <tr>
                                <td colspan="6">Aucun résultat disponible pour le moment.</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($etudiants as $etudiant): ?>
                            <tr>
                                <td>
                                    <div class="etudiant-cell">
                                        <span class="etudiant-avatar">
                                            <?= $etudiant[1] ?>
                                        </span>
                                        <?= $etudiant[0] ?>
                                    </div>
                                </td>
                                <td><?= $etudiant[2] ?></td>
                                <td>
                                    <span class="score-pill <?= $etudiant[4] ?>">
                                        <?= $etudiant[3] ?>
                                    </span>
                                </td>
                                <td><?= $etudiant[5] ?></td>
                                <td><?= $etudiant[6] ?></td>
                                <td>
                                    <a href="#" class="lien-detail">Voir le détail</a>
                                </td>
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
    <?php include __DIR__ . '/includes/footer.php'; ?>
    <script src="js/script.js"></script>

</body>

</html>