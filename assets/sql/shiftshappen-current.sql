-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: mysql_db
-- Gegenereerd op: 10 dec 2026 om 10:27
-- Serverversie: 26.7.0
-- PHP-versie: 8.3.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `shiftshappen`
--

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `components`
--

CREATE TABLE `components` (
  `id` int NOT NULL,
  `page_id` int NOT NULL,
  `type` varchar(20) NOT NULL DEFAULT 'vertical',
  `content` json NOT NULL,
  `position` int NOT NULL,
  `group_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `component_groups`
--

CREATE TABLE `component_groups` (
  `id` int NOT NULL,
  `page_id` int NOT NULL,
  `layout` varchar(20) NOT NULL DEFAULT 'vertical',
  `position` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `contactberichten`
--

CREATE TABLE `contactberichten` (
  `id` int UNSIGNED NOT NULL,
  `naam` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bericht` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `gelezen` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Gegevens worden geëxporteerd voor tabel `contactberichten`
--

INSERT INTO `contactberichten` (`id`, `naam`, `email`, `bericht`, `gelezen`, `created_at`) VALUES
(1, 'Test Gebruiker', 'test@example.com', 'Dit is een voorbeeld contactbericht.', 0, '2026-09-17 09:26:05');

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `logininfo`
--

CREATE TABLE `logininfo` (
  `id` int UNSIGNED NOT NULL,
  `gebruikersnaam` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `wachtwoord` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Gegevens worden geëxporteerd voor tabel `logininfo`
--

INSERT INTO `logininfo` (`id`, `gebruikersnaam`, `wachtwoord`, `created_at`) VALUES
(1, 'admin', '$2y$10$ZdeeIpPCW/TQlr2ezKFkDuTiNTXSbhrJ/6bDPbwkuWZbPXnixzGzK', '2026-09-17 09:26:05');

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `pages`
--

CREATE TABLE `pages` (
  `id` int NOT NULL,
  `title` varchar(20) NOT NULL,
  `slug` varchar(20) NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Indexen voor geëxporteerde tabellen
--

--
-- Indexen voor tabel `components`
--
ALTER TABLE `components`
  ADD PRIMARY KEY (`id`),
  ADD KEY `Constraint_FK_Page_ID` (`page_id`),
  ADD KEY `Constraint_FK_Group_ID` (`group_id`);

--
-- Indexen voor tabel `component_groups`
--
ALTER TABLE `component_groups`
  ADD PRIMARY KEY (`id`),
  ADD KEY `Constraint_FK_Page_ID2` (`page_id`);

--
-- Indexen voor tabel `contactberichten`
--
ALTER TABLE `contactberichten`
  ADD PRIMARY KEY (`id`);

--
-- Indexen voor tabel `logininfo`
--
ALTER TABLE `logininfo`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `gebruikersnaam` (`gebruikersnaam`);

--
-- Indexen voor tabel `pages`
--
ALTER TABLE `pages`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT voor geëxporteerde tabellen
--

--
-- AUTO_INCREMENT voor een tabel `components`
--
ALTER TABLE `components`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT voor een tabel `component_groups`
--
ALTER TABLE `component_groups`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT voor een tabel `contactberichten`
--
ALTER TABLE `contactberichten`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT voor een tabel `logininfo`
--
ALTER TABLE `logininfo`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT voor een tabel `pages`
--
ALTER TABLE `pages`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- Beperkingen voor geëxporteerde tabellen
--

--
-- Beperkingen voor tabel `components`
--
ALTER TABLE `components`
  ADD CONSTRAINT `Constraint_FK_Group_ID` FOREIGN KEY (`group_id`) REFERENCES `component_groups` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `Constraint_FK_Page_ID` FOREIGN KEY (`page_id`) REFERENCES `pages` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Beperkingen voor tabel `component_groups`
--
ALTER TABLE `component_groups`
  ADD CONSTRAINT `Constraint_FK_Page_ID2` FOREIGN KEY (`page_id`) REFERENCES `pages` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
