ALTER TABLE `#__corkwall_notes` ADD COLUMN `posted` datetime;
UPDATE `#__corkwall_notes` SET `posted` = `created` WHERE `state` <> 0;
CREATE TABLE IF NOT EXISTS `#__corkwall_follows` (
  `board_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `days` smallint unsigned NOT NULL DEFAULT 7,
  `topic` varchar(100) NOT NULL DEFAULT '',
  `region` varchar(100) NOT NULL DEFAULT '',
  `since` datetime NOT NULL,
  `tried` datetime NOT NULL,
  PRIMARY KEY (`board_id`, `user_id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
