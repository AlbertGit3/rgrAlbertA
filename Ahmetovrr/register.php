<?php

require_once __DIR__ . "/bootstrap.php";

$errors = [];

$name = "";
$email = "";

$registered = isset($_GET["done"]) &&
    $_GET["done"] === "1";

// Обработка регистрации
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Проверяем метод запроса и CSRF
    auth_check_post();

    // Получаем данные формы
    $name = trim(auth_field($_POST, "name"));
    $email = strtolower(trim(auth_field($_POST, "email")));

    $password = auth_field($_POST, "password");
    $confirmation = auth_field($_POST, "confirmation");

    // Проверка имени
    if (
        $name === "" ||
        mb_strlen($name, "UTF-8") > 80
    ) {
        $errors[] = "Имя должно содержать от 1 до 80 символов.";
    }

    // Проверка email
    if (
        strlen($email) > 191 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        $errors[] = "Введите корректный email длиной не более 191 байта.";
    }

    // Проверка пароля
    if (
        strlen($password) < 12 ||
        strlen($password) > 72 ||
        strpos($password, "\0") !== false
    ) {
        $errors[] = "Пароль должен содержать от 12 до 72 байт без нулевого байта.";
    }

    // Проверка повторного пароля
    if ($password !== $confirmation) {
        $errors[] = "Пароли не совпадают.";
    }

    // Если ошибок нет — регистрируем пользователя
    if (!$errors) {

        try {

            $stmt = $pdo->prepare(
                "INSERT INTO users (name, email, password_hash, role)
                 VALUES (?, ?, ?, 'user')"
            );

            $stmt->execute([
                $name,
                $email,
                password_hash($password, PASSWORD_BCRYPT)
            ]);

            // После регистрации перенаправляем на GET
            header("Location: register.php?done=1", true, 303);
            exit;

        } catch (PDOException $exception) {

            // Проверяем ошибку уникальности email
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {

                $errors[] = "Этот email уже зарегистрирован.";

            } else {

                error_log((string) $exception);

                http_response_code(500);

                $errors[] = "Не удалось создать пользователя. Проверьте журнал сервера.";
            }
        }
    }
}

?>
<!doctype html>
<html lang="ru">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Регистрация</title>
    <link rel="stylesheet" href="styles.css" />
</head>

<body>

    <a class="skip" href="#main">К содержимому</a>

    <?php include "includes/header.php"; ?>

    <main class="guide" id="main">

        <h1>Регистрация</h1>

        <?php if ($registered): ?>

            <p class="notice">
                Регистрация завершена. Теперь можно войти в свою учётную запись.
            </p>

        <?php endif; ?>

        <?php foreach ($errors as $error): ?>

            <p class="notice" role="alert">
                <?= auth_e($error) ?>
            </p>

        <?php endforeach; ?>

        <form class="form" method="post" action="register.php">

            <input
                type="hidden"
                name="csrf"
                value="<?= auth_e(auth_csrf()) ?>"
            >

            <label>
                Имя

                <input
                    type="text"
                    name="name"
                    minlength="1"
                    maxlength="80"
                    required
                    autocomplete="name"
                    value="<?= auth_e($name) ?>"
                />
            </label>

            <label>
                Email

                <input
                    type="email"
                    name="email"
                    maxlength="191"
                    required
                    autocomplete="email"
                    value="<?= auth_e($email) ?>"
                />

                <small>Email используется для входа.</small>
            </label>

            <p id="password-hint">
                Пароль должен содержать от 12 до 72 байт.
            </p>

            <label>
                Пароль

                <input
                    type="password"
                    name="password"
                    required
                    autocomplete="new-password"
                    aria-describedby="password-hint"
                />
            </label>

            <label>
                Повтор пароля

                <input
                    type="password"
                    name="confirmation"
                    required
                    autocomplete="new-password"
                />
            </label>

            <button type="submit">
                Зарегистрироваться
            </button>

        </form>

        <p>
            <a href="login.php">Уже есть учётная запись</a>
        </p>

    </main>

    <?php include "includes/footer.php"; ?>

</body>
</html>
