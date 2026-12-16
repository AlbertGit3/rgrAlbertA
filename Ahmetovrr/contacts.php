<?php

require_once __DIR__ . "/config.php";

$stmt = $pdo->query(
    "SELECT id, title, email, details
     FROM contacts
     ORDER BY id ASC"
);

$contacts = $stmt->fetchAll();

?>
<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Контакты</title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <? include "includes/header.php" ?>
        <main class="guide" id="main">
            <h1>Контакты</h1>
            <!-- PHP: contacts из БД -->
            <div class="grid">

    <?php foreach ($contacts as $contact): ?>

        <section>
            <h2>
                <?= htmlspecialchars($contact["title"], ENT_QUOTES, "UTF-8") ?>
            </h2>

            <?php if (!empty($contact["email"])): ?>
                <p>
                    <a href="mailto:<?= htmlspecialchars($contact["email"], ENT_QUOTES, "UTF-8") ?>">
                        <?= htmlspecialchars($contact["email"], ENT_QUOTES, "UTF-8") ?>
                    </a>
                </p>
            <?php endif; ?>

            <p>
                <?= nl2br(htmlspecialchars($contact["details"], ENT_QUOTES, "UTF-8")) ?>
            </p>
        </section>

    <?php endforeach; ?>

</div>            
        </main>
        <? include "includes/footer.php" ?>
    </body>
</html>
