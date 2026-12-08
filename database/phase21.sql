-- B360 · phase 21 · the client's quote in progress on the Box Units page
-- Run once on a database that already has phases 1 to 20. A new installation imports only b360.sql.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS portal_drafts (
  client_id   INT UNSIGNED NOT NULL,
  data        MEDIUMTEXT NOT NULL,
  updated_at  DATETIME NOT NULL,
  PRIMARY KEY (client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
