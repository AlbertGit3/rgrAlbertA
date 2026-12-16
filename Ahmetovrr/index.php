<?php
require_once __DIR__ . "/includes/news-data.php";

$latestNews = $news;

usort($latestNews, function ($a, $b) {
    return strtotime($b["created_at"]) - strtotime($a["created_at"]);
});

$latestNews = array_slice($latestNews, 0, 3);
?>
<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Спортивные новости колледжа</title>
        <link rel="stylesheet" href="styles.css" />
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <? include "includes/header.php" ?>
        <main class="guide" id="main">
            <section class="hero">
                <h1>Спортивные новости колледжа</h1>
                <p>Футбол, волейбол, шахматы — последние события и достижения студентов.</p>
                <a class="button" href="catalog.php">Открыть каталог</a>
            </section>
            <h2>Последние обновления</h2>
            <div class="grid">
                <?php foreach ($latestNews as $item): ?>
            <article class="card">
                <span class="tag">
                    <?= htmlspecialchars($item["sport"], ENT_QUOTES, "UTF-8") ?>
                </span>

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

                <p>
                    <?= htmlspecialchars($item["content"], ENT_QUOTES, "UTF-8") ?>
                </p>

                <a href="detail.php?id=<?= (int) $item["id"] ?>">Подробнее</a>
            </article>
            <?php endforeach; ?>
            </div>
            <h2>О проекте</h2>
            <p>Спортивные новости — учебный сайт. Все имена и записи вымышлены.</p>
            
        </main>
        <? include "includes/footer.php" ?>
    </body>
</html>