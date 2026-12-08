-- B360 · phase 44 · what one client sees
-- Run once on a database that already has phases 1 to 43. A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- What clients see: a change for one client (the default for every client stays in settings)
CREATE TABLE client_vis (
  client_id  INT UNSIGNED NOT NULL,
  vkey       VARCHAR(20) NOT NULL,
  shown      TINYINT(1) NOT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_by VARCHAR(100) NOT NULL DEFAULT '',
  PRIMARY KEY (client_id, vkey)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
