<?php
// Page d'un quiz (enseignant).
// Sans identifiant dans l'adresse : création. Avec ?id=… : quiz déjà enregistré.
define('RACINE', '../../'); // chemin vers la racine du projet
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
require_login();

if (($_SESSION['role'] ?? '') !== 'enseignant') {
    http_response_code(403);
    exit('Accès refusé');
}
$titreRole = (($_SESSION['role'] ?? '') === 'enseignant') ? 'Professeur' : 'Étudiant(e)';

// Valeurs par défaut (le titre peut venir du formulaire du tableau de bord)
$quizId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$title = trim($_POST['title'] ?? '');
$description = '';
$questions = [];

// Modifier un quiz publié : il redevient d'abord un brouillon
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'modifier'
    && $quizId > 0
) {
    $stmt = $pdo->prepare("UPDATE quiz SET statut = 'brouillon' WHERE id = ? AND user_id = ?");
    $stmt->execute([$quizId, $_SESSION['user_id']]);

    header('Location: quiz.php?id=' . $quizId . '&modifier=1');
    exit;
}

// Publier le quiz
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'publier'
    && $quizId > 0
) {
    // Un quiz sans question ne peut pas être publié
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM questions WHERE quiz_id = ?');
    $stmt->execute([$quizId]);

    if ((int) $stmt->fetchColumn() === 0) {
        header('Location: quiz.php?id=' . $quizId . '&erreur=vide');
        exit;
    }

    $pdo->beginTransaction();

    // Seulement un brouillon peut passer à « publié »
    $stmt = $pdo->prepare("
        UPDATE quiz
        SET statut = 'publie'
        WHERE id = ? AND user_id = ? AND statut = 'brouillon'
    ");
    $stmt->execute([$quizId, $_SESSION['user_id']]);

    // Republication après une modification : les anciennes tentatives sont
    // effacées pour que les étudiants puissent reprendre le quiz
    if ($stmt->rowCount() === 1) {
        $pdo->prepare('DELETE FROM tentatives WHERE quiz_id = ?')->execute([$quizId]);
    }

    $pdo->commit();

    header('Location: quiz.php?id=' . $quizId);
    exit;
}

// Enregistrer les paramètres du quiz
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && !isset($_POST['action'])
    && $quizId > 0
) {
    $newTitle = trim($_POST['title'] ?? '');
    $newDescr = trim($_POST['description'] ?? '');

    if ($newTitle !== '' && mb_strlen($newTitle) <= 100) {
        // Si le titre ou la description change, le quiz redevient un brouillon.
        // statut est calculé en premier, avec les anciennes valeurs.
        $stmt = $pdo->prepare("
            UPDATE quiz
            SET statut = IF(BINARY titre = ? AND BINARY COALESCE(description, '') = ?, statut, 'brouillon'),
                titre = ?,
                description = ?
            WHERE id = ? AND user_id = ?
        ");
        $stmt->execute([$newTitle, $newDescr, $newTitle, $newDescr, $quizId, $_SESSION['user_id']]);

        header('Location: quiz.php?id=' . $quizId);
        exit;
    }
}
if ($quizId > 0) {
    // Le quiz doit exister ET appartenir à l'utilisateur connecté
    $stmt = $pdo->prepare('SELECT id, titre, description, statut FROM quiz WHERE id = ? AND user_id = ?');
    $stmt->execute([$quizId, $_SESSION['user_id']]);
    $quiz = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$quiz) {
        header('Location: ' . RACINE . 'index.php');
        exit;
    }

    $title = $quiz['titre'];
    $description = $quiz['description'] ?? '';

    // Les questions du quiz
    $stmt = $pdo->prepare('SELECT id, enonce, type FROM questions WHERE quiz_id = ? ORDER BY id');
    $stmt->execute([$quizId]);
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Les réponses de chaque question
    $stmtReponses = $pdo->prepare('SELECT texte, est_correcte FROM reponses WHERE question_id = ? ORDER BY id');
    foreach ($questions as &$q) {
        $stmtReponses->execute([$q['id']]);
        $q['reponses'] = $stmtReponses->fetchAll(PDO::FETCH_ASSOC);
    }
    unset($q);
}

// Utilisé pour les badges, les onglets et le bouton « Publier »
$nbQuestions = count($questions);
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
    <!-- HEADER -->
    <?php include __DIR__ . '/../../includes/header.php'; ?>

    <!-- Nom de l'utilisateur + bouton de deconnexion -->
    <div class="dashboard-user">
        <span class="current-user"><?= $titreRole; ?></span>
        <button type="button" class="deconnecter" onclick="window.location.href='<?= RACINE ?>logout.php'">Se déconnecter</button>
    </div>

    <!-- Les details du quiz -->
    <main class="quiz-details">
        <!-- Banniere du quiz -->
        <section class="quiz-banner">
            <div class="quiz-banner-top">
                <a href="<?= RACINE ?>index.php" class="return">‹ Mes quiz</a>
                <?php if ($quizId > 0): ?>
                    <div class="quiz-banner-actions">
                        <?php if ($quiz['statut'] === 'publie'): ?>
                            <form method="post" onsubmit="return confirm('Les étudiants n\'auront plus accès au quiz tant que vous ne l\'aurez pas publié à nouveau. Continuer ?')">
                                <input type="hidden" name="action" value="modifier">
                                <button type="submit" class="modifier-quiz">Modifier le quiz</button>
                            </form>
                        <?php else: ?>
                            <button type="button" class="modifier-quiz" id="modifier-quiz">Modifier le quiz</button>
                        <?php endif; ?>
                        <button type="button" class="delete" id="supprimer-quiz" data-id="<?= $quizId ?>">Supprimer le quiz</button>
                    </div>
                <?php endif; ?>
            </div>

            <h1><?= htmlspecialchars($title) ?></h1>

            <div class="quiz-badges">
                <?php $estPublie = ($quiz['statut'] ?? 'brouillon') === 'publie'; ?>
                <span class="quiz-statut <?= $estPublie ? 'publie' : 'brouillon' ?>">
                    <?= $estPublie ? 'Publié' : 'Brouillon' ?>
                </span>
                <span><?= $nbQuestions ?> question<?= $nbQuestions > 1 ? 's' : '' ?></span>
                <span>0 remis</span>
            </div>
        </section>

        <!-- Publication -->
        <?php if ($quizId > 0 && $quiz['statut'] === 'brouillon'): ?>
            <section class="quiz-publication">
                <div>
                    <h3>Ce quiz est en brouillon</h3>
                    <p>
                        Ajoutez vos questions, puis publiez-le
                        pour le rendre accessible aux étudiants.
                    </p>
                    <?php if (($_GET['erreur'] ?? '') === 'vide'): ?>
                        <p class="quiz-publication-erreur">
                            Ajoutez au moins une question avant de publier le quiz.
                        </p>
                    <?php endif; ?>
                </div>
                <form method="post">
                    <input type="hidden" name="action" value="publier">
                    <button type="submit" <?= $nbQuestions === 0 ? 'disabled title="Ajoutez au moins une question"' : '' ?>>
                        Publier le quiz
                    </button>
                </form>
            </section>
        <?php elseif ($quizId > 0 && $quiz['statut'] === 'publie'): ?>
            <section class="quiz-publication">
                <div>
                    <h3>Ce quiz est publié</h3>
                    <p>Ce quiz est accessible aux étudiants. Si vous le modifiez, il redeviendra un brouillon.</p>
                </div>
            </section>
        <?php endif; ?>

        <!-- Paramètres -->
        <details class="quiz-options" <?= isset($_GET['modifier']) ? 'open' : '' ?>>
            <summary>Paramètres du quiz</summary>

            <form method="post">
                <label for="title">Titre</label>
                <input type="text" id="title" maxlength="100" name="title" value="<?= htmlspecialchars($title) ?>">

                <label for="description">Description (facultatif)</label>
                <textarea id="description" name="description"><?= htmlspecialchars($description) ?></textarea>

                <label>
                    <input type="checkbox" name="correction" checked>
                    Montrer la correction à l'étudiant après la soumission
                </label>

                <button type="submit">Enregistrer</button>
            </form>
        </details>

        <!-- Onglets -->
        <div class="quiz-tabs">
            <button type="button" class="active" id="tab-questions">Questions (<?= $nbQuestions ?>)</button>
            <?php if ($quizId > 0): ?>
                <button type="button" onclick="window.location.href='appercuQuiz.php?id=<?= $quizId ?>'">Aperçu</button>
            <?php endif; ?>
            <button type="button"
                onclick="window.location.href='resultats.php?id=<?= $quizId ?>'">
                Résultats
            </button>
        </div>

        <!-- Section Résultats -->
        <section class="quiz-results" hidden>

            <div class="results-stats">
                <div class="results-stat created">
                    <h2>0</h2>
                    <p>Quiz remis</p>
                </div>

                <div class="results-stat published">
                    <h2>–</h2>
                    <p>Moyenne</p>
                </div>

                <div class="results-stat drafts">
                    <h2>0</h2>
                    <p>En cours</p>
                </div>
            </div>

            <div class="results-empty">
                <img src="<?= RACINE ?>assets/images/mascot.png" alt="Mascotte Qivvi" class="quiz-mascotte">
                <h3>Aucun résultat pour le moment</h3>
                <p>Les scores apparaîtront ici dès qu'un étudiant remettra le quiz.</p>
            </div>

        </section>

        <!-- Questions -->
        <section class="quiz-questions">

            <div class="questions-empty" <?= $nbQuestions > 0 ? 'hidden' : '' ?>>
                <img src="<?= RACINE ?>assets/images/mascot.png" alt="Mascotte Qivvi" class="quiz-mascotte">
                <h3>Aucune question pour le moment</h3>
                <p>Ajoutez votre première question pour construire le quiz.</p>
            </div>

            <!-- Les questions ajoutées apparaissent ici -->
            <div id="questions-list">
                <?php foreach ($questions as $i => $q): ?>
                    <div class="question-block" data-id="<?= (int) $q['id'] ?>">
                        <div class="question-header">
                            <span class="q-numero"><?= $i + 1 ?></span>
                            <h4 class="q-enonce"><?= htmlspecialchars($q['enonce']) ?></h4>
                            <span class="q-type"><?= $q['type'] === 'choix_multiple' ? 'QCM' : 'Vrai/Faux' ?></span>
                        </div>

                        <div class="q-reponses">
                            <?php foreach ($q['reponses'] as $j => $r): ?>
                                <div class="reponse-row<?= $r['est_correcte'] ? ' correcte' : '' ?>">
                                    <span class="reponse-lettre"><?= chr(65 + $j) ?></span>
                                    <span><?= htmlspecialchars($r['texte']) ?></span>
                                    <?php if ($r['est_correcte']): ?>
                                        <span class="bonne-reponse">✓ Bonne réponse</span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="question-actions">
                            <a href="modifierQuestion.php?id=<?= (int) $q['id'] ?>" class="q-editer">Modifier</a>
                            <button type="button" class="q-supprimer">Supprimer</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Interface de création d'une question -->
            <div id="new-question-panel" class="new-question-panel" hidden>
                <h3>Nouvelle question</h3>

                <div class="question-types">
                    <button type="button" class="selected" data-type="choix_multiple">
                        Choix multiples
                    </button>
                    <button type="button" data-type="vrai_faux">
                        Vrai ou faux
                    </button>
                </div>

                <label for="new-question-text">Énoncé</label>
                <textarea id="new-question-text" placeholder="Écrivez votre question ici"></textarea>

                <p id="new-question-instructions">Entrez 2 à 5 réponses possibles et choisissez la bonne.</p>

                <div id="new-question-answers"></div>

                <button type="button" id="new-add-answer">+ Ajouter une réponse</button>

                <div class="question-actions">
                    <button type="button" id="new-cancel-question">Annuler</button>
                    <button type="button" id="new-save-question">Ajouter la question</button>
                </div>
            </div>

            <!-- Modèle d'une question : utilisé par le JS -->
            <template id="question-template">
                <div class="question-block">

                    <div class="question-header">
                        <span class="q-numero"></span>
                        <h4 class="q-enonce"></h4>
                        <span class="q-type"></span>
                    </div>

                    <div class="q-reponses"></div>

                    <div class="question-actions">
                        <button type="button" class="q-modifier">Modifier</button>
                        <button type="button" class="q-supprimer">Supprimer</button>
                    </div>

                </div>
            </template>

            <button type="button" class="add-question">+ Ajouter une question</button>

            <?php if ($quizId === 0): ?>
                <button type="button" id="save-quiz">Enregistrer le quiz</button>
            <?php endif; ?>

        </section>

        <!-- Boîte de confirmation avant une suppression -->
        <dialog id="confirm-dialog" class="confirm-dialog" aria-labelledby="confirm-title">
            <form method="dialog">
                <h3 id="confirm-title">Supprimer ?</h3>
                <p id="confirm-message"></p>

                <div class="confirm-actions">
                    <button type="submit" value="annuler" class="confirm-cancel">Annuler</button>
                    <button type="submit" value="supprimer" class="confirm-delete">Supprimer</button>
                </div>
            </form>
        </dialog>
    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

    <script type="module" src="<?= RACINE ?>assets/js/main.js"></script>
</body>

</html>