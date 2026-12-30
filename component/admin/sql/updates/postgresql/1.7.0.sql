ALTER TABLE "#__corkwall_notes" ADD COLUMN "contact" varchar(20) DEFAULT 'name' NOT NULL;
ALTER TABLE "#__corkwall_notes" ADD COLUMN "phone" varchar(30) DEFAULT '' NOT NULL;
