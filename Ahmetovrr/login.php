<?php

require_once __DIR__ . "/bootstrap.php";

// Запрещаем кэширование страницы входа
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// Если пользователь уже вошёл, отправляем его в профиль
if (isset($_SESSION["user_id"])) {
    header("Location: profile.php", true, 303);
    exit;
}

$errors = [];
$email = "";

// Обработка формы входа
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Проверяем POST и CSRF
    auth_check_post();

    // Получаем данные формы
    $email = strtolower(trim(auth_field($_POST, "email")));
    $password = auth_field($_POST, "password");

    // Проверяем email
    if (
        strlen($email) > 191 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        $errors[] = "Неверный email или пароль.";
    } else {

        // Ищем пользователя по email
        $stmt = $pdo->prepare(
            "SELECT id, name, email, password_hash, role
             FROM users
             WHERE email = ?
             LIMIT 1"
        );

        $stmt->execute([$email]);

        $user = $stmt->fetch();

        // Проверяем пароль
        if (
            $user &&
            password_verify($password, $user["password_hash"])
        ) {

            // Обновляем идентификатор сессии
            session_regenerate_id(true);

            // Сохраняем идентификатор пользователя в сессии
            $_SESSION["user_id"] = (int) $user["id"];

            // Перенаправляем в профиль
            header("Location: profile.php", true, 303);
            exit;

        } else {

            // Одинаковое сообщение для неизвестного email и неверного пароля
            $errors[] = "Неверный email или пароль.";
        }
    }
}

?>
<!doctype html>
<html lang="ru">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Вход</title>
    <link rel="stylesheet" href="styles.css" />
</head>

<body>

    <a class="skip" href="#main">К содержимому</a>

    <?php include "includes/header.php"; ?>

    <main class="guide" id="main">

        <h1>Вход</h1>

        <?php if (isset($_GET["logout"]) && $_GET["logout"] === "1"): ?>

            <p class="notice">
                Вы успешно вышли из учётной записи.
            </p>

        <?php endif; ?>

        <?php foreach ($errors as $error): ?>

            <p class="notice" role="alert">
                <?= auth_e($error) ?>
            </p>

        <?php endforeach; ?>

        <form class="form" action="login.php" method="post">

            <input
                type="hidden"
                name="csrf"
                value="<?= auth_e(auth_csrf()) ?>"
            />

            <label>
                Email

                <input
                    type="email"
                    name="email"
                    required
                    maxlength="191"
                    autocomplete="username"
                    value="<?= auth_e($email) ?>"
                />
            </label>

            <label>
                Пароль

                <input
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                />
            </label>

            <button type="submit">
                Войти
            </button>

        </form>

        <p>
            <a href="register.php">Создать учётную запись</a>
        </p>

    </main>

    <?php include "includes/footer.php"; ?>

</body>
</html>
