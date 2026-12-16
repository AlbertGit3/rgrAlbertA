<?php

function getNewsCount($news)
{
    return count($news);
}

function getAverageTitleLength($news)
{
    if (count($news) === 0) {
        return 0;
    }

    $totalLength = 0;

    foreach ($news as $item) {
        $totalLength += mb_strlen($item["title"], "UTF-8");
    }

    return round($totalLength / count($news), 2);
}

/**
 * Возвращает количество новостей по каждому виду спорта.
 * Все виды из фиксированного списка присутствуют в результате,
 * даже если новостей по ним нет.
 */
function getNewsCountBySport($news)
{
    $sports = ["Футбол", "Волейбол", "Шахматы"];
    $counts = array_fill_keys($sports, 0);

    foreach ($news as $item) {
        $sport = $item["sport"] ?? "";
        if (isset($counts[$sport])) {
            $counts[$sport]++;
        }
    }

    return $counts;
}