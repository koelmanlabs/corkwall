ALTER TABLE "#__corkwall_boards" ADD COLUMN "photos" smallint DEFAULT 0 NOT NULL;
ALTER TABLE "#__corkwall_notes" ADD COLUMN "photo" varchar(32) DEFAULT '' NOT NULL;
