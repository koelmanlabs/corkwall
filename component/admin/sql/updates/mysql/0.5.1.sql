-- The lifetime of a note that waits starts with its approval.
UPDATE `#__corkwall_notes` SET `publish_down` = NULL WHERE `state` = 0 AND `board_id` IN (SELECT `id` FROM `#__corkwall_boards` WHERE `lifetime` > 0);
