<?php
// Tableau de bord : le contenu change selon le rôle (enseignant ou étudiant)
define('RACINE', ''); // chemin vers la racine du projet
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db.php';
require_login();

$estEnseignant = ($_SESSION['role'] ?? '') === 'enseignant';
$titreRole = $estEnseignant ? 'Professeur' : 'Étudiant(e)';

// L'enseignant voit tous ses quiz, du plus récent au plus ancien
if ($estEnseignant) {
    $stmt = $pdo->prepare("SELECT id, titre, description, statut FROM quiz WHERE user_id = ? ORDER BY id DESC");
    $stmt->execute([$_SESSION['user_id']]);
} else {
    // Les étudiants ne voient que les quiz publiés (avec leur tentative s'il y en a une)
    $stmt = $pdo->prepare("
    SELECT q.id, q.titre, q.description, t.pourcentage
    FROM quiz q
    LEFT JOIN tentatives t ON t.quiz_id = q.id AND t.user_id = ?
    WHERE q.statut = 'publie'
    ORDER BY q.id DESC
");
    $stmt->execute([$_SESSION['user_id']]);
}
$quizList = $stmt->fetchAll(PDO::FETCH_ASSOC);
// Compteurs affichés dans les cartes de statistiques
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
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Qivvi</title>
    <link rel="stylesheet" href="<?= RACINE ?>assets/css/styles.css?v=13">
    <link rel="icon" type="image/png" href="<?= RACINE ?>assets/images/icon.png">
</head>

<body>
    <?php include __DIR__ . '/includes/header.php'; ?>

    <div class="dashboard-user">
        <span class="current-user"><?= $titreRole; ?></span>
        <button type="button" class="deconnecter" onclick="window.location.href='logout.php'">Se déconnecter</button>
    </div>

    <main class="dashboard-content">

        <?php if ($estEnseignant): ?>

            <section class="dashboard-banner">
                <h1>Bonjour, <?= htmlspecialchars($_SESSION['username']); ?></h1>
                <p>Créez vos quiz, publiez-les et suivez les résultats de vos étudiants.</p>

                <form class="quiz-form" action="pages/enseignant/quiz.php" method="post">
                    <input type="text" name="title" placeholder="Titre du nouveau quiz" maxlength="100" required>
                    <button type="submit">Créer un quiz</button>
                </form>
            </section>

            <div class="stats">
                <div class="stat-card created">
                    <h2><?= count($quizList) ?></h2>
                    <p>Quiz créés</p>
                </div>
                <div class="stat-card published">
                    <h2><?= $nbPublies ?></h2>
                    <p>Quiz publiés</p>
                </div>
                <div class="stat-card drafts">
                    <h2><?= $nbBrouillons ?></h2>
                    <p>Brouillons</p>
                </div>
                <div class="stat-card submitted">
                    <h2>0</h2>
                    <p>Quiz remis</p>
                </div>
            </div>

            <h2>Mes quiz</h2>
            <!-- Liste des quiz -->
            <?php if (empty($quizList)): ?>
                <p>Vous n'avez pas encore créé de quiz.</p>
            <?php else: ?>
                <div class="quiz-list">
                    <?php foreach ($quizList as $q): ?>
                        <a class="quiz-card" href="pages/enseignant/quiz.php?id=<?= (int) $q['id'] ?>">
                            <?php $estBrouillon = $q['statut'] === 'brouillon'; ?>
                            <span class="quiz-statut <?= $estBrouillon ? 'brouillon' : 'publie' ?>">
                                <?= $estBrouillon ? 'Brouillon' : 'Publié' ?>
                            </span>
                            <h3><?= htmlspecialchars($q['titre']) ?></h3>
                            <p><?= htmlspecialchars($q['description'] ?? '') ?></p>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>

            <section class="dashboard-banner">
                <h1>Bonjour, <?= htmlspecialchars($_SESSION['username']); ?></h1>
                <p>Choisissez un quiz pour commencer.</p>
            </section>

            <?php if (isset($_GET['soumis'])): ?>
                <p class="message-succes">Vos réponses ont bien été envoyées. Merci !</p>
            <?php endif; ?>

            <h2>Quiz disponibles</h2>
            <!-- Liste des quiz -->
            <?php if (empty($quizList)): ?>
                <p>Aucun quiz n'est disponible pour le moment.</p>
            <?php else: ?>
                <div class="quiz-list">
                    <?php foreach ($quizList as $q): ?>
                        <?php $dejaRemis = $q['pourcentage'] !== null; ?>
                        <a class="quiz-card" href="<?= $dejaRemis ? 'pages/etudiant/confirmationQuiz.php' : 'pages/etudiant/passerQuiz.php' ?>?id=<?= (int) $q['id'] ?>">
                            <?php if ($dejaRemis): ?>
                                <span class="quiz-statut publie">Remis · <?= (int) $q['pourcentage'] ?> %</span>
                            <?php endif; ?>
                            <h3><?= htmlspecialchars($q['titre']) ?></h3>
                            <p><?= htmlspecialchars($q['description'] ?? '') ?></p>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php endif; ?>
    </main>

    <!-- Footer -->
    <?php include __DIR__ . '/includes/footer.php'; ?>
    <script type="module" src="<?= RACINE ?>assets/js/main.js"></script>
</body>

</html>