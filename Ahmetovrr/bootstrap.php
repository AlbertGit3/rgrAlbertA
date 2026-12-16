<?php

// Настройки сессии
ini_set("session.use_strict_mode", "1");

session_set_cookie_params([
    "httponly" => true,
    "samesite" => "Lax",
    "secure" => isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
    "path" => "/",
]);

// Запускаем сессию
session_start();

// Подключаем базу данных
require_once __DIR__ . "/config.php";

// Безопасный вывод текста в HTML
function auth_e(string $value): string
{
    return htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        "UTF-8"
    );
}

// Получение строкового значения из формы
function auth_field(array $data, string $key): string
{
    return is_string($data[$key] ?? null) ? $data[$key] : "";
}

// Создание CSRF-токена
function auth_csrf(): string
{
    if (
        !isset($_SESSION["auth_csrf"]) ||
        !is_string($_SESSION["auth_csrf"])
    ) {
        $_SESSION["auth_csrf"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["auth_csrf"];
}

// Проверка CSRF-токена
function auth_valid_csrf($token): bool
{
    return is_string($token) &&
        hash_equals(auth_csrf(), $token);
}

// Проверка POST-запроса и CSRF
function auth_check_post(): void
{
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        header("Allow: POST");
        http_response_code(405);
        exit("Используйте форму с методом POST.");
    }

    if (!auth_valid_csrf($_POST["csrf"] ?? null)) {
        http_response_code(403);
        exit("Токен формы устарел. Обновите страницу и повторите действие.");
    }
}