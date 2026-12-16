<?php

require_once __DIR__ . "/bootstrap.php";

// Запрещаем кэширование профиля
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// Проверяем авторизацию
if (
    !isset($_SESSION["user_id"]) ||
    !is_int($_SESSION["user_id"]) ||
    $_SESSION["user_id"] <= 0
) {
    header("Location: login.php", true, 303);
    exit;
}

// Получаем текущего пользователя по ID из сессии
$stmt = $pdo->prepare(
    "SELECT id, name, email, role, created_at
     FROM users
     WHERE id = ?
     LIMIT 1"
);

$stmt->execute([$_SESSION["user_id"]]);

$user = $stmt->fetch();

// Если пользователя больше нет в базе
if (!$user) {

    unset($_SESSION["user_id"]);

    header("Location: login.php", true, 303);
    exit;
}

?>
<!doctype html>
<html lang="ru">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Личный профиль</title>
    <link rel="stylesheet" href="styles.css" />
</head>

<body>

    <a class="skip" href="#main">К содержимому</a>

    <?php include "includes/header.php"; ?>

    <main class="guide" id="main">

        <h1>Личный профиль</h1>

        <p class="meta">
            Вы вошли в свою учётную запись.
        </p>

        <dl>

            <dt>Имя</dt>
            <dd><?= auth_e($user["name"]) ?></dd>

            <dt>Email</dt>
            <dd><?= auth_e($user["email"]) ?></dd>

            <dt>Роль</dt>
            <dd><?= auth_e($user["role"]) ?></dd>

            <dt>Дата регистрации</dt>
            <dd>
                <?= date("d.m.Y H:i", strtotime($user["created_at"])) ?>
            </dd>

        </dl>

        <p>
            <a href="saved.php">Избранное</a>
        </p>

        <form action="logout.php" method="post">

            <input
                type="hidden"
                name="csrf"
                value="<?= auth_e(auth_csrf()) ?>"
            />

            <button type="submit">
                Выйти
            </button>

        </form>

    </main>

    <?php include "includes/footer.php"; ?>

</body>
</html>
