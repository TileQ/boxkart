-- B360 · phase 52 · Fixio technician app
-- Run once on a database that already has phases 1 to 51. A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- Fixio technician app: sign-in with the technician ID and PIN, the trip and location, checklist, proof, quality check
ALTER TABLE fx_people
  ADD COLUMN failed_logins INT NOT NULL DEFAULT 0,
  ADD COLUMN locked_until  DATETIME DEFAULT NULL,
  ADD COLUMN last_login_at DATETIME DEFAULT NULL;
ALTER TABLE fx_files
  ADD COLUMN kind VARCHAR(10) NOT NULL DEFAULT '';
ALTER TABLE fx_orders
  ADD COLUMN work_start_at DATETIME DEFAULT NULL,
  ADD COLUMN work_end_at   DATETIME DEFAULT NULL,
  ADD COLUMN qc_ok         TINYINT(1) DEFAULT NULL,
  ADD COLUMN qc_notes      VARCHAR(300) NOT NULL DEFAULT '',
  ADD COLUMN qc_at         DATETIME DEFAULT NULL,
  ADD COLUMN qc_by         INT UNSIGNED DEFAULT NULL,
  ADD COLUMN otp_fails     INT NOT NULL DEFAULT 0;
CREATE TABLE fx_track (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id INT UNSIGNED NOT NULL,
  label    VARCHAR(60) NOT NULL DEFAULT '',
  lat      DECIMAL(8,5) NOT NULL,
  lng      DECIMAL(8,5) NOT NULL,
  acc      INT NOT NULL DEFAULT 0,
  by_name  VARCHAR(100) NOT NULL DEFAULT '',
  at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_fxtrack (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Fixio partner (sub-contractor) app: a photo or bill on an extra-work claim
ALTER TABLE fx_files
  ADD COLUMN claim_id INT UNSIGNED DEFAULT NULL;
UPDATE fx_logs SET internal = 1 WHERE note LIKE '%claimed extra work%';
