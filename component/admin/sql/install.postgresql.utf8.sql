CREATE TABLE IF NOT EXISTS "#__corkwall_boards" (
  "id" serial NOT NULL,
  "asset_id" bigint DEFAULT 0 NOT NULL,
  "title" varchar(255) NOT NULL,
  "description" text,
  "background" varchar(20) DEFAULT 'cork' NOT NULL,
  "layout" varchar(20) DEFAULT 'messages' NOT NULL,
  "params" text,
  "topics" text,
  "regions" text,
  "region_label" varchar(50) DEFAULT '' NOT NULL,
  "events" smallint DEFAULT 0 NOT NULL,
  "map" varchar(500) DEFAULT '' NOT NULL,
  "places" text,
  "map_type" varchar(10) DEFAULT '' NOT NULL,
  "osm" text,
  "own_marker" smallint DEFAULT 0 NOT NULL,
  "per_page" integer DEFAULT 24 NOT NULL,
  "approval" smallint DEFAULT 0 NOT NULL,
  "show_author" smallint DEFAULT 1 NOT NULL,
  "photos" smallint DEFAULT 0 NOT NULL,
  "reports" smallint DEFAULT 1 NOT NULL,
  "lifetime" integer DEFAULT 0 NOT NULL,
  "max_notes" integer DEFAULT 1000 NOT NULL,
  "max_per_user" integer DEFAULT 0 NOT NULL,
  "access" bigint DEFAULT 1 NOT NULL,
  "state" smallint DEFAULT 1 NOT NULL,
  "created" timestamp without time zone NOT NULL,
  "demo" smallint DEFAULT 0 NOT NULL,
  PRIMARY KEY ("id")
);
CREATE INDEX "#__corkwall_boards_idx_state" ON "#__corkwall_boards" ("state");

CREATE TABLE IF NOT EXISTS "#__corkwall_notes" (
  "id" serial NOT NULL,
  "board_id" bigint NOT NULL,
  "title" varchar(100) DEFAULT '' NOT NULL,
  "text" text NOT NULL,
  "topic" varchar(100) DEFAULT '' NOT NULL,
  "region" varchar(100) DEFAULT '' NOT NULL,
  "event_date" date,
  "event_time" varchar(5) DEFAULT '' NOT NULL,
  "moment" varchar(60) DEFAULT '' NOT NULL,
  "people" smallint DEFAULT 0 NOT NULL,
  "place" varchar(60) DEFAULT '' NOT NULL,
  "marker" varchar(30) DEFAULT '' NOT NULL,
  "color" varchar(20) DEFAULT 'yellow' NOT NULL,
  "shape" varchar(20) DEFAULT '' NOT NULL,
  "pos_x" smallint DEFAULT 0 NOT NULL,
  "pos_y" smallint DEFAULT 0 NOT NULL,
  "author_name" varchar(100) DEFAULT '' NOT NULL,
  "contact" varchar(20) DEFAULT 'name' NOT NULL,
  "relay" varchar(20) DEFAULT '' NOT NULL,
  "phone" varchar(30) DEFAULT '' NOT NULL,
  "photo" varchar(32) DEFAULT '' NOT NULL,
  "created" timestamp without time zone NOT NULL,
  "created_by" bigint DEFAULT 0 NOT NULL,
  "publish_down" timestamp without time zone,
  "state" smallint DEFAULT 1 NOT NULL,
  "fulfilled" smallint DEFAULT 0 NOT NULL,
  "featured" smallint DEFAULT 0 NOT NULL,
  "posted" timestamp without time zone,
  "demo" smallint DEFAULT 0 NOT NULL,
  PRIMARY KEY ("id")
);
CREATE INDEX "#__corkwall_notes_idx_board_state" ON "#__corkwall_notes" ("board_id", "state");
CREATE INDEX "#__corkwall_notes_idx_created_by" ON "#__corkwall_notes" ("created_by");

CREATE TABLE IF NOT EXISTS "#__corkwall_reports" (
  "note_id" bigint NOT NULL,
  "user_id" bigint NOT NULL,
  "reason" varchar(200) DEFAULT '' NOT NULL,
  "created" timestamp without time zone NOT NULL,
  "handled" smallint DEFAULT 0 NOT NULL,
  PRIMARY KEY ("note_id", "user_id")
);
CREATE INDEX "#__corkwall_reports_idx_user_created" ON "#__corkwall_reports" ("user_id", "created");

CREATE TABLE IF NOT EXISTS "#__corkwall_responses" (
  "note_id" bigint NOT NULL,
  "user_id" bigint NOT NULL,
  "created" timestamp without time zone NOT NULL,
  PRIMARY KEY ("note_id", "user_id")
);
CREATE INDEX "#__corkwall_responses_idx_user_created" ON "#__corkwall_responses" ("user_id", "created");

CREATE TABLE IF NOT EXISTS "#__corkwall_follows" (
  "board_id" bigint NOT NULL,
  "user_id" bigint NOT NULL,
  "days" smallint DEFAULT 7 NOT NULL,
  "topic" varchar(100) DEFAULT '' NOT NULL,
  "region" varchar(100) DEFAULT '' NOT NULL,
  "since" timestamp without time zone NOT NULL,
  "tried" timestamp without time zone NOT NULL,
  PRIMARY KEY ("board_id", "user_id")
);
CREATE INDEX "#__corkwall_follows_idx_user" ON "#__corkwall_follows" ("user_id");

CREATE TABLE IF NOT EXISTS "#__corkwall_mails" (
  "type" varchar(20) NOT NULL,
  "language" varchar(7) NOT NULL,
  "subject" varchar(255) DEFAULT NULL,
  "intro" text DEFAULT NULL,
  "outro" text DEFAULT NULL,
  "button" varchar(100) DEFAULT NULL,
  PRIMARY KEY ("type", "language")
);

CREATE TABLE IF NOT EXISTS "#__corkwall_favourites" (
  "note_id" bigint NOT NULL,
  "user_id" bigint NOT NULL,
  "created" timestamp without time zone NOT NULL,
  PRIMARY KEY ("note_id", "user_id")
);
CREATE INDEX "#__corkwall_favourites_idx_user" ON "#__corkwall_favourites" ("user_id");

CREATE TABLE IF NOT EXISTS "#__corkwall_private" (
  "note_id" bigint NOT NULL,
  "details" text NOT NULL,
  "password" varchar(255) DEFAULT '' NOT NULL,
  PRIMARY KEY ("note_id")
);

CREATE TABLE IF NOT EXISTS "#__corkwall_access" (
  "note_id" bigint NOT NULL,
  "user_id" bigint NOT NULL,
  "state" smallint DEFAULT 0 NOT NULL,
  "by_password" smallint DEFAULT 0 NOT NULL,
  "message" varchar(500) DEFAULT '' NOT NULL,
  "created" timestamp without time zone NOT NULL,
  PRIMARY KEY ("note_id", "user_id")
);
CREATE INDEX "#__corkwall_access_idx_user_created" ON "#__corkwall_access" ("user_id", "created");

CREATE TABLE IF NOT EXISTS "#__corkwall_tries" (
  "id" serial NOT NULL,
  "note_id" bigint NOT NULL,
  "user_id" bigint NOT NULL,
  "created" timestamp without time zone NOT NULL,
  PRIMARY KEY ("id")
);
CREATE INDEX "#__corkwall_tries_idx_note_created" ON "#__corkwall_tries" ("note_id", "created");
CREATE INDEX "#__corkwall_tries_idx_user_created" ON "#__corkwall_tries" ("user_id", "created");
