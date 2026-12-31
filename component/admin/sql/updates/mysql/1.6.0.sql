ALTER TABLE `#__corkwall_boards` ADD COLUMN `regions` text;
ALTER TABLE `#__corkwall_boards` ADD COLUMN `region_label` varchar(50) NOT NULL DEFAULT '';
ALTER TABLE `#__corkwall_boards` ADD COLUMN `events` tinyint NOT NULL DEFAULT 0;
ALTER TABLE `#__corkwall_notes` ADD COLUMN `region` varchar(100) NOT NULL DEFAULT '';
ALTER TABLE `#__corkwall_notes` ADD COLUMN `event_date` date;
ALTER TABLE `#__corkwall_notes` ADD COLUMN `event_time` varchar(5) NOT NULL DEFAULT '';
ALTER TABLE `#__corkwall_notes` ADD COLUMN `place` varchar(60) NOT NULL DEFAULT '';
