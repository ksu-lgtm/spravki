-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1:3307
-- Время создания: Дек 08 2026 г., 18:24
-- Версия сервера: 8.0.30
-- Версия PHP: 8.0.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `spravki_db`
--

-- --------------------------------------------------------

--
-- Структура таблицы `certificate_types`
--

CREATE TABLE `certificate_types` (
  `id` int NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text,
  `processing_days` int NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1'
) ;

--
-- Дамп данных таблицы `certificate_types`
--

INSERT INTO `certificate_types` (`id`, `name`, `description`, `processing_days`, `is_active`) VALUES
(1, 'Справка об обучении', 'Подтверждает статус студента', 5, 1),
(2, 'Справка в военкомат', 'Приложение №4', 5, 1),
(3, 'Справка о стипендии', 'Доходы за 3 месяца', 4, 1),
(4, 'Справка в ПФР', 'Для начисления пособия', 4, 0);

-- --------------------------------------------------------

--
-- Структура таблицы `groups`
--

CREATE TABLE `groups` (
  `id` int NOT NULL,
  `name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `groups`
--

INSERT INTO `groups` (`id`, `name`) VALUES
(2, '3ИСИП-1024'),
(1, '4ИСИП-1023');

-- --------------------------------------------------------

--
-- Структура таблицы `requests`
--

CREATE TABLE `requests` (
  `id` int NOT NULL,
  `student_id` int NOT NULL,
  `group_name` varchar(50) NOT NULL DEFAULT '',
  `type_id` int NOT NULL,
  `copies` int NOT NULL,
  `purpose` varchar(255) NOT NULL,
  `status` enum('Новая','В работе','Готова','Выдана','Отклонена') NOT NULL DEFAULT 'Новая',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ;

--
-- Дамп данных таблицы `requests`
--

INSERT INTO `requests` (`id`, `student_id`, `group_name`, `type_id`, `copies`, `purpose`, `status`, `created_at`) VALUES
(1, 1, '', 1, 3, 'Для предоставления в банк (обновлено)', 'Новая', '2026-12-03 12:59:13'),
(2, 2, '', 2, 1, 'Для военкомата', 'Готова', '2026-12-03 12:59:13'),
(3, 1, '', 3, 1, 'Для соцзащиты', 'Выдана', '2026-12-03 12:59:13'),
(4, 2, '', 1, 3, 'По месту работы родителей', 'Готова', '2026-12-03 12:59:13'),
(5, 1, '', 2, 1, 'Ошибочная', 'Отклонена', '2026-12-03 12:59:13'),
(6, 2, '', 4, 1, 'В ПФР', 'Новая', '2026-12-03 12:59:13'),
(7, 1, '', 3, 1, 'пупуп', 'Выдана', '2026-12-08 13:46:01'),
(8, 1, '', 3, 1, '<script>alert(\'XSS\')</script>', 'Новая', '2026-12-08 14:31:40'),
(9, 1, 'ИСИП-1', 1, 1, 'Для банка', 'Готова', '2026-12-07 15:04:34'),
(10, 2, 'ИСИП-2', 2, 1, 'Для военкомата', 'Выдана', '2026-12-06 15:04:34'),
(11, 1, 'ИСИП-3', 3, 2, 'По месту требования', 'Новая', '2026-12-05 15:04:34'),
(12, 2, 'ИСИП-4', 1, 1, 'Для соцзащиты', 'В работе', '2026-12-04 15:04:34'),
(13, 1, 'ОИБАС-1', 2, 1, 'Для банка', 'Выдана', '2026-12-03 15:04:34'),
(14, 2, 'ОИБАС-2', 4, 1, 'В ПФР', 'Отклонена', '2026-12-02 15:04:34'),
(15, 1, 'ОИБАС-3', 1, 3, 'Для военкомата', 'Готова', '2026-12-01 15:04:34'),
(16, 2, 'ИИС-1', 3, 1, 'По месту требования', 'Новая', '2026-11-30 15:04:34'),
(17, 1, 'ИИС-2', 1, 1, 'Для получения стипендии', 'Выдана', '2026-11-29 15:04:34'),
(18, 2, 'ИИС-3', 2, 2, 'Для банка', 'В работе', '2026-11-28 15:04:34'),
(19, 1, 'ИСИП-5', 4, 1, 'В ПФР', 'Новая', '2026-11-27 15:04:34'),
(20, 2, 'ИСИП-6', 1, 1, 'Для военкомата', 'Готова', '2026-11-26 15:04:34'),
(21, 1, 'ИСИП-7', 2, 1, 'Для визы', 'Выдана', '2026-11-25 15:04:34'),
(22, 2, 'ИСИП-8', 3, 2, 'Для соцзащиты', 'Новая', '2026-11-24 15:04:34'),
(23, 1, 'ОИБАС-4', 1, 1, 'Для военкомата', 'Отклонена', '2026-11-23 15:04:34'),
(24, 2, 'ОИБАС-5', 2, 1, 'По месту требования', 'Готова', '2026-11-22 15:04:34'),
(25, 1, 'ОИБАС-6', 3, 1, 'В ПФР', 'В работе', '2026-11-21 15:04:34'),
(26, 2, 'ИИС-4', 1, 3, 'Для банка', 'Выдана', '2026-11-20 15:04:34'),
(27, 1, 'ИИС-5', 4, 1, 'Для стипендии', 'Новая', '2026-11-19 15:04:34'),
(28, 2, 'ИИС-6', 2, 1, 'Для военкомата', 'Готова', '2026-11-18 15:04:34'),
(29, 1, 'ИСИП-9', 1, 1, 'По месту требования', 'Выдана', '2026-11-17 15:04:34'),
(30, 2, 'ИСИП-10', 3, 1, 'Для соцзащиты', 'В работе', '2026-11-16 15:04:34'),
(31, 1, 'ИСИП-11', 4, 1, 'В ПФР', 'Отклонена', '2026-11-15 15:04:34'),
(32, 2, 'ИСИП-12', 1, 2, 'Для банка', 'Новая', '2026-11-14 15:04:34'),
(33, 1, 'ОИБАС-7', 2, 1, 'Для военкомата', 'Готова', '2026-11-13 15:04:34'),
(34, 2, 'ОИБАС-8', 1, 1, 'По месту требования', 'Выдана', '2026-11-12 15:04:34'),
(35, 1, 'ОИБАС-9', 3, 1, 'Для получения стипендии', 'В работе', '2026-11-11 15:04:34'),
(36, 2, 'ОИБАС-10', 1, 1, 'Для визы', 'Новая', '2026-11-10 15:04:34'),
(37, 1, 'ИИС-7', 4, 1, 'В ПФР', 'Готова', '2026-11-09 15:04:34'),
(38, 2, 'ИИС-8', 2, 1, 'Для военкомата', 'Выдана', '2026-11-08 15:04:34'),
(39, 1, 'ИИС-9', 1, 1, 'По месту требования', 'Отклонена', '2026-11-07 15:04:34'),
(40, 2, 'ИИС-10', 3, 2, 'Для соцзащиты', 'Новая', '2026-11-06 15:04:34'),
(41, 1, 'ИСИП-1', 2, 1, 'Для военкомата', 'В работе', '2026-11-05 15:04:34'),
(42, 2, 'ИСИП-2', 1, 1, 'Для банка', 'Готова', '2026-11-04 15:04:34'),
(43, 1, 'ИСИП-3', 4, 1, 'В ПФР', 'Выдана', '2026-11-03 15:04:34'),
(44, 2, 'ИСИП-4', 1, 1, 'По месту требования', 'Новая', '2026-11-02 15:04:34'),
(45, 1, 'ОИБАС-1', 3, 1, 'Для стипендии', 'Готова', '2026-11-01 15:04:34'),
(46, 2, 'ОИБАС-2', 2, 1, 'Для военкомата', 'В работе', '2026-10-31 15:04:34'),
(47, 1, 'ОИБАС-3', 1, 2, 'Для визы', 'Выдана', '2026-10-30 15:04:34'),
(48, 2, 'ИИС-1', 4, 1, 'В ПФР', 'Отклонена', '2026-10-29 15:04:34'),
(49, 1, 'ИИС-2', 1, 1, 'По месту требования', 'Новая', '2026-10-28 15:04:34'),
(50, 2, 'ИИС-3', 3, 1, 'Для соцзащиты', 'Готова', '2026-10-27 15:04:34'),
(51, 1, 'ИСИП-5', 2, 1, 'Для военкомата', 'Выдана', '2026-10-26 15:04:34'),
(52, 2, 'ИСИП-6', 1, 1, 'Для банка', 'В работе', '2026-10-25 15:04:34'),
(53, 1, 'ИСИП-7', 3, 1, 'Для стипендии', 'Новая', '2026-10-24 15:04:34'),
(54, 2, 'ИСИП-8', 4, 1, 'В ПФР', 'Отклонена', '2026-10-23 15:04:34'),
(55, 1, 'ОИБАС-4', 1, 1, 'Для банка', 'Готова', '2026-10-22 15:04:34'),
(56, 2, 'ОИБАС-5', 2, 1, 'Для военкомата', 'Выдана', '2026-10-21 15:04:34'),
(57, 1, 'ИИС-4', 1, 2, 'По месту требования', 'В работе', '2026-10-20 15:04:34'),
(58, 2, 'ИИС-5', 3, 1, 'Для соцзащиты', 'Новая', '2026-10-19 15:04:34');

-- --------------------------------------------------------

--
-- Структура таблицы `status_log`
--

CREATE TABLE `status_log` (
  `id` int NOT NULL,
  `request_id` int NOT NULL,
  `changed_by` int NOT NULL,
  `old_status` varchar(50) NOT NULL,
  `new_status` varchar(50) NOT NULL,
  `changed_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `status_log`
--

INSERT INTO `status_log` (`id`, `request_id`, `changed_by`, `old_status`, `new_status`, `changed_at`) VALUES
(1, 2, 3, 'Новая', 'В работе', '2026-12-03 12:59:13'),
(2, 2, 3, 'В работе', 'Готова', '2026-12-03 12:59:13'),
(3, 3, 3, 'Новая', 'В работе', '2026-12-03 12:59:13'),
(4, 3, 3, 'В работе', 'Готова', '2026-12-03 12:59:13'),
(5, 3, 3, 'Готова', 'Выдана', '2026-12-03 12:59:13'),
(6, 4, 3, 'Новая', 'В работе', '2026-12-03 12:59:13'),
(7, 7, 1, 'Новая', 'Новая', '2026-12-08 13:46:01'),
(8, 7, 3, 'Новая', 'В работе', '2026-12-08 13:48:23'),
(9, 7, 3, 'В работе', 'Готова', '2026-12-08 13:48:36'),
(10, 7, 3, 'Готова', 'Выдана', '2026-12-08 13:49:16'),
(11, 4, 3, 'В работе', 'Готова', '2026-12-08 14:23:12'),
(12, 8, 1, 'Новая', 'Новая', '2026-12-08 14:31:40');

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `group_id` int DEFAULT NULL,
  `role` enum('student','staff','admin') NOT NULL DEFAULT 'student',
  `full_name` varchar(150) NOT NULL,
  `login` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id`, `group_id`, `role`, `full_name`, `login`, `password_hash`) VALUES
(1, 1, 'student', 'Кочеткова Ксения Александровна', 'student1', '$2y$10$9MOD9J/VsLMISSQWIvUqcO9R8.jcHb/5.SpZ0xwjuA9/iqmfMFpti'),
(2, 2, 'student', 'Иванов Иван Иванович', 'student2', '$2y$10$9MOD9J/VsLMISSQWIvUqcO9R8.jcHb/5.SpZ0xwjuA9/iqmfMFpti'),
(3, NULL, 'staff', 'Морозова Елена Сергеевна', 'admin', '$2y$10$9MOD9J/VsLMISSQWIvUqcO9R8.jcHb/5.SpZ0xwjuA9/iqmfMFpti');

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `certificate_types`
--
ALTER TABLE `certificate_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Индексы таблицы `groups`
--
ALTER TABLE `groups`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Индексы таблицы `requests`
--
ALTER TABLE `requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `type_id` (`type_id`);

--
-- Индексы таблицы `status_log`
--
ALTER TABLE `status_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `request_id` (`request_id`),
  ADD KEY `changed_by` (`changed_by`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `login` (`login`),
  ADD KEY `group_id` (`group_id`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `certificate_types`
--
ALTER TABLE `certificate_types`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `groups`
--
ALTER TABLE `groups`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `requests`
--
ALTER TABLE `requests`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `status_log`
--
ALTER TABLE `status_log`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `requests`
--
ALTER TABLE `requests`
  ADD CONSTRAINT `requests_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `requests_ibfk_2` FOREIGN KEY (`type_id`) REFERENCES `certificate_types` (`id`) ON DELETE RESTRICT;

--
-- Ограничения внешнего ключа таблицы `status_log`
--
ALTER TABLE `status_log`
  ADD CONSTRAINT `status_log_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `status_log_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT;

--
-- Ограничения внешнего ключа таблицы `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`) ON DELETE RESTRICT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
