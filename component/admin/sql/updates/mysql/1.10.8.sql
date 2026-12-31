-- The same tables as in 1.10.6, for sites that had a test version with 1.10.7 first.
CREATE TABLE IF NOT EXISTS `#__corkwall_private` (
  `note_id` int unsigned NOT NULL,
  `details` text NOT NULL,
  `password` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`note_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__corkwall_access` (
  `note_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `state` tinyint NOT NULL DEFAULT 0,
  `by_password` tinyint NOT NULL DEFAULT 0,
  `message` varchar(500) NOT NULL DEFAULT '',
  `created` datetime NOT NULL,
  PRIMARY KEY (`note_id`, `user_id`),
  KEY `idx_user_created` (`user_id`, `created`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__corkwall_tries` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `note_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `created` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_note_created` (`note_id`, `created`),
  KEY `idx_user_created` (`user_id`, `created`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
