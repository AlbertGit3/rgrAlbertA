<?php

require_once __DIR__ . "/config.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if (!isset($_GET["id"]) || !is_string($_GET["id"])) {
    http_response_code(400);
    exit("Некорректный идентификатор записи.");
}

$id = filter_var($_GET["id"], FILTER_VALIDATE_INT);

if ($id === false || $id <= 0) {
    http_response_code(400);
    exit("Некорректный идентификатор записи.");
}

$stmt = $pdo->prepare(
    "SELECT id, title, content, created_at, sport
     FROM news
     WHERE id = :id"
);

$stmt->bindValue(":id", $id, PDO::PARAM_INT);
$stmt->execute();

$newsItem = $stmt->fetch();

if (!$newsItem) {
    http_response_code(404);
    exit("Запись не найдена.");
}

?>
<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title><?= htmlspecialchars($newsItem["title"], ENT_QUOTES, "UTF-8") ?></title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <? include "includes/header.php" ?>
        <main class="guide" id="main">
            <p><a href="catalog.php">Вернуться в каталог</a></p>
            <article class="prose">
                <h1><?= htmlspecialchars($newsItem["title"], ENT_QUOTES, "UTF-8") ?></h1>
                <p class="meta">
                    <time datetime="<?= htmlspecialchars($newsItem["created_at"], ENT_QUOTES, "UTF-8") ?>">
                        <?= htmlspecialchars(date("d.m.Y", strtotime($newsItem["created_at"])), ENT_QUOTES, "UTF-8") ?>
                    </time>
                </p>
                <p><?= nl2br(htmlspecialchars($newsItem["content"], ENT_QUOTES, "UTF-8")) ?></p>
                <p>
                    <strong>Вид спорта:</strong>
                    <?= htmlspecialchars($newsItem["sport"], ENT_QUOTES, "UTF-8") ?>
                </p>
            </article>
            <form action="saved.php" method="post">
                <input type="hidden" name="action" value="add" />
                <input type="hidden" name="id" value="<?= (int) $newsItem["id"] ?>" />
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>" />
                <button type="submit">Добавить в избранное</button>
            </form>
        </main>
        <? include "includes/footer.php" ?>
    </body>
</html>