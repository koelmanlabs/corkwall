CREATE TABLE IF NOT EXISTS "#__corkwall_favourites" (
  "note_id" bigint NOT NULL,
  "user_id" bigint NOT NULL,
  "created" timestamp without time zone NOT NULL,
  PRIMARY KEY ("note_id", "user_id")
);
CREATE INDEX "#__corkwall_favourites_idx_user" ON "#__corkwall_favourites" ("user_id");
