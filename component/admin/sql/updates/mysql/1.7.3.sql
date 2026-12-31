ALTER TABLE `#__corkwall_notes` ADD COLUMN `title` varchar(100) NOT NULL DEFAULT '' AFTER `board_id`;
ALTER TABLE `#__corkwall_notes` ADD COLUMN `fulfilled` tinyint NOT NULL DEFAULT 0 AFTER `state`;
