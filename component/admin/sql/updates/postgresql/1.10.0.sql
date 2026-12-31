ALTER TABLE "#__corkwall_notes" ADD COLUMN "posted" timestamp without time zone;
UPDATE "#__corkwall_notes" SET "posted" = "created" WHERE "state" <> 0;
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
