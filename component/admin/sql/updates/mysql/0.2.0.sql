-- Boards from version 0.1.0 were cork boards and stay so.
ALTER TABLE `#__corkwall_boards` ADD COLUMN `layout` varchar(20) NOT NULL DEFAULT 'cork';
ALTER TABLE `#__corkwall_boards` ADD COLUMN `topics` text;
ALTER TABLE `#__corkwall_boards` ADD COLUMN `per_page` int unsigned NOT NULL DEFAULT 24;
ALTER TABLE `#__corkwall_boards` MODIFY `max_notes` int unsigned NOT NULL DEFAULT 1000;
ALTER TABLE `#__corkwall_notes` ADD COLUMN `topic` varchar(100) NOT NULL DEFAULT '';
ALTER TABLE `#__corkwall_boards` MODIFY `layout` varchar(20) NOT NULL DEFAULT 'messages';
UPDATE `#__corkwall_boards` SET `background` = 'cork' WHERE `background` IN ('felt', 'plain');
