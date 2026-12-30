-- Boards from version 0.1.0 were cork boards and stay so.
ALTER TABLE "#__corkwall_boards" ADD COLUMN "layout" varchar(20) DEFAULT 'cork' NOT NULL;
ALTER TABLE "#__corkwall_boards" ADD COLUMN "topics" text;
ALTER TABLE "#__corkwall_boards" ADD COLUMN "per_page" integer DEFAULT 24 NOT NULL;
ALTER TABLE "#__corkwall_boards" ALTER COLUMN "max_notes" SET DEFAULT 1000;
ALTER TABLE "#__corkwall_notes" ADD COLUMN "topic" varchar(100) DEFAULT '' NOT NULL;
ALTER TABLE "#__corkwall_boards" ALTER COLUMN "layout" SET DEFAULT 'messages';
UPDATE "#__corkwall_boards" SET "background" = 'cork' WHERE "background" IN ('felt', 'plain');
