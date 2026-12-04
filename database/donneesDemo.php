<?php
// Données pour la démonstration du Sprint 4 : 2 quiz et 4 comptes étudiants.
// ATTENTION : ce script SUPPRIME tous les quiz, les résultats et les comptes étudiants.
// Exécuter database/init.php au moins une fois avant celui-ci.

// Sécurité : ce script s'exécute seulement depuis l'ordinateur qui héberge le projet
if (PHP_SAPI !== 'cli' && !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Accès refusé');
}

require __DIR__ . '/../config/db.php';
header('Content-Type: text/plain; charset=utf-8');

// Nom => mot de passe
$etudiants = [
    'PAUL'   => 'Paul2026',
    'SAMIA'  => 'Samia2026',
    'ILIANE' => 'Iliane2026',
    'ILIAS'  => 'Ilias2026',
];

// Chaque question : énoncé, type, réponses, position de la bonne réponse (0 = la première)
$quizDemo = [
    'Approche Agile' => [
        ["L'approche Agile est une approche basée sur la prédiction", 'vrai_faux',
            ['Faux', 'Vrai'], 0],
        ["L'objectif de chaque sprint est de produire des fonctionnalités entièrement fonctionnelles", 'vrai_faux',
            ['Faux', 'Vrai'], 1],
        ['En quelle année a été écrit le Manifeste Agile ?', 'choix_multiple',
            ['2000', '2013', '2005', '2001', '2017'], 3],
        ["Quand une réunion est effectuée avec l'équipe Agile (exemple l'équipe de Scrum Master) ?", 'choix_multiple',
            [
                "Chaque fois que l'équipe suggère",
                'À la fin de chaque Sprint',
                'En cas de besoin',
                'Chaque fois que le Product Owner suggère',
                'Chaque fois que le Scrum Master suggère',
            ], 1],
    ],
    'Approche Traditionnelle' => [
        ['Une définition du projet garantit :', 'choix_multiple',
            [
                "La compréhension des rôles et des responsabilités entre les différents membres de l'équipe du projet dans la réalisation des exigences du projet.",
                "La compréhension commune de l'objectif, des exigences, des besoins financiers, des risques et des contraintes du projet.",
                "La réduction des conflits entre les membres de l'équipe du projet.",
            ], 1],
        ['Qui est le principal décideur en cas de changement majeur dans la livraison du projet ?', 'choix_multiple',
            ['Le mandataire.', "L'équipe du projet", 'Le chef de projet.', 'Le promoteur.'], 3],
        ['Parmi les informations suivantes, lesquelles sont de la responsabilité du chef de projet ?', 'choix_multiple',
            [
                'Affecter le personnel',
                'Planifier le projet',
                'Identifier les tâches à réaliser',
                "Évaluer la performance de l'équipe",
                'Tous les choix sont corrects.',
            ], 4],
        ['Un projet est défini comme étant unique et temporaire, avec un début et une fin indéfinie.', 'vrai_faux',
            ['Faux', 'Vrai'], 0],
    ],
];

// Les quiz appartiennent à l'enseignant Farid (créé par init.php)
$enseignantId = $pdo->query("SELECT id FROM users WHERE username = 'Farid' AND role = 'enseignant'")->fetchColumn();
if (!$enseignantId) {
    exit("Compte enseignant Farid introuvable : exécutez d'abord database/init.php.\n");
}

try {
    // Transaction : en cas d'erreur, rien n'est supprimé ni ajouté
    $pdo->beginTransaction();

    // 1. Nettoyer (l'ordre respecte les liens entre les tables)
    $pdo->exec('DELETE FROM tentatives');
    $pdo->exec('DELETE FROM reponses');
    $pdo->exec('DELETE FROM questions');
    $pdo->exec('DELETE FROM quiz');
    $pdo->exec("DELETE FROM users WHERE role = 'etudiant'");

    // 2. Créer les comptes étudiants (mots de passe hachés)
    $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'etudiant')");
    foreach ($etudiants as $nom => $motDePasse) {
        $stmt->execute([$nom, password_hash($motDePasse, PASSWORD_DEFAULT)]);
    }

    // 3. Créer les quiz (déjà publiés), leurs questions et leurs réponses
    $stmtQuiz     = $pdo->prepare("INSERT INTO quiz (titre, user_id, statut) VALUES (?, ?, 'publie')");
    $stmtQuestion = $pdo->prepare('INSERT INTO questions (enonce, type, quiz_id) VALUES (?, ?, ?)');
    $stmtReponse  = $pdo->prepare('INSERT INTO reponses (texte, est_correcte, question_id) VALUES (?, ?, ?)');

    foreach ($quizDemo as $titre => $questions) {
        $stmtQuiz->execute([$titre, $enseignantId]);
        $quizId = $pdo->lastInsertId();

        foreach ($questions as [$enonce, $type, $reponses, $bonne]) {
            $stmtQuestion->execute([$enonce, $type, $quizId]);
            $questionId = $pdo->lastInsertId();

            foreach ($reponses as $i => $texte) {
                $stmtReponse->execute([$texte, $i === $bonne ? 1 : 0, $questionId]);
            }
        }
    }

    $pdo->commit();
    echo "Données de démonstration créées : 2 quiz publiés et 4 comptes étudiants.\n";
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo 'Erreur, aucune modification : ' . $e->getMessage() . "\n";
}
