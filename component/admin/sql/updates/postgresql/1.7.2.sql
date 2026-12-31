CREATE TABLE IF NOT EXISTS "#__corkwall_responses" (
  "note_id" bigint NOT NULL,
  "user_id" bigint NOT NULL,
  "created" timestamp without time zone NOT NULL,
  PRIMARY KEY ("note_id", "user_id")
);
CREATE INDEX "#__corkwall_responses_idx_user_created" ON "#__corkwall_responses" ("user_id", "created");
