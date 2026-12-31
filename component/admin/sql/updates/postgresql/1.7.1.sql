ALTER TABLE "#__corkwall_notes" ADD COLUMN "relay" varchar(20) DEFAULT '' NOT NULL;
UPDATE "#__corkwall_notes" SET "relay" = 'first' WHERE "contact" = 'relay';
