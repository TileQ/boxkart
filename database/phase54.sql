-- B360 · phase 54 · Assisted submission
-- Run once on a database that already has phases 1 to 53. A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- Assisted submission: the office prepares work on a client's account; every step is logged with the staff member's name
CREATE TABLE assist_log (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  user_id   INT UNSIGNED NOT NULL,
  user_name VARCHAR(100) NOT NULL DEFAULT '',
  client_id INT UNSIGNED NOT NULL,
  what      VARCHAR(120) NOT NULL DEFAULT '',
  ref       VARCHAR(40) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  KEY ix_assist_client (client_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE orders
  ADD COLUMN assist_by   INT UNSIGNED DEFAULT NULL,
  ADD COLUMN assist_name VARCHAR(100) NOT NULL DEFAULT '',
  ADD COLUMN assist_at   DATETIME DEFAULT NULL;
