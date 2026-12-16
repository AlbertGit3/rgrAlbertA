<?php

require_once __DIR__ . "/config.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if (!isset($_SESSION["favorites"]) || !is_array($_SESSION["favorites"])) {
    $_SESSION["favorites"] = [];
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (
        !isset($_POST["csrf_token"]) ||
        !is_string($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        http_response_code(403);
        exit("Ошибка CSRF-проверки.");
    }

    if (
        !isset($_POST["action"]) ||
        !is_string($_POST["action"]) ||
        !in_array($_POST["action"], ["add", "remove"], true)
    ) {
        http_response_code(400);
        exit("Некорректное действие.");
    }

    if (!isset($_POST["id"]) || !is_string($_POST["id"])) {
        http_response_code(400);
        exit("Некорректный идентификатор записи.");
    }

    $id = filter_var($_POST["id"], FILTER_VALIDATE_INT);

    if ($id === false || $id <= 0) {
        http_response_code(400);
        exit("Некорректный идентификатор записи.");
    }

    if ($_POST["action"] === "add") {
        $stmt = $pdo->prepare("SELECT id FROM news WHERE id = :id");
        $stmt->bindValue(":id", $id, PDO::PARAM_INT);
        $stmt->execute();
        $existingNews = $stmt->fetch();

        if (!$existingNews) {
            http_response_code(404);
            exit("Запись не найдена.");
        }

        if (!in_array($id, $_SESSION["favorites"], true)) {
            $_SESSION["favorites"][] = $id;
        }

        header("Location: saved.php?status=added", true, 303);
        exit;
    }

    if ($_POST["action"] === "remove") {
        $_SESSION["favorites"] = array_values(
            array_filter(
                $_SESSION["favorites"],
                function ($favoriteId) use ($id) {
                    return (int) $favoriteId !== $id;
                }
            )
        );

        header("Location: saved.php?status=removed", true, 303);
        exit;
    }
}

$favoriteIds = $_SESSION["favorites"];
$savedNews = [];

if (!empty($favoriteIds)) {
    $placeholders = implode(", ", array_fill(0, count($favoriteIds), "?"));

    $stmt = $pdo->prepare(
        "SELECT id, title, content, created_at, sport
         FROM news
         WHERE id IN ($placeholders)
         ORDER BY created_at DESC, id DESC"
    );

    foreach ($favoriteIds as $index => $favoriteId) {
        $stmt->bindValue($index + 1, (int) $favoriteId, PDO::PARAM_INT);
    }

    $stmt->execute();
    $savedNews = $stmt->fetchAll();

    $_SESSION["favorites"] = array_map(
        "intval",
        array_column($savedNews, "id")
    );
}

$status = "";
if (isset($_GET["status"]) && is_string($_GET["status"])) {
    $status = $_GET["status"];
}

?>
<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Избранное</title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <?php include "includes/header.php"; ?>
        <main class="guide" id="main">
            <h1>Избранное</h1>
            <?php if ($status === "added"): ?>
                <p class="notice">Запись добавлена в избранное.</p>
            <?php elseif ($status === "removed"): ?>
                <p class="notice">Запись удалена из избранного.</p>
            <?php endif; ?>
            <?php if (empty($savedNews)): ?>
                <p>Пока здесь нет сохранённых записей.</p>
            <?php else: ?>
                <div class="grid">
                    <?php foreach ($savedNews as $item): ?>
                        <article class="card">
                            <span class="tag"><?= htmlspecialchars($item["sport"], ENT_QUOTES, "UTF-8") ?></span>
                            <h2>
                                <a href="detail.php?id=<?= (int) $item["id"] ?>">
                                    <?= htmlspecialchars($item["title"], ENT_QUOTES, "UTF-8") ?>
                                </a>
                            </h2>
                            <p class="meta">
                                <time datetime="<?= htmlspecialchars($item["created_at"], ENT_QUOTES, "UTF-8") ?>">
                                    <?= date("d.m.Y", strtotime($item["created_at"])) ?>
                                </time>
                            </p>
                            <p><?= htmlspecialchars($item["content"], ENT_QUOTES, "UTF-8") ?></p>
                            <a href="detail.php?id=<?= (int) $item["id"] ?>">Подробнее</a>
                            <form action="saved.php" method="post">
                                <input type="hidden" name="action" value="remove" />
                                <input type="hidden" name="id" value="<?= (int) $item["id"] ?>" />
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>" />
                                <button type="submit">Удалить из избранного</button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <p><a class="button" href="catalog.php">Выбрать записи</a></p>
        </main>
        <?php include "includes/footer.php"; ?>
    </body>
</html>