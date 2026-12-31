CREATE TABLE IF NOT EXISTS `#__corkwall_responses` (
  `note_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `created` datetime NOT NULL,
  PRIMARY KEY (`note_id`, `user_id`),
  KEY `idx_user_created` (`user_id`, `created`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
