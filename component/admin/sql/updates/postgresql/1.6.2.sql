ALTER TABLE "#__corkwall_boards" ADD COLUMN "map_type" varchar(10) DEFAULT '' NOT NULL;
ALTER TABLE "#__corkwall_boards" ADD COLUMN "osm" text;
ALTER TABLE "#__corkwall_boards" ADD COLUMN "own_marker" smallint DEFAULT 0 NOT NULL;
ALTER TABLE "#__corkwall_notes" ADD COLUMN "marker" varchar(30) DEFAULT '' NOT NULL;
UPDATE "#__corkwall_boards" SET "map_type" = 'image' WHERE "map" <> '' AND "events" = 1;
