CREATE TABLE IF NOT EXISTS `#__corkwall_boards` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `asset_id` int unsigned NOT NULL DEFAULT 0,
  `title` varchar(255) NOT NULL,
  `description` text,
  `background` varchar(20) NOT NULL DEFAULT 'cork',
  `layout` varchar(20) NOT NULL DEFAULT 'messages',
  `params` text,
  `topics` text,
  `regions` text,
  `region_label` varchar(50) NOT NULL DEFAULT '',
  `events` tinyint NOT NULL DEFAULT 0,
  `map` varchar(500) NOT NULL DEFAULT '',
  `places` text,
  `map_type` varchar(10) NOT NULL DEFAULT '',
  `osm` text,
  `own_marker` tinyint NOT NULL DEFAULT 0,
  `per_page` int unsigned NOT NULL DEFAULT 24,
  `approval` tinyint NOT NULL DEFAULT 0,
  `show_author` tinyint NOT NULL DEFAULT 1,
  `photos` tinyint NOT NULL DEFAULT 0,
  `reports` tinyint NOT NULL DEFAULT 1,
  `lifetime` int unsigned NOT NULL DEFAULT 0,
  `max_notes` int unsigned NOT NULL DEFAULT 1000,
  `max_per_user` int unsigned NOT NULL DEFAULT 0,
  `access` int unsigned NOT NULL DEFAULT 1,
  `state` tinyint NOT NULL DEFAULT 1,
  `created` datetime NOT NULL,
  `demo` tinyint NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_state` (`state`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__corkwall_notes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `board_id` int unsigned NOT NULL,
  `title` varchar(100) NOT NULL DEFAULT '',
  `text` text NOT NULL,
  `topic` varchar(100) NOT NULL DEFAULT '',
  `region` varchar(100) NOT NULL DEFAULT '',
  `event_date` date,
  `event_time` varchar(5) NOT NULL DEFAULT '',
  `moment` varchar(60) NOT NULL DEFAULT '',
  `people` smallint unsigned NOT NULL DEFAULT 0,
  `place` varchar(60) NOT NULL DEFAULT '',
  `marker` varchar(30) NOT NULL DEFAULT '',
  `color` varchar(20) NOT NULL DEFAULT 'yellow',
  `shape` varchar(20) NOT NULL DEFAULT '',
  `pos_x` smallint unsigned NOT NULL DEFAULT 0,
  `pos_y` smallint unsigned NOT NULL DEFAULT 0,
  `author_name` varchar(100) NOT NULL DEFAULT '',
  `contact` varchar(20) NOT NULL DEFAULT 'name',
  `relay` varchar(20) NOT NULL DEFAULT '',
  `phone` varchar(30) NOT NULL DEFAULT '',
  `photo` varchar(32) NOT NULL DEFAULT '',
  `created` datetime NOT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  `publish_down` datetime,
  `state` tinyint NOT NULL DEFAULT 1,
  `fulfilled` tinyint NOT NULL DEFAULT 0,
  `featured` tinyint NOT NULL DEFAULT 0,
  `posted` datetime,
  `demo` tinyint NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_board_state` (`board_id`, `state`),
  KEY `idx_created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__corkwall_reports` (
  `note_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `reason` varchar(200) NOT NULL DEFAULT '',
  `created` datetime NOT NULL,
  `handled` tinyint NOT NULL DEFAULT 0,
  PRIMARY KEY (`note_id`, `user_id`),
  KEY `idx_user_created` (`user_id`, `created`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__corkwall_responses` (
  `note_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `created` datetime NOT NULL,
  PRIMARY KEY (`note_id`, `user_id`),
  KEY `idx_user_created` (`user_id`, `created`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS `#__corkwall_mails` (
  `type` varchar(20) NOT NULL,
  `language` char(7) NOT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `intro` text DEFAULT NULL,
  `outro` text DEFAULT NULL,
  `button` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`type`, `language`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__corkwall_favourites` (
  `note_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `created` datetime NOT NULL,
  PRIMARY KEY (`note_id`, `user_id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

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
