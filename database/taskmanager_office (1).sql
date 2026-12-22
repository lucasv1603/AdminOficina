-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 22-12-2026 a las 20:08:18
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `taskmanager_office`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `board_notes`
--

CREATE TABLE `board_notes` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `content` varchar(600) NOT NULL,
  `color` enum('yellow','pink','blue','green','orange') NOT NULL DEFAULT 'yellow',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `board_notes`
--

INSERT INTO `board_notes` (`id`, `user_id`, `content`, `color`, `created_at`, `updated_at`) VALUES
(1, 1, 'Simulador #5 de avión con problemas de mando', 'blue', '2026-11-20 18:05:29', '2026-11-20 18:05:29');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `mail_schedules`
--

CREATE TABLE `mail_schedules` (
  `kind` enum('opening','closing') NOT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT 0,
  `send_hour` tinyint(3) UNSIGNED NOT NULL DEFAULT 8,
  `window_hours` smallint(5) UNSIGNED NOT NULL DEFAULT 16,
  `last_run_at` datetime DEFAULT NULL,
  `last_status` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `mail_schedules`
--

INSERT INTO `mail_schedules` (`kind`, `enabled`, `send_hour`, `window_hours`, `last_run_at`, `last_status`, `updated_at`) VALUES
('opening', 1, 9, 16, '2026-12-22 09:37:02', '22/12/2026 09:37 · Correo de apertura enviado a 5 destinatarios (1 requiere atención) · últimas 16 h.', '2026-12-22 12:37:17'),
('closing', 1, 20, 10, '2026-12-21 20:37:02', '21/12/2026 20:37 · Correo de cierre: sin cambios en las últimas 10 h; no se envió.', '2026-12-21 23:37:02');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `mail_settings`
--

CREATE TABLE `mail_settings` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT 0,
  `send_hour` tinyint(3) UNSIGNED NOT NULL DEFAULT 18,
  `include_all_users` tinyint(1) NOT NULL DEFAULT 1,
  `extra_recipients` text DEFAULT NULL,
  `last_run_at` datetime DEFAULT NULL,
  `last_status` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `mail_settings`
--

INSERT INTO `mail_settings` (`id`, `enabled`, `send_hour`, `include_all_users`, `extra_recipients`, `last_run_at`, `last_status`, `updated_at`) VALUES
(1, 1, 20, 1, NULL, NULL, '20/11/2026 15:23 · Resumen enviado a 4 destinatarios con 4 tareas (envío manual).', '2026-11-20 18:26:16');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notifications`
--

CREATE TABLE `notifications` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `actor_id` int(10) UNSIGNED DEFAULT NULL,
  `task_id` int(10) UNSIGNED NOT NULL,
  `message` varchar(255) NOT NULL,
  `url` varchar(255) NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `actor_id`, `task_id`, `message`, `url`, `is_read`, `created_at`) VALUES
(1, 1, 3, 1, 'Hay un nuevo comentario en una tarea en la que participas.', '/TaskManagerOffice/public/tareas/ver?id=1', 1, '2026-11-18 16:31:01'),
(2, 4, 3, 1, 'Hay un nuevo comentario en una tarea en la que participas.', '/TaskManagerOffice/public/tareas/ver?id=1', 1, '2026-11-18 16:31:01'),
(3, 1, 3, 1, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=1', 1, '2026-11-18 16:31:27'),
(4, 4, 3, 1, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=1', 1, '2026-11-18 16:31:27'),
(5, 1, 3, 1, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=1', 1, '2026-11-18 16:31:28'),
(6, 4, 3, 1, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=1', 1, '2026-11-18 16:31:28'),
(7, 1, 3, 1, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=1', 1, '2026-11-18 16:35:33'),
(8, 4, 3, 1, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=1', 1, '2026-11-18 16:35:33'),
(9, 1, 3, 1, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=1', 1, '2026-11-18 16:35:35'),
(10, 4, 3, 1, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=1', 1, '2026-11-18 16:35:35'),
(11, 1, 3, 1, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=1', 1, '2026-11-18 16:35:36'),
(12, 4, 3, 1, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=1', 1, '2026-11-18 16:35:36'),
(13, 1, 3, 2, 'Te asignaron una nueva tarea.', '/TaskManagerOffice/public/tareas/ver?id=2', 1, '2026-11-18 16:36:07'),
(14, 1, 3, 2, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=2', 1, '2026-11-18 16:36:12'),
(15, 1, 3, 2, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=2', 1, '2026-11-18 16:36:13'),
(16, 1, 3, 1, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=1', 1, '2026-11-18 16:37:45'),
(17, 4, 3, 1, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=1', 1, '2026-11-18 16:37:45'),
(18, 1, 3, 1, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=1', 1, '2026-11-18 16:37:46'),
(19, 4, 3, 1, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=1', 1, '2026-11-18 16:37:46'),
(20, 1, 3, 2, 'Hay un nuevo comentario en una tarea en la que participas.', '/TaskManagerOffice/public/tareas/ver?id=2', 1, '2026-11-18 16:38:40'),
(21, 3, 1, 3, 'Te asignaron una nueva tarea.', '/TaskManagerOffice/public/tareas/ver?id=3', 1, '2026-11-18 16:40:33'),
(22, 3, 1, 3, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=3', 1, '2026-11-18 16:40:41'),
(23, 1, 3, 3, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=3', 1, '2026-11-18 16:46:22'),
(24, 1, 3, 3, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=3', 1, '2026-11-18 16:49:47'),
(25, 4, 3, 7, 'Te asignaron una nueva tarea.', '/TaskManagerOffice/public/tareas/ver?id=7', 1, '2026-11-18 17:13:01'),
(26, 4, 3, 7, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=7', 1, '2026-11-18 17:13:08'),
(27, 3, 1, 3, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=3', 1, '2026-11-18 17:16:38'),
(28, 4, 3, 7, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=7', 1, '2026-11-18 17:26:47'),
(29, 4, 3, 7, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=7', 1, '2026-11-18 17:26:48'),
(30, 4, 3, 7, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=7', 1, '2026-11-18 18:05:00'),
(31, 4, 3, 7, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=7', 1, '2026-11-18 18:05:00'),
(32, 1, 3, 3, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=3', 1, '2026-11-18 18:05:01'),
(33, 1, 3, 3, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=3', 1, '2026-11-18 18:05:02'),
(34, 1, 3, 3, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=3', 1, '2026-11-18 18:09:52'),
(35, 1, 3, 8, 'Te asignaron una nueva tarea.', '/TaskManagerOffice/public/tareas/ver?id=8', 1, '2026-11-18 18:16:18'),
(36, 4, 3, 8, 'Te asignaron una nueva tarea.', '/TaskManagerOffice/public/tareas/ver?id=8', 1, '2026-11-18 18:16:18'),
(37, 4, 3, 9, 'Te asignaron una nueva tarea.', '/TaskManagerOffice/public/tareas/ver?id=9', 1, '2026-11-18 18:20:55'),
(38, 4, 3, 10, 'Te asignaron una nueva tarea.', '/TaskManagerOffice/public/tareas/ver?id=10', 1, '2026-11-18 18:21:44'),
(39, 4, 1, 3, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=3', 0, '2026-11-20 18:23:10'),
(40, 3, 1, 11, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=11', 1, '2026-11-20 18:23:23'),
(41, 3, 1, 9, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=9', 1, '2026-11-20 18:23:26'),
(42, 4, 1, 9, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=9', 0, '2026-11-20 18:23:26'),
(43, 3, 1, 10, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=10', 1, '2026-11-20 18:23:33'),
(44, 4, 1, 10, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=10', 0, '2026-11-20 18:23:33'),
(45, 3, 1, 8, 'Hay un nuevo comentario en una tarea en la que participas.', '/TaskManagerOffice/public/tareas/ver?id=8', 1, '2026-11-20 19:23:45'),
(46, 4, 1, 8, 'Hay un nuevo comentario en una tarea en la que participas.', '/TaskManagerOffice/public/tareas/ver?id=8', 0, '2026-11-20 19:23:45'),
(47, 3, 1, 8, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=8', 1, '2026-11-20 19:25:44'),
(48, 4, 1, 8, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=8', 0, '2026-11-20 19:25:44'),
(49, 3, 1, 8, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=8', 1, '2026-11-20 19:25:46'),
(50, 4, 1, 8, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=8', 0, '2026-11-20 19:25:46'),
(51, 3, 1, 8, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=8', 1, '2026-11-20 19:25:50'),
(52, 4, 1, 8, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=8', 0, '2026-11-20 19:25:50'),
(53, 3, 1, 13, 'Te asignaron una nueva tarea.', '/TaskManagerOffice/public/tareas/ver?id=13', 1, '2026-11-20 20:05:57'),
(54, 3, 1, 13, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=13', 1, '2026-11-20 20:05:59'),
(55, 4, 3, 14, 'Te asignaron una nueva tarea.', '/TaskManagerOffice/public/tareas/ver?id=14', 0, '2026-11-20 23:17:47'),
(56, 4, 3, 14, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=14', 0, '2026-11-20 23:17:50'),
(57, 3, 1, 7, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=7', 1, '2026-11-21 13:16:03'),
(58, 4, 1, 7, 'El estado de una tarea en la que participas cambió.', '/TaskManagerOffice/public/tareas/ver?id=7', 0, '2026-11-21 13:16:03'),
(59, 4, 1, 15, 'Te asignaron una nueva tarea.', '/TaskManagerOffice/public/tareas/ver?id=15', 0, '2026-11-21 13:17:47'),
(60, 3, 1, 15, 'Te asignaron una nueva tarea.', '/TaskManagerOffice/public/tareas/ver?id=15', 1, '2026-11-21 13:17:47'),
(61, 3, 1, 16, 'Te asignaron una nueva tarea.', '/AdminOficina/public/tareas/ver?id=16', 1, '2026-11-21 14:00:31'),
(62, 1, 3, 16, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=16', 1, '2026-11-21 14:03:27'),
(63, 1, 3, 16, 'Se adjuntó un archivo en una tarea en la que participas.', '/AdminOficina/public/tareas/ver?id=16#adjuntos', 1, '2026-11-21 14:58:06'),
(64, 1, 3, 16, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=16', 1, '2026-11-21 14:58:25'),
(65, 3, 1, 8, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=8', 1, '2026-11-21 21:00:20'),
(66, 4, 1, 8, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=8', 0, '2026-11-21 21:00:20'),
(67, 3, 1, 8, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=8', 1, '2026-11-21 21:04:46'),
(68, 4, 1, 8, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=8', 0, '2026-11-21 21:04:46'),
(69, 3, 1, 8, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=8', 1, '2026-11-21 21:05:02'),
(70, 4, 1, 8, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=8', 0, '2026-11-21 21:05:02'),
(71, 4, 1, 1, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=1', 0, '2026-11-21 21:05:22'),
(72, 4, 1, 1, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=1', 0, '2026-11-21 21:06:27'),
(73, 3, 1, 8, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=8', 1, '2026-11-21 21:17:22'),
(74, 4, 1, 8, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=8', 0, '2026-11-21 21:17:22'),
(75, 4, 1, 1, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=1', 0, '2026-11-21 21:17:35'),
(76, 4, 1, 1, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=1', 0, '2026-11-21 21:17:43'),
(77, 4, 1, 17, 'Te asignaron una nueva tarea.', '/AdminOficina/public/tareas/ver?id=17', 0, '2026-11-22 14:58:28'),
(78, 4, 1, 18, 'Te asignaron una nueva tarea.', '/AdminOficina/public/tareas/ver?id=18', 0, '2026-11-22 22:12:55'),
(79, 3, 1, 18, 'Te asignaron a una tarea.', '/AdminOficina/public/tareas/ver?id=18', 1, '2026-11-22 22:13:06'),
(80, 1, 3, 15, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=15', 1, '2026-11-24 12:45:24'),
(81, 4, 3, 15, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=15', 0, '2026-11-24 12:45:24'),
(82, 1, 3, 15, 'Se adjuntó un archivo en una tarea en la que participas.', '/AdminOficina/public/tareas/ver?id=15#adjuntos', 1, '2026-11-24 13:26:31'),
(83, 1, 3, 15, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=15', 0, '2026-11-24 21:31:28'),
(84, 1, 3, 18, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=18', 0, '2026-11-25 12:22:59'),
(85, 4, 3, 18, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=18', 0, '2026-11-25 12:22:59'),
(86, 1, 3, 24, 'Te asignaron una nueva tarea.', '/AdminOficina/public/tareas/ver?id=24', 0, '2026-11-25 19:31:28'),
(87, 1, 3, 24, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=24', 0, '2026-11-25 19:31:30'),
(88, 1, 3, 24, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=24', 0, '2026-11-26 15:48:42'),
(89, 6, 3, 18, 'Te asignaron a una tarea.', '/AdminOficina/public/tareas/ver?id=18', 0, '2026-11-26 20:34:04'),
(90, 1, 3, 17, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=17', 0, '2026-11-28 13:32:13'),
(91, 4, 3, 17, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=17', 0, '2026-11-28 13:32:13'),
(92, 1, 3, 18, 'Hay un nuevo comentario en una tarea en la que participas.', '/AdminOficina/public/tareas/ver?id=18', 0, '2026-11-28 22:14:44'),
(93, 6, 3, 18, 'Hay un nuevo comentario en una tarea en la que participas.', '/AdminOficina/public/tareas/ver?id=18', 0, '2026-11-28 22:14:44'),
(94, 1, 3, 18, 'Hay un nuevo comentario en una tarea en la que participas.', '/AdminOficina/public/tareas/ver?id=18', 0, '2026-12-01 17:49:30'),
(95, 6, 3, 18, 'Hay un nuevo comentario en una tarea en la que participas.', '/AdminOficina/public/tareas/ver?id=18', 0, '2026-12-01 17:49:30'),
(96, 1, 3, 18, 'Hay un nuevo comentario en una tarea en la que participas.', '/AdminOficina/public/tareas/ver?id=18', 0, '2026-12-01 18:24:04'),
(97, 6, 3, 18, 'Hay un nuevo comentario en una tarea en la que participas.', '/AdminOficina/public/tareas/ver?id=18', 0, '2026-12-01 18:24:04'),
(98, 1, 3, 18, 'Hay un nuevo comentario en una tarea en la que participas.', '/AdminOficina/public/tareas/ver?id=18', 0, '2026-12-03 12:24:15'),
(99, 6, 3, 18, 'Hay un nuevo comentario en una tarea en la que participas.', '/AdminOficina/public/tareas/ver?id=18', 0, '2026-12-03 12:24:15'),
(100, 1, 3, 18, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=18', 0, '2026-12-03 12:24:25'),
(101, 6, 3, 18, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=18', 0, '2026-12-03 12:24:25'),
(102, 4, 3, 30, 'Te asignaron una nueva tarea.', '/AdminOficina/public/tareas/ver?id=30', 0, '2026-12-03 15:09:44'),
(103, 1, 3, 8, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=8', 0, '2026-12-03 19:27:59'),
(104, 4, 3, 8, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=8', 0, '2026-12-03 19:27:59'),
(105, 4, 3, 32, 'Te asignaron una nueva tarea.', '/AdminOficina/public/tareas/ver?id=32', 0, '2026-12-03 20:04:43'),
(106, 4, 3, 32, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=32', 0, '2026-12-03 20:05:45'),
(107, 4, 3, 32, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=32', 0, '2026-12-05 18:37:38'),
(108, 4, 3, 30, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=30', 0, '2026-12-05 18:57:42'),
(109, 4, 3, 30, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=30', 0, '2026-12-07 13:39:09'),
(110, 1, 3, 33, 'Te asignaron una nueva tarea.', '/AdminOficina/public/tareas/ver?id=33', 0, '2026-12-07 13:40:26'),
(111, 4, 3, 33, 'Te asignaron una nueva tarea.', '/AdminOficina/public/tareas/ver?id=33', 0, '2026-12-07 13:40:26'),
(112, 1, 3, 34, 'Te asignaron una nueva tarea.', '/AdminOficina/public/tareas/ver?id=34', 0, '2026-12-07 13:44:36'),
(113, 4, 3, 34, 'Te asignaron una nueva tarea.', '/AdminOficina/public/tareas/ver?id=34', 0, '2026-12-07 13:44:36'),
(114, 4, 3, 35, 'Te asignaron una nueva tarea.', '/AdminOficina/public/tareas/ver?id=35', 0, '2026-12-08 16:57:49'),
(115, 1, 3, 33, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=33', 0, '2026-12-11 18:31:42'),
(116, 4, 3, 33, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=33', 0, '2026-12-11 18:31:42'),
(117, 1, 3, 34, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=34', 0, '2026-12-11 23:08:54'),
(118, 4, 3, 34, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=34', 0, '2026-12-11 23:08:54'),
(119, 4, 3, 35, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=35', 0, '2026-12-12 15:02:42'),
(120, 1, 3, 34, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=34', 0, '2026-12-12 19:41:23'),
(121, 4, 3, 34, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=34', 0, '2026-12-12 19:41:23'),
(122, 4, 3, 39, 'Te asignaron una nueva tarea.', '/AdminOficina/public/tareas/ver?id=39', 0, '2026-12-16 17:41:51'),
(123, 4, 3, 39, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=39', 0, '2026-12-18 22:51:03'),
(124, 4, 3, 39, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=39', 0, '2026-12-19 18:02:15'),
(125, 1, 3, 40, 'Te asignaron una nueva tarea.', '/AdminOficina/public/tareas/ver?id=40', 0, '2026-12-20 14:17:25'),
(126, 1, 3, 40, 'El estado de una tarea en la que participas cambió.', '/AdminOficina/public/tareas/ver?id=40', 0, '2026-12-22 14:16:30');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tasks`
--

CREATE TABLE `tasks` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(180) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('pending','in_progress','completed') NOT NULL DEFAULT 'pending',
  `priority` enum('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `created_by` int(10) UNSIGNED NOT NULL,
  `due_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tasks`
--

INSERT INTO `tasks` (`id`, `title`, `description`, `status`, `priority`, `created_by`, `due_date`, `created_at`, `updated_at`) VALUES
(1, 'Instalar SAP en equipo de Constanza AE', 'Instalación de SAP en equipo', 'completed', 'high', 1, '2026-11-19', '2026-11-18 15:53:54', '2026-11-21 21:17:43'),
(2, 'Reparar brazaletes de AE', 'Reparación de brazaletes', 'completed', 'medium', 3, '2026-11-18', '2026-11-18 16:36:06', '2026-11-18 16:36:13'),
(3, 'Capacitación Teatro 19-11', 'Capacitación de teatro a las 15:30', 'completed', 'high', 1, '2026-11-19', '2026-11-18 16:40:33', '2026-11-20 18:23:10'),
(6, 'Cargar logo DR.Simi', 'Cargar logo de Dr. Simi en pantallas ground de AE', 'completed', 'medium', 3, '2026-11-19', '2026-11-18 17:08:26', '2026-11-18 17:17:02'),
(7, 'Evento Dr. Simi 21-11', 'Asistir en evento de Dr. Simi el día 21 de Nov. a las 8 AM', 'completed', 'high', 3, '2026-11-21', '2026-11-18 17:13:01', '2026-11-21 13:16:03'),
(8, 'Retirar pantalla de Valentina Maturana', 'Retirar pantalla de Valentina Maturana (pendiente de confirmación)', 'completed', 'low', 3, '2026-12-01', '2026-11-18 18:16:18', '2026-12-03 19:27:59'),
(9, 'Apoyo en teatro AM 19-11', 'Apoyo en teatro durante el jueves 19, de 10:30 a 11:30 (Micrófono, luces y proyección)', 'completed', 'high', 3, '2026-11-19', '2026-11-18 18:20:55', '2026-11-20 18:23:26'),
(10, 'Apoyo en teatro PM 20-11', 'Apoyo en teatro durante el viernes 20 de 10:30 a 11:30 (Micrófono, luces y proyección)', 'completed', 'high', 3, '2026-11-20', '2026-11-18 18:21:44', '2026-11-20 18:23:33'),
(11, 'Cambiar huincha de LUN 20-11', 'Cambiar huincha de LUN con mensaje \"Bienvenidos a la inauguración de Dr. Simi\" durante el cierre del viernes 20-11', 'completed', 'high', 3, '2026-11-20', '2026-11-18 18:23:45', '2026-11-20 23:17:11'),
(13, 'Revisar relación de confianza (PC de Videojuegos)', 'Ingresar nuevamente al dominio un equipo de Videojuegos', 'completed', 'medium', 1, '2026-11-20', '2026-11-20 20:05:57', '2026-11-20 20:05:59'),
(14, 'Realizar pruebas de audio con parlante', 'Realizar pruebas de audio con parlante para el evento de Dr. Simi del día 21', 'completed', 'high', 3, '2026-11-20', '2026-11-20 23:17:47', '2026-11-20 23:17:50'),
(15, 'Apoyo en teatro 24-11', 'Apoyar en teatro el día 24 de Noviembre para evento de Chilexpress de 13 a 18', 'completed', 'high', 1, '2026-11-24', '2026-11-21 13:17:47', '2026-11-24 21:31:28'),
(16, 'Cambio de pantallas 21-11', 'Cambio de pantallas solicitado por Constanza de Contenido', 'completed', 'high', 1, '2026-11-21', '2026-11-21 14:00:31', '2026-11-21 14:58:25'),
(17, 'Viernes 27 fiesta de Navidad', 'Apoyo en teatro para el viernes 27 de Noviembre a las 17:00 hrs (micrófono y música de navidad)', 'completed', 'high', 1, '2026-11-27', '2026-11-22 14:58:28', '2026-11-28 13:32:13'),
(18, 'Realizar revisión de pantalla 4 de Asesor Financiero', 'Pantalla 4 de Asesor no transmite señal', 'completed', 'high', 1, '2026-12-02', '2026-11-22 22:12:54', '2026-12-03 12:24:25'),
(19, 'Revisión de lector de brazaletes', 'Marisel hace entrega de un lector de brazaletes en mal estado', 'completed', 'medium', 3, '2026-11-24', '2026-11-24 13:34:17', '2026-11-24 13:34:49'),
(20, 'Soldar cable micrófono 2 Audiomusica', 'El cable de micrófono 2 de Audiomusica se encuentra con saturación debido a un cable cortado', 'completed', 'high', 3, '2026-11-24', '2026-11-24 16:48:06', '2026-11-24 20:13:32'),
(21, 'Cambio cuerda de Guitarra (Audiomusica)', NULL, 'completed', 'medium', 3, '2026-11-24', '2026-11-24 20:15:12', '2026-11-24 20:15:18'),
(22, 'Actualizar Forticlient VPN', 'Realizar actualización generalizada del cliente de Fortinet para todo el parque', 'in_progress', 'high', 3, '2026-12-31', '2026-11-25 12:23:39', '2026-12-05 18:37:50'),
(23, 'Capacitación 3-12', 'Se solicita teatro para capacitación el día 3 de Diciembre de 15:30 a 17:30', 'completed', 'medium', 3, '2026-12-03', '2026-11-25 14:20:23', '2026-12-05 18:37:39'),
(24, 'Revisión de dispositivo Newo', 'Revisar dispositivo Newo para pedidos de al paso', 'completed', 'medium', 3, '2026-11-26', '2026-11-25 19:31:28', '2026-11-26 15:48:42'),
(26, 'Realizar revisión de guitarra AudioMusica', NULL, 'completed', 'high', 3, '2026-11-30', '2026-11-30 18:18:05', '2026-12-01 12:44:17'),
(27, 'Cargar pantallas ground con logo ITAU', NULL, 'completed', 'high', 3, '2026-11-30', '2026-11-30 19:01:44', '2026-12-01 12:44:26'),
(28, 'Cargar pantallas de diciembre', NULL, 'completed', 'high', 3, '2026-11-30', '2026-11-30 19:02:10', '2026-12-01 12:44:23'),
(29, 'Cambiar huincha LUN 03-12', 'Cambiar mensaje de huincha LUN \"Celebración día del Voluntariado Fundación ITAU\"', 'completed', 'high', 3, '2026-12-03', '2026-12-03 15:05:48', '2026-12-05 18:37:35'),
(30, 'Apoyo en teatro 04-12', 'Apoyar con micrófono y música ambiente. 17:00', 'completed', 'high', 3, '2026-12-04', '2026-12-03 15:09:44', '2026-12-07 13:39:09'),
(31, 'Entregar teclado y mouse a Fran Ojeda', 'Teclado y mouse de Valentina Maturana', 'completed', 'medium', 3, '2026-12-03', '2026-12-03 19:28:33', '2026-12-03 20:25:21'),
(32, 'Realizar respaldo equipo Valentina Maturana', NULL, 'completed', 'medium', 3, '2026-12-03', '2026-12-03 20:04:43', '2026-12-05 18:37:38'),
(33, 'Evento Jueves 10/12', 'Apoyar con graficas en pantallas de aeropuerto con el logo de la empresa. Cambio de huincha de LUN, teatro y micrófono de plaza', 'completed', 'high', 3, '2026-12-10', '2026-12-07 13:40:26', '2026-12-11 18:31:42'),
(34, 'Evento sábado 12/12', 'Cargar logo de empresa en pantallas de aeropuerto. Cambiar huincha LUN: \"Bienvenidos a la Navidad Icafal\". Habilitación de teatro para entrega de regalos.', 'completed', 'high', 3, '2026-12-12', '2026-12-07 13:44:36', '2026-12-12 19:41:23'),
(35, 'Realizar revisión equipo de BK', 'Presunto daño del disco duro en equipo de BK', 'completed', 'high', 3, '2026-12-09', '2026-12-08 16:57:49', '2026-12-12 15:02:42'),
(36, 'Viernes 11/12 evento de navidad', 'Apoyar con evento de navidad el 11/12', 'completed', 'high', 3, '2026-12-11', '2026-12-08 16:58:35', '2026-12-11 23:08:51'),
(37, 'Crear manuales del trabajo', NULL, 'pending', 'medium', 3, '2026-12-31', '2026-12-13 19:33:21', '2026-12-13 19:33:21'),
(38, 'Evento navidad Cardif', 'Viernes 18 a las 15.00\r\n- Poner logo en pantallas AE\r\n- Huincha LUN \"Navidad CARDIF\"', 'completed', 'high', 3, '2026-12-18', '2026-12-16 17:41:04', '2026-12-19 18:02:14'),
(39, 'Evento Navidad UDD', 'Sábado 19 a las 9.00\r\n- Poner logo en pantallas AE\r\n- Huincha LUN \"Navidad UDD\"', 'completed', 'high', 3, '2026-12-19', '2026-12-16 17:41:51', '2026-12-19 18:02:15'),
(40, 'Pedir soporte de Getnet', 'Pedir soporte para la getnet 12 de PDV', 'in_progress', 'medium', 3, '2026-12-23', '2026-12-20 14:17:25', '2026-12-22 14:16:30'),
(41, 'Reparar guitarra', 'Guitarra con cuerda mala', 'completed', 'high', 3, '2026-12-22', '2026-12-22 14:16:51', '2026-12-22 14:37:31');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `task_assignees`
--

CREATE TABLE `task_assignees` (
  `task_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `assigned_by` int(10) UNSIGNED NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `task_assignees`
--

INSERT INTO `task_assignees` (`task_id`, `user_id`, `assigned_by`, `assigned_at`) VALUES
(1, 4, 3, '2026-11-18 16:31:10'),
(2, 1, 3, '2026-11-18 16:38:53'),
(3, 4, 4, '2026-11-18 18:31:18'),
(6, 3, 3, '2026-11-18 17:08:26'),
(7, 4, 3, '2026-11-18 18:15:46'),
(8, 1, 1, '2026-11-22 13:16:48'),
(8, 3, 1, '2026-11-22 13:16:48'),
(8, 4, 1, '2026-11-22 13:16:48'),
(9, 3, 3, '2026-11-18 18:20:55'),
(9, 4, 3, '2026-11-18 18:20:55'),
(10, 3, 3, '2026-11-18 18:21:44'),
(10, 4, 3, '2026-11-18 18:21:44'),
(11, 3, 3, '2026-11-18 18:23:45'),
(13, 3, 1, '2026-11-20 20:05:57'),
(14, 4, 3, '2026-11-20 23:17:47'),
(15, 3, 3, '2026-11-24 13:02:34'),
(16, 3, 1, '2026-11-21 14:00:31'),
(17, 4, 1, '2026-11-22 14:58:28'),
(18, 6, 3, '2026-12-03 12:24:21'),
(19, 3, 3, '2026-11-24 13:34:45'),
(20, 3, 3, '2026-11-24 16:48:11'),
(21, 3, 3, '2026-11-24 20:15:12'),
(22, 3, 3, '2026-12-05 18:37:50'),
(24, 1, 3, '2026-11-26 12:39:05'),
(26, 3, 3, '2026-11-30 18:18:05'),
(27, 3, 3, '2026-11-30 19:01:44'),
(28, 3, 3, '2026-11-30 19:02:10'),
(29, 3, 3, '2026-12-03 15:07:57'),
(30, 3, 3, '2026-12-03 20:00:00'),
(30, 4, 3, '2026-12-03 20:00:00'),
(31, 3, 3, '2026-12-03 20:08:11'),
(32, 4, 3, '2026-12-03 20:04:43'),
(33, 1, 3, '2026-12-07 13:40:26'),
(33, 3, 3, '2026-12-07 13:40:26'),
(33, 4, 3, '2026-12-07 13:40:26'),
(34, 1, 3, '2026-12-07 13:44:36'),
(34, 3, 3, '2026-12-07 13:44:36'),
(34, 4, 3, '2026-12-07 13:44:36'),
(35, 4, 3, '2026-12-08 16:57:49'),
(36, 3, 3, '2026-12-08 16:58:35'),
(37, 3, 3, '2026-12-13 19:33:21'),
(38, 3, 3, '2026-12-16 17:41:04'),
(39, 3, 3, '2026-12-18 17:17:48'),
(39, 4, 3, '2026-12-18 17:17:48'),
(40, 1, 3, '2026-12-20 14:17:25'),
(41, 3, 3, '2026-12-22 14:16:51');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `task_attachments`
--

CREATE TABLE `task_attachments` (
  `id` int(10) UNSIGNED NOT NULL,
  `task_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `stored_name` char(40) NOT NULL,
  `size_bytes` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `task_attachments`
--

INSERT INTO `task_attachments` (`id`, `task_id`, `user_id`, `original_name`, `stored_name`, `size_bytes`, `created_at`) VALUES
(1, 16, 3, 'WhatsApp Image 2026-11-21 at 11.19.01.jpeg', 'c54356a5fe1a7c0b04b2ea4cf5f59489c9ad0497', 108430, '2026-11-21 14:58:06'),
(2, 16, 3, 'WhatsApp Image 2026-11-21 at 11.24.39.jpeg', '3f76ac7f02f760f32081afaa3ebc1c572e4184f4', 95189, '2026-11-21 14:58:06'),
(3, 16, 3, 'WhatsApp Image 2026-11-21 at 11.38.04.jpeg', '2930f10314670c56001004c63a0c85ea283c2321', 146399, '2026-11-21 14:58:06'),
(4, 16, 3, 'WhatsApp Image 2026-11-21 at 11.43.25.jpeg', 'e53c519d0c32630a2467ecf08e7881df0de4ee5c', 132363, '2026-11-21 14:58:06'),
(5, 16, 3, 'WhatsApp Image 2026-11-21 at 11.54.55.jpeg', '524c0d25fc3b84f4fcc2e39e7d7eca0e3d9a1c0e', 108046, '2026-11-21 14:58:06'),
(6, 15, 3, 'Formulario Chilexpress 24 nov.pdf', '0eda9308f2fd0a34caf55ec07b060e23a215af1e', 1276378, '2026-11-24 13:26:31');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `task_comments`
--

CREATE TABLE `task_comments` (
  `id` int(10) UNSIGNED NOT NULL,
  `task_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `comment` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `task_comments`
--

INSERT INTO `task_comments` (`id`, `task_id`, `user_id`, `comment`, `created_at`) VALUES
(1, 1, 3, 'Se pospone hasta el 19', '2026-11-18 16:31:01'),
(2, 2, 3, 'Se entregan brazaletes a Marisel', '2026-11-18 16:38:40'),
(3, 8, 1, 'ok', '2026-11-20 19:23:45'),
(4, 19, 3, 'Lector de brazaletes en buen estado, se prueba dentro de dinámicas.', '2026-11-24 13:34:42'),
(5, 20, 3, 'Micrófono soldado', '2026-11-24 20:13:23'),
(6, 18, 3, 'Se concluye que el equipo fue dañado en el apartado eléctrico', '2026-11-28 22:14:44'),
(7, 18, 3, 'Se retira pantalla para enviar a reparación', '2026-12-01 17:49:30'),
(8, 18, 3, 'Se envía a reparación', '2026-12-01 18:24:04'),
(9, 18, 3, 'Se instala pantalla el día 02-12', '2026-12-03 12:24:15');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `task_deletions`
--

CREATE TABLE `task_deletions` (
  `id` int(10) UNSIGNED NOT NULL,
  `task_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(180) NOT NULL,
  `deleted_by` int(10) UNSIGNED NOT NULL,
  `deleted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `task_deletions`
--

INSERT INTO `task_deletions` (`id`, `task_id`, `title`, `deleted_by`, `deleted_at`) VALUES
(1, 12, 'Arreglar celular de toyota', 1, '2026-11-21 14:10:00'),
(2, 25, 'Evento McDonalds 02-12', 3, '2026-11-30 12:50:00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `task_history`
--

CREATE TABLE `task_history` (
  `id` int(10) UNSIGNED NOT NULL,
  `task_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `action` varchar(60) NOT NULL,
  `old_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `task_history`
--

INSERT INTO `task_history` (`id`, `task_id`, `user_id`, `action`, `old_value`, `new_value`, `created_at`) VALUES
(1, 1, 1, 'created', NULL, 'pending', '2026-11-18 15:53:54'),
(2, 1, 1, 'status_changed', 'pending', 'in_progress', '2026-11-18 15:53:56'),
(3, 1, 1, 'status_changed', 'in_progress', 'pending', '2026-11-18 15:54:01'),
(4, 1, 1, 'status_changed', 'pending', 'in_progress', '2026-11-18 15:54:03'),
(5, 1, 1, 'status_changed', 'in_progress', 'completed', '2026-11-18 15:54:11'),
(6, 1, 1, 'status_changed', 'completed', 'in_progress', '2026-11-18 15:54:15'),
(7, 1, 3, 'status_changed', 'in_progress', 'pending', '2026-11-18 15:54:43'),
(8, 1, 3, 'status_changed', 'pending', 'in_progress', '2026-11-18 15:54:43'),
(9, 1, 3, 'status_changed', 'in_progress', 'completed', '2026-11-18 15:54:46'),
(10, 1, 3, 'status_changed', 'completed', 'in_progress', '2026-11-18 15:54:48'),
(11, 1, 3, 'status_changed', 'in_progress', 'completed', '2026-11-18 15:54:49'),
(12, 1, 3, 'status_changed', 'completed', 'in_progress', '2026-11-18 15:54:51'),
(13, 1, 3, 'comment_added', NULL, 'Se agregó un comentario.', '2026-11-18 16:31:01'),
(14, 1, 3, 'field_changed', 'Vencimiento: 2026-11-18', 'Vencimiento: 2026-11-19', '2026-11-18 16:31:10'),
(15, 1, 3, 'status_changed', 'in_progress', 'pending', '2026-11-18 16:31:27'),
(16, 1, 3, 'status_changed', 'pending', 'in_progress', '2026-11-18 16:31:28'),
(17, 1, 3, 'status_changed', 'in_progress', 'pending', '2026-11-18 16:35:33'),
(18, 1, 3, 'status_changed', 'pending', 'in_progress', '2026-11-18 16:35:35'),
(19, 1, 3, 'status_changed', 'in_progress', 'completed', '2026-11-18 16:35:36'),
(20, 2, 3, 'created', NULL, 'pending', '2026-11-18 16:36:06'),
(21, 2, 3, 'status_changed', 'pending', 'in_progress', '2026-11-18 16:36:12'),
(22, 2, 3, 'status_changed', 'in_progress', 'completed', '2026-11-18 16:36:13'),
(23, 1, 3, 'status_changed', 'completed', 'pending', '2026-11-18 16:37:45'),
(24, 1, 3, 'status_changed', 'pending', 'completed', '2026-11-18 16:37:46'),
(25, 2, 3, 'comment_added', NULL, 'Se agregó un comentario.', '2026-11-18 16:38:40'),
(26, 3, 1, 'created', NULL, 'pending', '2026-11-18 16:40:33'),
(27, 3, 1, 'status_changed', 'pending', 'in_progress', '2026-11-18 16:40:41'),
(29, 3, 3, 'status_changed', 'in_progress', 'completed', '2026-11-18 16:46:22'),
(31, 3, 3, 'status_changed', 'completed', 'in_progress', '2026-11-18 16:49:47'),
(34, 6, 3, 'created', NULL, 'pending', '2026-11-18 17:08:26'),
(35, 6, 3, 'status_changed', 'pending', 'in_progress', '2026-11-18 17:10:14'),
(36, 7, 3, 'created', NULL, 'pending', '2026-11-18 17:13:01'),
(37, 7, 3, 'status_changed', 'pending', 'in_progress', '2026-11-18 17:13:08'),
(38, 7, 3, 'field_changed', 'Título: Evento Dr. Simi 21-11', 'Título: Evento Dr. Simi 02-12', '2026-11-18 17:16:20'),
(39, 7, 3, 'field_changed', 'Descripción: Asistir en evento de Dr. Simi Sábado 21 a las 8', 'Descripción: Asistir en evento de Dr. Simi a las 8', '2026-11-18 17:16:20'),
(40, 3, 1, 'status_changed', 'in_progress', 'completed', '2026-11-18 17:16:38'),
(41, 6, 3, 'status_changed', 'in_progress', 'completed', '2026-11-18 17:17:02'),
(42, 7, 3, 'status_changed', 'in_progress', 'pending', '2026-11-18 17:26:47'),
(43, 7, 3, 'status_changed', 'pending', 'in_progress', '2026-11-18 17:26:48'),
(44, 7, 3, 'status_changed', 'in_progress', 'pending', '2026-11-18 18:05:00'),
(45, 7, 3, 'status_changed', 'pending', 'in_progress', '2026-11-18 18:05:00'),
(46, 3, 3, 'status_changed', 'completed', 'pending', '2026-11-18 18:05:01'),
(47, 3, 3, 'status_changed', 'pending', 'completed', '2026-11-18 18:05:02'),
(48, 3, 3, 'status_changed', 'completed', 'in_progress', '2026-11-18 18:09:52'),
(49, 3, 3, 'field_changed', 'Título: Capacitación Teatro 18-11', 'Título: Capacitación Teatro 19-11', '2026-11-18 18:10:03'),
(50, 3, 3, 'field_changed', 'Vencimiento: 2026-11-18', 'Vencimiento: 2026-11-19', '2026-11-18 18:10:03'),
(51, 7, 3, 'field_changed', 'Título: Evento Dr. Simi 02-12', 'Título: Evento Dr. Simi 21-11', '2026-11-18 18:15:46'),
(52, 7, 3, 'field_changed', 'Descripción: Asistir en evento de Dr. Simi a las 8', 'Descripción: Asistir en evento de Dr. Simi el día 21 de Nov. a las 8 AM', '2026-11-18 18:15:46'),
(53, 8, 3, 'created', NULL, 'pending', '2026-11-18 18:16:18'),
(54, 9, 3, 'created', NULL, 'pending', '2026-11-18 18:20:55'),
(55, 10, 3, 'created', NULL, 'pending', '2026-11-18 18:21:44'),
(56, 11, 3, 'created', NULL, 'pending', '2026-11-18 18:23:45'),
(57, 3, 4, 'assignees_changed', '3', '4', '2026-11-18 18:31:18'),
(58, 3, 1, 'status_changed', 'in_progress', 'completed', '2026-11-20 18:23:10'),
(59, 11, 1, 'status_changed', 'pending', 'in_progress', '2026-11-20 18:23:23'),
(60, 9, 1, 'status_changed', 'pending', 'completed', '2026-11-20 18:23:26'),
(61, 10, 1, 'status_changed', 'pending', 'completed', '2026-11-20 18:23:33'),
(64, 8, 1, 'comment_added', NULL, 'Se agregó un comentario.', '2026-11-20 19:23:45'),
(65, 8, 1, 'status_changed', 'pending', 'in_progress', '2026-11-20 19:25:44'),
(66, 8, 1, 'status_changed', 'in_progress', 'completed', '2026-11-20 19:25:46'),
(67, 8, 1, 'status_changed', 'completed', 'pending', '2026-11-20 19:25:50'),
(68, 13, 1, 'created', NULL, 'pending', '2026-11-20 20:05:57'),
(69, 13, 1, 'status_changed', 'pending', 'completed', '2026-11-20 20:05:59'),
(70, 11, 3, 'status_changed', 'in_progress', 'completed', '2026-11-20 23:17:11'),
(71, 14, 3, 'created', NULL, 'pending', '2026-11-20 23:17:47'),
(72, 14, 3, 'status_changed', 'pending', 'completed', '2026-11-20 23:17:50'),
(73, 7, 1, 'status_changed', 'in_progress', 'completed', '2026-11-21 13:16:03'),
(74, 15, 1, 'created', NULL, 'pending', '2026-11-21 13:17:47'),
(75, 16, 1, 'created', NULL, 'pending', '2026-11-21 14:00:31'),
(76, 16, 3, 'status_changed', 'pending', 'in_progress', '2026-11-21 14:03:27'),
(77, 16, 3, 'attachment_added', NULL, 'WhatsApp Image 2026-11-21 at 11.19.01.jpeg', '2026-11-21 14:58:06'),
(78, 16, 3, 'attachment_added', NULL, 'WhatsApp Image 2026-11-21 at 11.24.39.jpeg', '2026-11-21 14:58:06'),
(79, 16, 3, 'attachment_added', NULL, 'WhatsApp Image 2026-11-21 at 11.38.04.jpeg', '2026-11-21 14:58:06'),
(80, 16, 3, 'attachment_added', NULL, 'WhatsApp Image 2026-11-21 at 11.43.25.jpeg', '2026-11-21 14:58:06'),
(81, 16, 3, 'attachment_added', NULL, 'WhatsApp Image 2026-11-21 at 11.54.55.jpeg', '2026-11-21 14:58:06'),
(82, 16, 3, 'status_changed', 'in_progress', 'completed', '2026-11-21 14:58:25'),
(83, 8, 1, 'status_changed', 'pending', 'in_progress', '2026-11-21 21:00:20'),
(84, 8, 1, 'status_changed', 'in_progress', 'completed', '2026-11-21 21:04:46'),
(85, 8, 1, 'status_changed', 'completed', 'in_progress', '2026-11-21 21:05:02'),
(86, 1, 1, 'status_changed', 'completed', 'in_progress', '2026-11-21 21:05:22'),
(87, 1, 1, 'status_changed', 'in_progress', 'completed', '2026-11-21 21:06:27'),
(88, 8, 1, 'status_changed', 'in_progress', 'pending', '2026-11-21 21:17:22'),
(89, 1, 1, 'status_changed', 'completed', 'pending', '2026-11-21 21:17:35'),
(90, 1, 1, 'status_changed', 'pending', 'completed', '2026-11-21 21:17:43'),
(91, 8, 1, 'field_changed', 'Vencimiento: 2026-11-18', 'Vencimiento: 2026-12-01', '2026-11-22 13:16:48'),
(92, 17, 1, 'created', NULL, 'pending', '2026-11-22 14:58:28'),
(93, 18, 1, 'created', NULL, 'pending', '2026-11-22 22:12:55'),
(94, 18, 1, 'assignees_changed', '4', '1,4,3', '2026-11-22 22:13:06'),
(95, 15, 3, 'status_changed', 'pending', 'in_progress', '2026-11-24 12:45:24'),
(96, 18, 3, 'field_changed', 'Vencimiento: 2026-11-22', 'Vencimiento: 2026-11-30', '2026-11-24 12:45:38'),
(97, 15, 3, 'assignees_changed', '3,4', '3', '2026-11-24 13:02:34'),
(98, 15, 3, 'attachment_added', NULL, 'Formulario Chilexpress 24 nov.pdf', '2026-11-24 13:26:31'),
(99, 19, 3, 'created', NULL, 'pending', '2026-11-24 13:34:17'),
(100, 19, 3, 'status_changed', 'pending', 'in_progress', '2026-11-24 13:34:22'),
(101, 19, 3, 'comment_added', NULL, 'Se agregó un comentario.', '2026-11-24 13:34:42'),
(102, 19, 3, 'status_changed', 'in_progress', 'completed', '2026-11-24 13:34:49'),
(103, 20, 3, 'created', NULL, 'pending', '2026-11-24 16:48:06'),
(104, 20, 3, 'assignees_changed', '', '3', '2026-11-24 16:48:11'),
(105, 20, 3, 'status_changed', 'pending', 'in_progress', '2026-11-24 16:48:23'),
(106, 20, 3, 'status_changed', 'in_progress', 'pending', '2026-11-24 16:48:27'),
(107, 20, 3, 'status_changed', 'pending', 'in_progress', '2026-11-24 20:13:00'),
(108, 20, 3, 'comment_added', NULL, 'Se agregó un comentario.', '2026-11-24 20:13:23'),
(109, 20, 3, 'status_changed', 'in_progress', 'completed', '2026-11-24 20:13:32'),
(110, 21, 3, 'created', NULL, 'pending', '2026-11-24 20:15:12'),
(111, 21, 3, 'status_changed', 'pending', 'completed', '2026-11-24 20:15:18'),
(112, 15, 3, 'status_changed', 'in_progress', 'completed', '2026-11-24 21:31:28'),
(113, 18, 3, 'assignees_changed', '1,3,4', '1,4', '2026-11-25 12:22:55'),
(114, 18, 3, 'status_changed', 'pending', 'in_progress', '2026-11-25 12:22:59'),
(115, 22, 3, 'created', NULL, 'pending', '2026-11-25 12:23:39'),
(116, 22, 3, 'status_changed', 'pending', 'in_progress', '2026-11-25 14:09:02'),
(117, 23, 3, 'created', NULL, 'pending', '2026-11-25 14:20:23'),
(118, 22, 3, 'field_changed', 'Vencimiento: 2026-11-25', 'Vencimiento: 2026-11-30', '2026-11-25 17:06:17'),
(119, 24, 3, 'created', NULL, 'pending', '2026-11-25 19:31:28'),
(120, 24, 3, 'status_changed', 'pending', 'in_progress', '2026-11-25 19:31:30'),
(121, 23, 3, 'field_changed', 'Vencimiento: 2026-11-25', 'Vencimiento: 2026-12-03', '2026-11-26 12:38:54'),
(122, 24, 3, 'field_changed', 'Vencimiento: 2026-11-25', 'Vencimiento: 2026-11-26', '2026-11-26 12:39:05'),
(124, 24, 3, 'status_changed', 'in_progress', 'completed', '2026-11-26 15:48:42'),
(125, 18, 3, 'assignees_changed', '1,4', '6', '2026-11-26 20:34:04'),
(128, 17, 3, 'status_changed', 'pending', 'completed', '2026-11-28 13:32:13'),
(129, 22, 3, 'field_changed', 'Vencimiento: 2026-11-30', 'Vencimiento: 2026-12-01', '2026-11-28 22:14:05'),
(130, 18, 3, 'comment_added', NULL, 'Se agregó un comentario.', '2026-11-28 22:14:44'),
(131, 26, 3, 'created', NULL, 'pending', '2026-11-30 18:18:05'),
(132, 26, 3, 'status_changed', 'pending', 'in_progress', '2026-11-30 18:18:08'),
(133, 27, 3, 'created', NULL, 'pending', '2026-11-30 19:01:44'),
(134, 28, 3, 'created', NULL, 'pending', '2026-11-30 19:02:10'),
(135, 26, 3, 'status_changed', 'in_progress', 'completed', '2026-12-01 12:44:17'),
(136, 28, 3, 'status_changed', 'pending', 'completed', '2026-12-01 12:44:23'),
(137, 27, 3, 'status_changed', 'pending', 'completed', '2026-12-01 12:44:26'),
(138, 18, 3, 'field_changed', 'Vencimiento: 2026-11-30', 'Vencimiento: 2026-12-01', '2026-12-01 15:52:48'),
(139, 22, 3, 'field_changed', 'Vencimiento: 2026-12-01', 'Vencimiento: 2026-12-04', '2026-12-01 15:52:55'),
(140, 18, 3, 'comment_added', NULL, 'Se agregó un comentario.', '2026-12-01 17:49:30'),
(141, 18, 3, 'field_changed', 'Vencimiento: 2026-12-01', 'Vencimiento: 2026-12-10', '2026-12-01 17:49:39'),
(142, 18, 3, 'comment_added', NULL, 'Se agregó un comentario.', '2026-12-01 18:24:04'),
(143, 18, 3, 'comment_added', NULL, 'Se agregó un comentario.', '2026-12-03 12:24:15'),
(144, 18, 3, 'field_changed', 'Vencimiento: 2026-12-10', 'Vencimiento: 2026-12-02', '2026-12-03 12:24:21'),
(145, 18, 3, 'status_changed', 'in_progress', 'completed', '2026-12-03 12:24:25'),
(146, 29, 3, 'created', NULL, 'pending', '2026-12-03 15:05:48'),
(147, 29, 3, 'status_changed', 'pending', 'in_progress', '2026-12-03 15:05:50'),
(148, 29, 3, 'field_changed', 'Descripción: Cambiar mensaje de huincha LUN con mensaje para ITAU', 'Descripción: Cambiar mensaje de huincha LUN \"Celebración día del Voluntariado Fundación ITAU\"', '2026-12-03 15:07:57'),
(149, 30, 3, 'created', NULL, 'pending', '2026-12-03 15:09:44'),
(150, 8, 3, 'status_changed', 'pending', 'completed', '2026-12-03 19:27:59'),
(151, 31, 3, 'created', NULL, 'pending', '2026-12-03 19:28:33'),
(152, 30, 3, 'field_changed', 'Descripción: Apoyar con micrófono y música ambiente', 'Descripción: Apoyar con micrófono y música ambiente. 17:00', '2026-12-03 20:00:00'),
(153, 23, 3, 'status_changed', 'pending', 'in_progress', '2026-12-03 20:00:08'),
(154, 32, 3, 'created', NULL, 'pending', '2026-12-03 20:04:43'),
(155, 32, 3, 'status_changed', 'pending', 'in_progress', '2026-12-03 20:05:45'),
(156, 31, 3, 'assignees_changed', '', '3', '2026-12-03 20:05:48'),
(157, 31, 3, 'field_changed', 'Prioridad: high', 'Prioridad: medium', '2026-12-03 20:08:11'),
(158, 31, 3, 'status_changed', 'pending', 'in_progress', '2026-12-03 20:08:15'),
(159, 31, 3, 'status_changed', 'in_progress', 'completed', '2026-12-03 20:25:21'),
(160, 29, 3, 'status_changed', 'in_progress', 'completed', '2026-12-05 18:37:35'),
(161, 32, 3, 'status_changed', 'in_progress', 'completed', '2026-12-05 18:37:38'),
(162, 23, 3, 'status_changed', 'in_progress', 'completed', '2026-12-05 18:37:39'),
(163, 22, 3, 'field_changed', 'Vencimiento: 2026-12-04', 'Vencimiento: 2026-12-31', '2026-12-05 18:37:50'),
(164, 30, 3, 'status_changed', 'pending', 'in_progress', '2026-12-05 18:57:42'),
(165, 30, 3, 'status_changed', 'in_progress', 'completed', '2026-12-07 13:39:09'),
(166, 33, 3, 'created', NULL, 'pending', '2026-12-07 13:40:26'),
(167, 34, 3, 'created', NULL, 'pending', '2026-12-07 13:44:36'),
(168, 35, 3, 'created', NULL, 'pending', '2026-12-08 16:57:49'),
(169, 36, 3, 'created', NULL, 'pending', '2026-12-08 16:58:35'),
(170, 33, 3, 'status_changed', 'pending', 'completed', '2026-12-11 18:31:42'),
(171, 36, 3, 'status_changed', 'pending', 'completed', '2026-12-11 23:08:51'),
(172, 34, 3, 'status_changed', 'pending', 'in_progress', '2026-12-11 23:08:54'),
(173, 35, 3, 'status_changed', 'pending', 'completed', '2026-12-12 15:02:42'),
(174, 34, 3, 'status_changed', 'in_progress', 'completed', '2026-12-12 19:41:23'),
(175, 37, 3, 'created', NULL, 'pending', '2026-12-13 19:33:21'),
(176, 38, 3, 'created', NULL, 'pending', '2026-12-16 17:41:04'),
(177, 39, 3, 'created', NULL, 'pending', '2026-12-16 17:41:51'),
(178, 38, 3, 'status_changed', 'pending', 'in_progress', '2026-12-18 17:16:49'),
(179, 39, 3, 'field_changed', 'Vencimiento: 2023-12-19', 'Vencimiento: 2026-12-19', '2026-12-18 17:17:48'),
(180, 39, 3, 'status_changed', 'pending', 'in_progress', '2026-12-18 22:51:03'),
(181, 38, 3, 'status_changed', 'in_progress', 'completed', '2026-12-19 18:02:14'),
(182, 39, 3, 'status_changed', 'in_progress', 'completed', '2026-12-19 18:02:15'),
(183, 40, 3, 'created', NULL, 'pending', '2026-12-20 14:17:25'),
(184, 40, 3, 'status_changed', 'pending', 'in_progress', '2026-12-22 14:16:30'),
(185, 41, 3, 'created', NULL, 'pending', '2026-12-22 14:16:51'),
(186, 41, 3, 'status_changed', 'pending', 'completed', '2026-12-22 14:37:31');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','member') NOT NULL DEFAULT 'member',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Claudio Jorquera', 'cjorquera@kidzania.cl', '$2y$10$ziYCyrd1UjLBCFgU/.5RaepkDIoSBf1aAqVa7hqRPUCcixDnIx7eC', 'admin', 1, '2026-11-18 15:31:08', '2026-11-18 16:36:34'),
(3, 'Lucas Valdenegro', 'soporte.ti@kidzania.cl', '$2y$10$.pQvyIOUkPXwuFEJPrBXxuGKuP3z3SAhRN0LjqE73zx9hSPrcitKa', 'member', 1, '2026-11-18 15:34:21', '2026-11-21 13:22:42'),
(4, 'Kevin Orellana', 'korellana@kidzania.cl', '$2y$10$k0siMAoT0k.aygOgKSRPYeZ1/llgZMoNFrJKJ70JVVfl9UhLg/Dtu', 'member', 1, '2026-11-18 15:36:28', '2026-11-18 15:36:28'),
(5, 'Matias Cuevas', 'mcuevas@kidzania.cl', '$2y$10$K3RhimS/Sl0.ztFt4eRAtupC3MGomHOeY1lgUMIWuX2c.Ztm0pvki', 'member', 1, '2026-11-18 16:39:51', '2026-11-18 16:39:51'),
(6, 'Eduardo Flores', 'eflores@kidzania.cl', '$2y$10$no4x/.uTXulebAtDONu3I.pGT.7IMXIRDQf13q49DsUQBmUOI.6AW', 'admin', 1, '2026-11-20 18:25:42', '2026-11-20 18:25:42');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `board_notes`
--
ALTER TABLE `board_notes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_board_notes_user` (`user_id`),
  ADD KEY `idx_board_notes_created` (`created_at`);

--
-- Indices de la tabla `mail_schedules`
--
ALTER TABLE `mail_schedules`
  ADD PRIMARY KEY (`kind`);

--
-- Indices de la tabla `mail_settings`
--
ALTER TABLE `mail_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_notifications_actor` (`actor_id`),
  ADD KEY `fk_notifications_task` (`task_id`),
  ADD KEY `idx_notifications_user_read` (`user_id`,`is_read`),
  ADD KEY `idx_notifications_created` (`created_at`);

--
-- Indices de la tabla `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tasks_status` (`status`),
  ADD KEY `idx_tasks_priority` (`priority`),
  ADD KEY `idx_tasks_created_by` (`created_by`),
  ADD KEY `idx_tasks_due_date` (`due_date`);

--
-- Indices de la tabla `task_assignees`
--
ALTER TABLE `task_assignees`
  ADD PRIMARY KEY (`task_id`,`user_id`),
  ADD KEY `fk_assignees_assigned_by` (`assigned_by`),
  ADD KEY `idx_assignees_user` (`user_id`);

--
-- Indices de la tabla `task_attachments`
--
ALTER TABLE `task_attachments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_attachments_stored` (`stored_name`),
  ADD KEY `fk_attachments_user` (`user_id`),
  ADD KEY `idx_attachments_task` (`task_id`);

--
-- Indices de la tabla `task_comments`
--
ALTER TABLE `task_comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_comments_user` (`user_id`),
  ADD KEY `idx_comments_task` (`task_id`);

--
-- Indices de la tabla `task_deletions`
--
ALTER TABLE `task_deletions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_deletions_user` (`deleted_by`),
  ADD KEY `idx_deletions_at` (`deleted_at`);

--
-- Indices de la tabla `task_history`
--
ALTER TABLE `task_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_history_user` (`user_id`),
  ADD KEY `idx_history_task` (`task_id`),
  ADD KEY `idx_history_created` (`created_at`);

--
-- Indices de la tabla `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `board_notes`
--
ALTER TABLE `board_notes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=127;

--
-- AUTO_INCREMENT de la tabla `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT de la tabla `task_attachments`
--
ALTER TABLE `task_attachments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `task_comments`
--
ALTER TABLE `task_comments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `task_deletions`
--
ALTER TABLE `task_deletions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `task_history`
--
ALTER TABLE `task_history`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=187;

--
-- AUTO_INCREMENT de la tabla `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `board_notes`
--
ALTER TABLE `board_notes`
  ADD CONSTRAINT `fk_board_notes_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_notifications_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `tasks`
--
ALTER TABLE `tasks`
  ADD CONSTRAINT `fk_tasks_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `task_assignees`
--
ALTER TABLE `task_assignees`
  ADD CONSTRAINT `fk_assignees_assigned_by` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_assignees_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_assignees_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `task_attachments`
--
ALTER TABLE `task_attachments`
  ADD CONSTRAINT `fk_attachments_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_attachments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `task_comments`
--
ALTER TABLE `task_comments`
  ADD CONSTRAINT `fk_comments_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `task_deletions`
--
ALTER TABLE `task_deletions`
  ADD CONSTRAINT `fk_deletions_user` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `task_history`
--
ALTER TABLE `task_history`
  ADD CONSTRAINT `fk_history_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_history_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
