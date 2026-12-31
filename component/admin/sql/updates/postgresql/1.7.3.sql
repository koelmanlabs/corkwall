ALTER TABLE "#__corkwall_notes" ADD COLUMN "title" varchar(100) DEFAULT '' NOT NULL;
ALTER TABLE "#__corkwall_notes" ADD COLUMN "fulfilled" smallint DEFAULT 0 NOT NULL;
