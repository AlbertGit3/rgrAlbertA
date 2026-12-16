<?php
require_once __DIR__ . "/bootstrap.php";
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Спортивные новости без перезагрузки</title>
    <link rel="stylesheet" href="styles.css" />
    <script src="api-app.js" defer></script>
</head>
<body>
    <a class="skip" href="#main">К содержимому</a>
    <? include "includes/header.php" ?>
    <main class="guide" id="main">
        <h1>Спортивные новости без перезагрузки</h1>
        <p>Управление новостями через JavaScript Fetch API.</p>
        <p id="api-status" class="notice" role="status" aria-live="polite">API ещё не загружен.</p>
        <button type="button" id="load-news">Загрузить записи</button>
        <div id="api-list" class="grid"></div>
        <h2>Добавить запись</h2>
        <form class="form" id="add-news-form">
            <input type="hidden" name="csrf" value="<?= auth_e(auth_csrf()) ?>" />
            <label>
                Название
                <input type="text" name="title" required minlength="3" maxlength="120" />
            </label>
            <label>
                Описание
                <textarea name="content" required minlength="20" maxlength="3000"></textarea>
            </label>
            <label>
                Вид спорта
                <select name="sport" required>
                    <option value="Футбол">Футбол</option>
                    <option value="Волейбол">Волейбол</option>
                    <option value="Шахматы">Шахматы</option>
                </select>
            </label>
            <button type="submit">Добавить запись</button>
        </form>
    </main>
    <? include "includes/footer.php" ?>
</body>
</html>