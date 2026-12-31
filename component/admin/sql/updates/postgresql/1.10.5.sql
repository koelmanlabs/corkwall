CREATE TABLE IF NOT EXISTS "#__corkwall_mails" (
  "type" varchar(20) NOT NULL,
  "language" varchar(7) NOT NULL,
  "subject" varchar(255) DEFAULT NULL,
  "intro" text DEFAULT NULL,
  "outro" text DEFAULT NULL,
  "button" varchar(100) DEFAULT NULL,
  PRIMARY KEY ("type", "language")
);
