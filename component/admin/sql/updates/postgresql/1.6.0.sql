ALTER TABLE "#__corkwall_boards" ADD COLUMN "regions" text;
ALTER TABLE "#__corkwall_boards" ADD COLUMN "region_label" varchar(50) DEFAULT '' NOT NULL;
ALTER TABLE "#__corkwall_boards" ADD COLUMN "events" smallint DEFAULT 0 NOT NULL;
ALTER TABLE "#__corkwall_notes" ADD COLUMN "region" varchar(100) DEFAULT '' NOT NULL;
ALTER TABLE "#__corkwall_notes" ADD COLUMN "event_date" date;
ALTER TABLE "#__corkwall_notes" ADD COLUMN "event_time" varchar(5) DEFAULT '' NOT NULL;
ALTER TABLE "#__corkwall_notes" ADD COLUMN "place" varchar(60) DEFAULT '' NOT NULL;
