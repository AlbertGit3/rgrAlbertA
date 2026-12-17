-- phpMyAdmin SQL Dump
-- version 5.0.4
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1:3306
-- Время создания: Дек 17 2026 г., 07:10
-- Версия сервера: 8.0.19
-- Версия PHP: 8.0.1

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `variant_02`
--

-- --------------------------------------------------------

--
-- Структура таблицы `contacts`
--

CREATE TABLE `contacts` (
  `id` int UNSIGNED NOT NULL,
  `title` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `details` text COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `contacts`
--

INSERT INTO `contacts` (`id`, `title`, `email`, `details`) VALUES
(1, 'Приёмная колледжа', 'info@college.ru', 'г. Москва, ул. Спортивная, д. 15\nТелефон: +7 (495) 123-45-67\nЧасы работы: пн–пт, 9:00–18:00'),
(2, 'Спортивный клуб', 'sport@college.ru', 'Руководитель клуба: Иванов И.И.\nТелефон: +7 (495) 123-45-68\nКабинет 210, спортивный корпус');

-- --------------------------------------------------------

--
-- Структура таблицы `news`
--

CREATE TABLE `news` (
  `id` int UNSIGNED NOT NULL,
  `title` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` date NOT NULL,
  `sport` enum('Футбол','Волейбол','Шахматы') COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `news`
--

INSERT INTO `news` (`id`, `title`, `content`, `created_at`, `sport`) VALUES
(1, 'Победа сборной колледжа по футболу', 'Команда колледжа одержала победу в товарищеском матче со счётом 3:1. Игроки продемонстрировали отличную тактическую подготовку и командный дух.', '2026-10-18', 'Футбол'),
(2, 'Турнир по волейболу среди групп', 'В спортивном зале прошёл турнир по волейболу. Участие приняли шесть команд. Победители награждены грамотами и кубком.', '2026-10-18', 'Волейбол'),
(3, 'Шахматный турнир памяти чемпиона', 'Состоялся ежегодный шахматный турнир. Участники показали высокий уровень игры. Победитель получил право представлять колледж на городских соревнованиях.', '2026-10-17', 'Шахматы'),
(4, 'Тренировка по футболу на новом поле', 'Футбольная команда провела первую тренировку на обновлённом поле с искусственным покрытием. Тренер отметил улучшение условий для подготовки.', '2026-10-17', 'Футбол'),
(5, 'Открытое занятие по волейболу', 'Преподаватель физической культуры провёл открытое занятие по волейболу. Студенты отработали подачи и приём мяча. Особое внимание уделили командному взаимодействию.', '2026-10-16', 'Волейбол'),
(6, 'Сеанс одновременной игры в шахматы', 'Опытный преподаватель провёл сеанс одновременной игры на десяти досках. Студенты смогли проверить свои силы и получить ценные советы по стратегии.', '2026-10-16', 'Шахматы'),
(7, 'Матч между курсами по футболу', 'В рамках спартакиады колледжа прошёл футбольный матч между командами второго и третьего курсов. Игра завершилась боевой ничьей 2:2.', '2026-10-15', 'Футбол'),
(8, 'Соревнования по волейболу среди девушек', 'Женская сборная колледжа приняла участие в районных соревнованиях по волейболу. Команда показала достойный результат и заняла второе место.', '2026-10-14', 'Волейбол'),
(9, 'Разбор партий шахматного клуба', 'На заседании шахматного клуба участники разобрали несколько сложных партий. В отчёте упоминается строка <strong>это не HTML-разметка</strong> для проверки безопасного вывода.', '2026-10-13', 'Шахматы'),
(10, 'Товарищеский матч по футболу', 'Футбольная команда колледжа провела товарищеский матч с командой соседнего учебного заведения. Встреча завершилась со счётом 1:0 в нашу пользу.', '2026-10-12', 'Футбол'),
(11, 'Пляжный волейбол в колледже', 'На территории колледжа открылась площадка для пляжного волейбола. Студенты уже провели первые тренировочные игры. Площадка доступна для всех желающих.', '2026-10-11', 'Волейбол'),
(12, 'Шахматный блиц-турнир', 'В библиотеке колледжа прошёл блиц-турнир по шахматам. Контроль времени — 5 минут на партию. Победители награждены грамотами.', '2026-10-10', 'Шахматы');

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` int UNSIGNED NOT NULL,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('user','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'Администратор', 'admin@college.ru', '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe1HlCS4bZJ18JuywdBqX7Q8bK2m9Oa1e', 'admin', '2026-12-17 08:42:58'),
(2, 'Студент', 'user@college.ru', '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe1HlCS4bZJ18JuywdBqX7Q8bK2m9Oa1e', 'user', '2026-12-17 08:42:58');

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `news`
--
ALTER TABLE `news`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sport` (`sport`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_email` (`email`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `contacts`
--
ALTER TABLE `contacts`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `news`
--
ALTER TABLE `news`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
