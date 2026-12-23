-- Persistent friends and incoming friendship requests.
-- Safe to run more than once; existing accounts are kept untouched.

CREATE TABLE IF NOT EXISTS `friend_requests` (
  `USER_ID` int(11) NOT NULL,
  `FRIEND_ID` int(11) NOT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`USER_ID`, `FRIEND_ID`),
  KEY `idx_friend_requests_target` (`FRIEND_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE IF NOT EXISTS `friendships` (
  `USER_ID` int(11) NOT NULL,
  `FRIEND_ID` int(11) NOT NULL,
  `IS_BEST` tinyint(1) NOT NULL DEFAULT 0,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`USER_ID`, `FRIEND_ID`),
  KEY `idx_friendships_friend` (`FRIEND_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
