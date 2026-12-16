<?php

ini_set("display_errors", "0");

header("Content-Type: application/json; charset=utf-8");

function sendJson($data, $statusCode = 200)
{
    http_response_code($statusCode);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

try {
    require_once __DIR__ . "/includes/news-data.php";

    if (!isset($news) || !is_array($news)) {
        throw new RuntimeException("Массив новостей не найден.");
    }

    sendJson([
        "success" => true,
        "count" => count($news),
        "data" => $news
    ]);

} catch (Throwable $e) {

    error_log($e->getMessage());

    sendJson([
        "success" => false,
        "error" => [
            "code" => "SERVER_ERROR",
            "message" => "Не удалось получить список новостей."
        ]
    ], 500);
}