ALTER TABLE `#__corkwall_boards` ADD COLUMN `map_type` varchar(10) NOT NULL DEFAULT '';
ALTER TABLE `#__corkwall_boards` ADD COLUMN `osm` text;
ALTER TABLE `#__corkwall_boards` ADD COLUMN `own_marker` tinyint NOT NULL DEFAULT 0;
ALTER TABLE `#__corkwall_notes` ADD COLUMN `marker` varchar(30) NOT NULL DEFAULT '';
UPDATE `#__corkwall_boards` SET `map_type` = 'image' WHERE `map` <> '' AND `events` = 1;
