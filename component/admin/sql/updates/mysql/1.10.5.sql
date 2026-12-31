CREATE TABLE IF NOT EXISTS `#__corkwall_mails` (
  `type` varchar(20) NOT NULL,
  `language` char(7) NOT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `intro` text DEFAULT NULL,
  `outro` text DEFAULT NULL,
  `button` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`type`, `language`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
