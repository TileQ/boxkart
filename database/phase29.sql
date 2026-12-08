-- B360 · phase 29 · Room Planner and New Project for the client
-- Run once on a database that already has phases 1 to 28. A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- the client's projects (New Project) and the rooms drawn in the Room Planner
CREATE TABLE IF NOT EXISTS portal_projects (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id    INT UNSIGNED NOT NULL,
  pid          VARCHAR(40) NOT NULL,
  name         VARCHAR(100) NOT NULL DEFAULT '',
  client_name  VARCHAR(100) NOT NULL DEFAULT '',
  type         VARCHAR(20) NOT NULL DEFAULT '',
  pincode      VARCHAR(10) NOT NULL DEFAULT '',
  site         VARCHAR(255) NOT NULL DEFAULT '',
  path         VARCHAR(20) NOT NULL DEFAULT '',
  spec_key     VARCHAR(60) NOT NULL DEFAULT '',
  rooms_json   TEXT NULL,
  meta_json    TEXT NULL,
  sort_order   INT NOT NULL DEFAULT 0,
  updated_at   DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY ux_pproj (client_id, pid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS portal_rooms (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id    INT UNSIGNED NOT NULL,
  rid          VARCHAR(40) NOT NULL,
  project_pid  VARCHAR(40) NOT NULL DEFAULT '',
  quote_qid    VARCHAR(40) NOT NULL DEFAULT '',
  name         VARCHAR(100) NOT NULL DEFAULT '',
  type         VARCHAR(20) NOT NULL DEFAULT '',
  x_mm         INT NOT NULL DEFAULT 0,
  y_mm         INT NOT NULL DEFAULT 0,
  h_mm         INT NOT NULL DEFAULT 0,
  wall_at      INT NOT NULL DEFAULT 0,
  top_mm       INT NOT NULL DEFAULT 0,
  walls_on     VARCHAR(60) NOT NULL DEFAULT '',
  boxes        INT NOT NULL DEFAULT 0,
  room_json    MEDIUMTEXT NULL,
  is_active    TINYINT(1) NOT NULL DEFAULT 0,
  sort_order   INT NOT NULL DEFAULT 0,
  updated_at   DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY ux_proom (client_id, rid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
