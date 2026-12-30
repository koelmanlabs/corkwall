ALTER TABLE `#__corkwall_boards` ADD COLUMN `photos` tinyint NOT NULL DEFAULT 0;
ALTER TABLE `#__corkwall_notes` ADD COLUMN `photo` varchar(32) NOT NULL DEFAULT '';
