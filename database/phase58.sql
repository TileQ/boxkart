-- B360 · phase 58 · Team alerts and WhatsApp messages
-- Run once on a database that already has phases 1 to 57 (phases 55 to 57 have no SQL). A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- Team alerts: what happened, for the people who act on it, with the WhatsApp message ready
CREATE TABLE alert_events (
  id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  roles VARCHAR(120) NOT NULL DEFAULT '',
  title VARCHAR(140) NOT NULL DEFAULT '',
  body  VARCHAR(300) NOT NULL DEFAULT '',
  link  VARCHAR(200) NOT NULL DEFAULT '',
  wa    VARCHAR(700) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  KEY ix_alert_at (at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE users
  ADD COLUMN alerts_seen_at DATETIME DEFAULT NULL;
