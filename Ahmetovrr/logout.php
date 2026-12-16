<?php

require_once __DIR__ . "/bootstrap.php";

// Выход разрешён только через POST с правильным CSRF
auth_check_post();

// Очищаем данные сессии
$_SESSION = [];

// Удаляем cookie сессии
if (ini_get("session.use_cookies")) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Уничтожаем сессию
session_destroy();

// Перенаправляем на страницу входа
header("Location: login.php?logout=1", true, 303);
exit;