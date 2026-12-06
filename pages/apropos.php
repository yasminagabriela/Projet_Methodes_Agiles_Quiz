<?php
// Page « À propos »
define('RACINE', '../'); // chemin vers la racine du projet
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>À propos - Qivvi</title>
    <link rel="stylesheet" href="<?= RACINE ?>assets/css/styles.css?v=13">
    <link rel="icon" type="image/png" href="<?= RACINE ?>assets/images/icon.png">
</head>

<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <main class="dashboard-content">
        <section class="dashboard-banner">
            <h1>À propos de Qivvi</h1>
            <p>Qivvi est une application web de quiz qui permet aux enseignants de créer et de gérer des quiz, et aux étudiants d'y répondre.</p>
            <p>Ce projet est réalisé en équipe dans le cadre du cours Méthodes Agiles au Collège Ahuntsic.</p>
        </section>
        <p><a href="<?= RACINE ?>index.php" class="return">‹ Retour à l'accueil</a></p>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>
    <script type="module" src="<?= RACINE ?>assets/js/main.js"></script>
</body>

</html>
