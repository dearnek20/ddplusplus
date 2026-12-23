-- phpMyAdmin SQL Dump
-- version 4.7.7
-- https://www.phpmyadmin.net/


SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;


-- --------------------------------------------------------

--
-- РЎС‚СЂСѓРєС‚СѓСЂР° С‚Р°Р±Р»РёС†С‹ `USERS`
--

CREATE TABLE `users` (
  `ID` int(11) NOT NULL,
  `USERNAME` varchar(255) COLLATE utf8mb4_bin NOT NULL,
  `PASSWORD` varchar(255) COLLATE utf8mb4_bin NOT NULL,
  `AVATAR` varchar(10000) COLLATE utf8mb4_bin NOT NULL,
  `INVENTORY` longtext COLLATE utf8mb4_bin NOT NULL,
  `REGDATE` varchar(255) COLLATE utf8mb4_bin NOT NULL,
  `LEVEL` varchar(255) COLLATE utf8mb4_bin NOT NULL,
  `TICKET` varchar(255) COLLATE utf8mb4_bin NOT NULL,
  `ROLEFLAGS` int(11) NOT NULL,
  `ISBANNED` int(11) NOT NULL DEFAULT 0,
  `MONEY` int(11) NOT NULL DEFAULT 100,
  `GOLD` int(11) NOT NULL DEFAULT 0,
  `MAGIC` int(11) NOT NULL DEFAULT 0,
  `BG` varchar(255) NOT NULL DEFAULT 339,
  `BGInv` longtext COLLATE utf8mb4_bin NOT NULL,
  `BODY_COLOR` int(11) NOT NULL DEFAULT '16762375',
  `LEGS` int(11) NOT NULL DEFAULT '55',
  `LEGS_COLOR` int(11) NOT NULL DEFAULT '16762375',
  `EARS` int(11) NOT NULL DEFAULT '98',
  `EARS_COLOR` int(11) NOT NULL DEFAULT '16762375',
  `EYES` int(11) NOT NULL DEFAULT '91',
  `NOSE` int(11) NOT NULL DEFAULT '68',
  `MOUTH` int(11) NOT NULL DEFAULT '67',
  `PEAK` int(11) NOT NULL DEFAULT '0',
  `HORNS` int(11) NOT NULL DEFAULT '0',
  `HOUSE_ID` int(11) NOT NULL DEFAULT '708',
  `HOUSE_STR` longtext COLLATE utf8mb4_bin
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- --------------------------------------------------------

--
-- Persistent friends and incoming friendship requests
--

CREATE TABLE `friend_requests` (
  `USER_ID` int(11) NOT NULL,
  `FRIEND_ID` int(11) NOT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`USER_ID`, `FRIEND_ID`),
  KEY `idx_friend_requests_target` (`FRIEND_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `friendships` (
  `USER_ID` int(11) NOT NULL,
  `FRIEND_ID` int(11) NOT NULL,
  `IS_BEST` tinyint(1) NOT NULL DEFAULT 0,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`USER_ID`, `FRIEND_ID`),
  KEY `idx_friendships_friend` (`FRIEND_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

--
-- РРЅРґРµРєСЃС‹ СЃРѕС…СЂР°РЅС‘РЅРЅС‹С… С‚Р°Р±Р»РёС†
--

--
-- РРЅРґРµРєСЃС‹ С‚Р°Р±Р»РёС†С‹ `USERS`
--
-- USERNAME is limited to 16 characters by register.php. A 16-character
-- prefix unique index enforces the full application-level username.
ALTER TABLE `users`
  ADD PRIMARY KEY (`ID`),
  ADD UNIQUE KEY `ID` (`ID`),
  ADD KEY `ID_2` (`ID`),
  ADD UNIQUE KEY `uq_users_username` (`USERNAME`(16));

--
-- AUTO_INCREMENT РґР»СЏ СЃРѕС…СЂР°РЅС‘РЅРЅС‹С… С‚Р°Р±Р»РёС†
--

--
-- AUTO_INCREMENT РґР»СЏ С‚Р°Р±Р»РёС†С‹ `USERS`
--
ALTER TABLE `users`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10000;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
