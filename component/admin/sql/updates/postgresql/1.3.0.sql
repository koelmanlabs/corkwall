ALTER TABLE "#__corkwall_boards" ADD COLUMN "reports" smallint DEFAULT 1 NOT NULL;
CREATE TABLE IF NOT EXISTS "#__corkwall_reports" (
  "note_id" bigint NOT NULL,
  "user_id" bigint NOT NULL,
  "reason" varchar(200) DEFAULT '' NOT NULL,
  "created" timestamp without time zone NOT NULL,
  "handled" smallint DEFAULT 0 NOT NULL,
  PRIMARY KEY ("note_id", "user_id")
);
CREATE INDEX "#__corkwall_reports_idx_user_created" ON "#__corkwall_reports" ("user_id", "created");
