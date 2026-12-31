-- The same tables as in 1.10.6, for sites that had a test version with 1.10.7 first.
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

CREATE TABLE IF NOT EXISTS "#__corkwall_tries" (
  "id" serial NOT NULL,
  "note_id" bigint NOT NULL,
  "user_id" bigint NOT NULL,
  "created" timestamp without time zone NOT NULL,
  PRIMARY KEY ("id")
);
