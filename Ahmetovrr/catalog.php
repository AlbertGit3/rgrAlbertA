<?php

require_once __DIR__ . "/config.php";
require_once __DIR__ . "/includes/news-functions.php";

// Допустимые виды спорта
$allowedSports = ["Футбол", "Волейбол", "Шахматы"];

// Получаем поисковый запрос
$q = "";

if (isset($_GET["q"])) {
    if (!is_string($_GET["q"])) {
        http_response_code(400);
        exit("Некорректный поисковый запрос.");
    }
    $q = trim($_GET["q"]);
    if (mb_strlen($q, "UTF-8") > 100) {
        http_response_code(400);
        exit("Поисковый запрос не должен превышать 100 символов.");
    }
}

// Получаем вид спорта
$sport = "";

if (isset($_GET["sport"])) {
    if (!is_string($_GET["sport"])) {
        http_response_code(400);
        exit("Некорректный параметр вида спорта.");
    }
    $sport = $_GET["sport"];
    if ($sport !== "" && !in_array($sport, $allowedSports, true)) {
        http_response_code(400);
        exit("Выбран недопустимый вид спорта.");
    }
}

// Получаем и проверяем сортировку
$sort = "new";

if (isset($_GET["sort"])) {
    if (!is_string($_GET["sort"])) {
        http_response_code(400);
        exit("Некорректный параметр сортировки.");
    }
    $sort = $_GET["sort"];
}

$allowedSorts = [
    "new" => "created_at DESC, id DESC",
    "old" => "created_at ASC, id ASC",
    "title" => "title ASC, id ASC"
];

if (!array_key_exists($sort, $allowedSorts)) {
    http_response_code(400);
    exit("Выбран недопустимый вариант сортировки.");
}

// Формируем условия SQL-запроса
$sql = "
    FROM news
    WHERE 1 = 1
";

$params = [];

if ($q !== "") {
    $sql .= " AND title LIKE :q";
    $params[":q"] = "%" . $q . "%";
}

if ($sport !== "") {
    $sql .= " AND sport = :sport";
    $params[":sport"] = $sport;
}

// Считаем общее количество записей с учётом фильтров
$countStmt = $pdo->prepare("SELECT COUNT(*) " . $sql);
$countStmt->execute($params);
$totalNewsCount = (int) $countStmt->fetchColumn();

// Настройки пагинации: 4 записи на страницу
$perPage = 4;

$page = 1;

if (isset($_GET["page"])) {
    if (!is_string($_GET["page"])) {
        http_response_code(400);
        exit("Некорректный номер страницы.");
    }
    $page = filter_var($_GET["page"], FILTER_VALIDATE_INT);
    if ($page === false || $page < 1) {
        http_response_code(400);
        exit("Некорректный номер страницы.");
    }
}

$totalPages = (int) ceil($totalNewsCount / $perPage);

if ($totalPages > 0 && $page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $perPage;

$newsSql = "
    SELECT id, title, content, created_at, sport
    " . $sql . "
    ORDER BY " . $allowedSorts[$sort] . "
    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($newsSql);

foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value, PDO::PARAM_STR);
}

$stmt->bindValue(":limit", $perPage, PDO::PARAM_INT);
$stmt->bindValue(":offset", $offset, PDO::PARAM_INT);

$stmt->execute();

$news = $stmt->fetchAll();

// Статистика текущей страницы
$newsCount = getNewsCount($news);
$averageTitleLength = getAverageTitleLength($news);

// Сводка по видам спорта с учётом текущих фильтров (без пагинации)
$sportCounts = array_fill_keys($allowedSports, 0);

$sportCountSql = "SELECT sport, COUNT(*) AS cnt " . $sql . " GROUP BY sport";
$sportCountStmt = $pdo->prepare($sportCountSql);
foreach ($params as $key => $value) {
    $sportCountStmt->bindValue($key, $value, PDO::PARAM_STR);
}
$sportCountStmt->execute();
$sportRows = $sportCountStmt->fetchAll();

foreach ($sportRows as $row) {
    if (isset($sportCounts[$row["sport"]])) {
        $sportCounts[$row["sport"]] = (int) $row["cnt"];
    }
}

?>
<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Спортивные новости</title>
        <link rel="stylesheet" href="styles.css" />
        <script src="catalog.js" defer></script>
    </head>
    <body>
        <a class="skip" href="#main">К содержимому</a>
        <? include "includes/header.php" ?>
        <main class="guide" id="main">
            <h1>Спортивные новости</h1>
            <div class="meta">
                <p>Видимых карточек: <span id="visible-count">0</span></p>
                <button type="button" id="toggle-descriptions">Скрыть описания</button>
            </div>
            <form class="filters" action="catalog.php" method="get">
                <label>
                    Поиск
                    <input type="search" name="q" maxlength="100" placeholder="Название записи"
                           value="<?= htmlspecialchars($q, ENT_QUOTES, "UTF-8") ?>" />
                </label>
                <label>
                    Вид спорта
                    <select name="sport">
                        <option value="">Все виды спорта</option>
                        <?php foreach ($allowedSports as $itemSport): ?>
                            <option value="<?= htmlspecialchars($itemSport, ENT_QUOTES, "UTF-8") ?>"
                                <?= $sport === $itemSport ? "selected" : "" ?>>
                                <?= htmlspecialchars($itemSport, ENT_QUOTES, "UTF-8") ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Сортировка
                    <select name="sort">
                        <option value="new" <?= $sort === "new" ? "selected" : "" ?>>Сначала новые</option>
                        <option value="old" <?= $sort === "old" ? "selected" : "" ?>>Сначала старые</option>
                        <option value="title" <?= $sort === "title" ? "selected" : "" ?>>По названию</option>
                    </select>
                </label>
                <button type="submit">Найти</button>
            </form>
            <p class="meta" id="search-note">Найдено записей: <?= $newsCount ?>.</p>
            <div class="meta">
                <p>Всего новостей: <?= $newsCount ?></p>
                <p>Средняя длина заголовка: <?= $averageTitleLength ?> символа</p>
            </div>
            <div class="meta">
                <p><strong>Сводка по видам спорта (с учётом фильтров):</strong></p>
                <ul>
                    <?php foreach ($sportCounts as $sportName => $count): ?>
                        <li><?= htmlspecialchars($sportName, ENT_QUOTES, "UTF-8") ?>: <?= (int) $count ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="grid">
                <?php if (empty($news)): ?>
                    <p class="notice">Ничего не найдено.</p>
                <?php else: ?>
                    <?php foreach ($news as $item): ?>
                        <article class="card">
                            <span class="tag">
                                <?= htmlspecialchars($item["sport"], ENT_QUOTES, "UTF-8") ?>
                            </span>
                            <h2>
                                <a href="detail.php?id=<?= (int)$item["id"] ?>">
                                    <?= htmlspecialchars($item["title"], ENT_QUOTES, "UTF-8") ?>
                                </a>
                            </h2>
                            <p class="meta">
                                <time datetime="<?= htmlspecialchars($item["created_at"], ENT_QUOTES, "UTF-8") ?>">
                                    <?= date("d.m.Y", strtotime($item["created_at"])) ?>
                                </time>
                            </p>
                            <p class="card-description">
                                <?= htmlspecialchars($item["content"], ENT_QUOTES, "UTF-8") ?>
                            </p>
                            <a href="detail.php?id=<?= (int)$item["id"] ?>">Подробнее</a>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <nav aria-label="Пагинация">
                <?php if ($totalPages > 0): ?>
                    <?php if ($page > 1): ?>
                        <a href="catalog.php?<?= http_build_query([
                            "q" => $q,
                            "sport" => $sport,
                            "sort" => $sort,
                            "page" => $page - 1
                        ]) ?>">Назад</a>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i === $page): ?>
                            <span aria-current="page"><?= $i ?></span>
                        <?php else: ?>
                            <a href="catalog.php?<?= http_build_query([
                                "q" => $q,
                                "sport" => $sport,
                                "sort" => $sort,
                                "page" => $i
                            ]) ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="catalog.php?<?= http_build_query([
                            "q" => $q,
                            "sport" => $sport,
                            "sort" => $sort,
                            "page" => $page + 1
                        ]) ?>">Вперёд</a>
                    <?php endif; ?>
                <?php endif; ?>
            </nav>
        </main>
        <? include "includes/footer.php" ?>
    </body>
</html>