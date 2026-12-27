<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SINE | Different lives, same frequencies.</title>
    <link rel="stylesheet" href="assets/css/style.css?v=4">
</head>
<body class="sine-home">
    <?php require_once 'includes/header.php'; ?>
    <main class="home-main">
        <section class="home-hero">
            <div class="home-intro">
                <p class="home-eyebrow">Find your frequency</p>
                <h1>Different lives,<br><span class="home-accent">same frequencies.</span></h1>
                <p class="home-description">A space to discover music, share your perspective and make it yours.</p>
                <a class="home-button home-explore" href="explore.php">Explore SINE</a>
            </div>
        </section>

    </main>
    <?php require_once 'includes/footer.php'; ?>
</body>
</html>
