<?php

ini_set("display_errors", "0");
header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . "/bootstrap.php";

function sendJson($data, $statusCode = 200)
{
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    if ($_SERVER["REQUEST_METHOD"] === "GET") {
        $stmt = $pdo->query(
            "SELECT id, title, content, created_at, sport
             FROM news
             ORDER BY created_at DESC, id DESC"
        );
        $news = $stmt->fetchAll(PDO::FETCH_ASSOC);
        sendJson([
            "success" => true,
            "count" => count($news),
            "data" => $news
        ]);
    }

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        sendJson([
            "success" => false,
            "error" => [
                "code" => "METHOD_NOT_ALLOWED",
                "message" => "Разрешены только GET и POST."
            ]
        ], 405);
    }

    if (
        !isset($_SESSION["user_id"]) ||
        !is_int($_SESSION["user_id"]) ||
        $_SESSION["user_id"] <= 0
    ) {
        sendJson([
            "success" => false,
            "error" => [
                "code" => "UNAUTHORIZED",
                "message" => "Необходимо войти в учётную запись."
            ]
        ], 401);
    }

    $roleStmt = $pdo->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
    $roleStmt->execute([$_SESSION["user_id"]]);
    $currentRole = $roleStmt->fetchColumn();

    if ($currentRole === false) {
        unset($_SESSION["user_id"]);
        sendJson([
            "success" => false,
            "error" => [
                "code" => "UNAUTHORIZED",
                "message" => "Необходимо войти в учётную запись."
            ]
        ], 401);
    }

    if ($currentRole !== "admin") {
        sendJson([
            "success" => false,
            "error" => [
                "code" => "FORBIDDEN",
                "message" => "Недостаточно прав для изменения записей."
            ]
        ], 403);
    }

    if (!auth_valid_csrf($_POST["csrf"] ?? null)) {
        sendJson([
            "success" => false,
            "error" => [
                "code" => "INVALID_CSRF",
                "message" => "Недействительный CSRF-токен."
            ]
        ], 403);
    }

    $action = $_POST["action"] ?? "";

    if (!is_string($action)) {
        sendJson([
            "success" => false,
            "error" => [
                "code" => "INVALID_ACTION",
                "message" => "Некорректное действие."
            ]
        ], 400);
    }

    if ($action === "create") {
        $title = $_POST["title"] ?? "";
        $content = $_POST["content"] ?? "";
        $sport = $_POST["sport"] ?? "";

        $allowedSports = ["Футбол", "Волейбол", "Шахматы"];

        if (
            !is_string($title) ||
            !is_string($content) ||
            !is_string($sport)
        ) {
            sendJson([
                "success" => false,
                "error" => [
                    "code" => "INVALID_DATA",
                    "message" => "Некорректные данные."
                ]
            ], 422);
        }

        $title = trim($title);
        $content = trim($content);

        if (
            mb_strlen($title, "UTF-8") < 3 ||
            mb_strlen($title, "UTF-8") > 120
        ) {
            sendJson([
                "success" => false,
                "error" => [
                    "code" => "INVALID_TITLE",
                    "message" => "Заголовок должен содержать от 3 до 120 символов."
                ]
            ], 422);
        }

        if (
            mb_strlen($content, "UTF-8") < 20 ||
            mb_strlen($content, "UTF-8") > 3000
        ) {
            sendJson([
                "success" => false,
                "error" => [
                    "code" => "INVALID_CONTENT",
                    "message" => "Текст должен содержать от 20 до 3000 символов."
                ]
            ], 422);
        }

        if (!in_array($sport, $allowedSports, true)) {
            sendJson([
                "success" => false,
                "error" => [
                    "code" => "INVALID_SPORT",
                    "message" => "Выбран недопустимый вид спорта."
                ]
            ], 422);
        }

        $stmt = $pdo->prepare(
            "INSERT INTO news (title, content, created_at, sport)
             VALUES (?, ?, CURDATE(), ?)"
        );
        $stmt->execute([$title, $content, $sport]);

        sendJson([
            "success" => true,
            "message" => "Новость успешно добавлена.",
            "id" => (int) $pdo->lastInsertId()
        ], 201);
    }

    if ($action === "delete") {
        $id = $_POST["id"] ?? null;

        if (
            !is_string($id) ||
            !ctype_digit($id) ||
            (int) $id <= 0
        ) {
            sendJson([
                "success" => false,
                "error" => [
                    "code" => "INVALID_ID",
                    "message" => "Некорректный ID записи."
                ]
            ], 400);
        }

        $id = (int) $id;

        $checkStmt = $pdo->prepare("SELECT id FROM news WHERE id = ? LIMIT 1");
        $checkStmt->execute([$id]);

        if (!$checkStmt->fetch()) {
            sendJson([
                "success" => false,
                "error" => [
                    "code" => "NOT_FOUND",
                    "message" => "Запись не найдена."
                ]
            ], 404);
        }

        $deleteStmt = $pdo->prepare("DELETE FROM news WHERE id = ?");
        $deleteStmt->execute([$id]);

        sendJson([
            "success" => true,
            "message" => "Запись успешно удалена."
        ]);
    }

    sendJson([
        "success" => false,
        "error" => [
            "code" => "UNKNOWN_ACTION",
            "message" => "Неизвестное действие."
        ]
    ], 400);

} catch (Throwable $e) {
    error_log($e->getMessage());
    sendJson([
        "success" => false,
        "error" => [
            "code" => "SERVER_ERROR",
            "message" => "Внутренняя ошибка сервера."
        ]
    ], 500);
}