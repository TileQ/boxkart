-- B360 · phase 31 · Cutlist Pro for the client
-- Run once on a database that already has phases 1 to 29 (phase 30 had no SQL). A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- the panel list the client is working on in Cutlist Pro (boards, panels, kerf, trim, delivery choice)
CREATE TABLE IF NOT EXISTS portal_cutlists (
  client_id   INT UNSIGNED NOT NULL,
  name        VARCHAR(100) NOT NULL DEFAULT '',
  boards      INT NOT NULL DEFAULT 0,
  panels      INT NOT NULL DEFAULT 0,
  cut_json    MEDIUMTEXT NULL,
  updated_at  DATETIME NOT NULL,
  PRIMARY KEY (client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
