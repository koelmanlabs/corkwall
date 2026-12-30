ALTER TABLE `#__corkwall_boards` ADD COLUMN `reports` tinyint NOT NULL DEFAULT 1;
CREATE TABLE IF NOT EXISTS `#__corkwall_reports` (
  `note_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `reason` varchar(200) NOT NULL DEFAULT '',
  `created` datetime NOT NULL,
  `handled` tinyint NOT NULL DEFAULT 0,
  PRIMARY KEY (`note_id`, `user_id`),
  KEY `idx_user_created` (`user_id`, `created`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
