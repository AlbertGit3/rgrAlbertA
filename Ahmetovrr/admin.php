<?php

require_once __DIR__ . "/bootstrap.php";

if (
    !isset($_SESSION["user_id"]) ||
    !is_int($_SESSION["user_id"]) ||
    $_SESSION["user_id"] <= 0
) {
    header("Location: login.php", true, 303);
    exit;
}

$roleStmt = $pdo->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
$roleStmt->execute([$_SESSION["user_id"]]);
$currentRole = $roleStmt->fetchColumn();

if ($currentRole === false) {
    unset($_SESSION["user_id"]);
    header("Location: login.php", true, 303);
    exit;
}

if ($currentRole !== "admin") {
    http_response_code(403);
    exit("Доступ запрещён. Требуются права администратора.");
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

$errors = [];

$formData = [
    "title" => "",
    "content" => "",
    "sport" => "Футбол"
];

$allowedSports = ["Футбол", "Волейбол", "Шахматы"];

$editId = null;

if (isset($_GET["edit"])) {
    if (!is_string($_GET["edit"])) {
        http_response_code(400);
        exit("Некорректный идентификатор записи.");
    }

    $editId = filter_var($_GET["edit"], FILTER_VALIDATE_INT);

    if ($editId === false || $editId <= 0) {
        http_response_code(400);
        exit("Некорректный идентификатор записи.");
    }

    $stmt = $pdo->prepare(
        "SELECT id, title, content, sport FROM news WHERE id = :id"
    );

    $stmt->bindValue(":id", $editId, PDO::PARAM_INT);
    $stmt->execute();
    $newsItem = $stmt->fetch();

    if (!$newsItem) {
        http_response_code(404);
        exit("Запись не найдена.");
    }

    $formData = [
        "title" => $newsItem["title"],
        "content" => $newsItem["content"],
        "sport" => $newsItem["sport"]
    ];
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    auth_check_post();

    if (!isset($_POST["action"]) || !is_string($_POST["action"])) {
        http_response_code(400);
        exit("Некорректное действие.");
    }

    $action = $_POST["action"];

    if (!in_array($action, ["create", "edit", "delete"], true)) {
        http_response_code(400);
        exit("Неизвестное действие.");
    }

    if ($action === "delete") {
        if (!isset($_POST["id"]) || !is_string($_POST["id"])) {
            http_response_code(400);
            exit("Не указан идентификатор записи.");
        }

        $deleteId = filter_var($_POST["id"], FILTER_VALIDATE_INT);

        if ($deleteId === false || $deleteId <= 0) {
            http_response_code(400);
            exit("Некорректный идентификатор записи.");
        }

        $stmt = $pdo->prepare("SELECT id FROM news WHERE id = :id");
        $stmt->bindValue(":id", $deleteId, PDO::PARAM_INT);
        $stmt->execute();
        $existingNews = $stmt->fetch();

        if (!$existingNews) {
            header("Location: admin.php?delete=missing", true, 303);
            exit;
        }

        $stmt = $pdo->prepare("DELETE FROM news WHERE id = :id");
        $stmt->bindValue(":id", $deleteId, PDO::PARAM_INT);
        $stmt->execute();

        header("Location: admin.php?delete=success", true, 303);
        exit;
    }

    if ($action === "edit") {
        if (!isset($_POST["id"]) || !is_string($_POST["id"])) {
            http_response_code(400);
            exit("Не указан идентификатор записи.");
        }

        $editId = filter_var($_POST["id"], FILTER_VALIDATE_INT);

        if ($editId === false || $editId <= 0) {
            http_response_code(400);
            exit("Некорректный идентификатор записи.");
        }

        $stmt = $pdo->prepare("SELECT id, title, content, sport FROM news WHERE id = :id");
        $stmt->bindValue(":id", $editId, PDO::PARAM_INT);
        $stmt->execute();
        $newsItem = $stmt->fetch();

        if (!$newsItem) {
            http_response_code(404);
            exit("Запись не найдена.");
        }

        $formData = [
            "title" => $newsItem["title"],
            "content" => $newsItem["content"],
            "sport" => $newsItem["sport"]
        ];
    }

    if (!isset($_POST["title"]) || !is_string($_POST["title"])) {
        $errors["title"] = "Название должно быть текстом.";
    } else {
        $formData["title"] = trim($_POST["title"]);
        $titleLength = mb_strlen($formData["title"], "UTF-8");
        if ($titleLength < 3 || $titleLength > 120) {
            $errors["title"] = "Название должно содержать от 3 до 120 символов.";
        }
    }

    if (!isset($_POST["content"]) || !is_string($_POST["content"])) {
        $errors["content"] = "Описание должно быть текстом.";
    } else {
        $formData["content"] = trim($_POST["content"]);
        $contentLength = mb_strlen($formData["content"], "UTF-8");
        if ($contentLength < 20 || $contentLength > 3000) {
            $errors["content"] = "Описание должно содержать от 20 до 3000 символов.";
        }
    }

    if (
        !isset($_POST["sport"]) ||
        !is_string($_POST["sport"]) ||
        !in_array($_POST["sport"], $allowedSports, true)
    ) {
        $errors["sport"] = "Выберите один из предложенных видов спорта.";
    } else {
        $formData["sport"] = $_POST["sport"];
    }

    if (empty($errors)) {
        if ($action === "create") {
            $stmt = $pdo->prepare(
                "INSERT INTO news (title, content, created_at, sport)
                 VALUES (:title, :content, CURRENT_DATE, :sport)"
            );
            $stmt->bindValue(":title", $formData["title"], PDO::PARAM_STR);
            $stmt->bindValue(":content", $formData["content"], PDO::PARAM_STR);
            $stmt->bindValue(":sport", $formData["sport"], PDO::PARAM_STR);
            $stmt->execute();
        }

        if ($action === "edit") {
            $stmt = $pdo->prepare(
                "UPDATE news
                 SET title = :title,
                     content = :content,
                     sport = :sport
                 WHERE id = :id"
            );
            $stmt->bindValue(":title", $formData["title"], PDO::PARAM_STR);
            $stmt->bindValue(":content", $formData["content"], PDO::PARAM_STR);
            $stmt->bindValue(":sport", $formData["sport"], PDO::PARAM_STR);
            $stmt->bindValue(":id", $editId, PDO::PARAM_INT);
            $stmt->execute();
        }

        header("Location: catalog.php", true, 303);
        exit;
    }
}

$deleteMessage = "";
if (isset($_GET["delete"]) && is_string($_GET["delete"])) {
    if ($_GET["delete"] === "success") {
        $deleteMessage = "Запись успешно удалена.";
    }
    if ($_GET["delete"] === "missing") {
        $deleteMessage = "Запись не найдена или уже была удалена.";
    }
}

$newsListStmt = $pdo->query("SELECT id, title FROM news ORDER BY id ASC");
$newsList = $newsListStmt->fetchAll();

?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Управление записями</title>
    <link rel="stylesheet" href="styles.css" />
</head>
<body>
    <a class="skip" href="#main">К содержимому</a>
    <? include "includes/header.php" ?>
    <main class="guide" id="main">
        <h1>Управление записями</h1>
        <?php if ($deleteMessage !== ""): ?>
            <p class="notice"><?= htmlspecialchars($deleteMessage, ENT_QUOTES, "UTF-8") ?></p>
        <?php endif; ?>

        <form class="form" action="admin.php" method="post">
            <input type="hidden" name="csrf" value="<?= auth_e(auth_csrf()) ?>" />
            <input type="hidden" name="action" value="<?= $editId !== null ? "edit" : "create" ?>" />
            <?php if ($editId !== null): ?>
                <input type="hidden" name="id" value="<?= (int) $editId ?>" />
            <?php endif; ?>

            <label>
                Название
                <input type="text" name="title" required minlength="3" maxlength="120"
                    value="<?= htmlspecialchars($formData["title"], ENT_QUOTES, "UTF-8") ?>" />
            </label>
            <?php if (isset($errors["title"])): ?>
                <p class="notice"><?= htmlspecialchars($errors["title"], ENT_QUOTES, "UTF-8") ?></p>
            <?php endif; ?>

            <label>
                Описание
                <textarea name="content" required minlength="20" maxlength="3000"><?= htmlspecialchars($formData["content"], ENT_QUOTES, "UTF-8") ?></textarea>
            </label>
            <?php if (isset($errors["content"])): ?>
                <p class="notice"><?= htmlspecialchars($errors["content"], ENT_QUOTES, "UTF-8") ?></p>
            <?php endif; ?>

            <label>
                Вид спорта
                <select name="sport" required>
                    <?php foreach ($allowedSports as $sport): ?>
                        <option value="<?= htmlspecialchars($sport, ENT_QUOTES, "UTF-8") ?>"
                            <?= $formData["sport"] === $sport ? "selected" : "" ?>>
                            <?= htmlspecialchars($sport, ENT_QUOTES, "UTF-8") ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php if (isset($errors["sport"])): ?>
                <p class="notice"><?= htmlspecialchars($errors["sport"], ENT_QUOTES, "UTF-8") ?></p>
            <?php endif; ?>

            <button type="submit"><?= $editId !== null ? "Сохранить изменения" : "Добавить запись" ?></button>
        </form>

        <h2>Записи</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Название</th>
                        <th scope="col">Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($newsList as $item): ?>
                        <tr>
                            <td><?= (int) $item["id"] ?></td>
                            <td><?= htmlspecialchars($item["title"], ENT_QUOTES, "UTF-8") ?></td>
                            <td>
                                <a href="admin.php?edit=<?= (int) $item["id"] ?>">Редактировать</a>
                                <form action="admin.php" method="post"
                                      onsubmit="return confirm('Вы действительно хотите удалить эту запись?');">
                                    <input type="hidden" name="csrf" value="<?= auth_e(auth_csrf()) ?>" />
                                    <input type="hidden" name="action" value="delete" />
                                    <input type="hidden" name="id" value="<?= (int) $item["id"] ?>" />
                                    <button type="submit">Удалить</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
    <? include "includes/footer.php" ?>
</body>
</html>