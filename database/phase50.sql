-- B360 · phase 50 · Fixio work order: schedule and quotation, daily progress, sub-contract, expenses on the HTML's own screen
-- Run once on a database that already has phases 1 to 49. A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- Fixio work order: the day plan of a schedule, and what the HTML keeps for quotations, sub-contracts, payments and expenses
CREATE TABLE fx_quote_days (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  quote_id INT UNSIGNED NOT NULL,
  day_no   INT NOT NULL,
  pdate    DATE DEFAULT NULL,
  crew     INT NOT NULL DEFAULT 0,
  work     VARCHAR(160) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  KEY ix_fxqd_quote (quote_id),
  CONSTRAINT fk_fxqd_quote FOREIGN KEY (quote_id) REFERENCES fx_quotes (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE fx_quotes
  MODIFY COLUMN terms VARCHAR(600) NOT NULL DEFAULT '',
  ADD COLUMN inst_sqft    DECIMAL(10,2) NOT NULL DEFAULT 0,
  ADD COLUMN note_clean   VARCHAR(120) NOT NULL DEFAULT '',
  ADD COLUMN note_sheet   VARCHAR(120) NOT NULL DEFAULT '',
  ADD COLUMN note_deep    VARCHAR(120) NOT NULL DEFAULT '',
  ADD COLUMN travel_place VARCHAR(60)  NOT NULL DEFAULT '',
  ADD COLUMN da_crew      INT NOT NULL DEFAULT 0;
ALTER TABLE fx_sub_jobs
  ADD COLUMN rate      DECIMAL(12,2) NOT NULL DEFAULT 0,
  ADD COLUMN qty       DECIMAL(12,2) NOT NULL DEFAULT 0,
  ADD COLUMN closed_at DATETIME DEFAULT NULL;
ALTER TABLE fx_money
  ADD COLUMN pay_kind VARCHAR(20) NOT NULL DEFAULT '',
  ADD COLUMN pay_mode VARCHAR(20) NOT NULL DEFAULT '',
  ADD COLUMN pay_ref  VARCHAR(40) NOT NULL DEFAULT '',
  ADD COLUMN paid_to  VARCHAR(80) NOT NULL DEFAULT '';
ALTER TABLE fx_files
  ADD COLUMN money_id INT UNSIGNED DEFAULT NULL;
