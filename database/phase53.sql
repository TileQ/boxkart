-- B360 · phase 53 · Room Planner record for site visits
-- Run once on a database that already has phases 1 to 52. A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- Room Planner record of a site visit: the rooms a partner draws at the site, kept with the assignment
CREATE TABLE partner_job_rooms (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  job_id     INT UNSIGNED NOT NULL,
  rid        VARCHAR(40) NOT NULL,
  name       VARCHAR(100) NOT NULL DEFAULT '',
  type       VARCHAR(20) NOT NULL DEFAULT '',
  x_mm       INT NOT NULL DEFAULT 0,
  y_mm       INT NOT NULL DEFAULT 0,
  h_mm       INT NOT NULL DEFAULT 0,
  walls_on   VARCHAR(60) NOT NULL DEFAULT '',
  openings   INT NOT NULL DEFAULT 0,
  boxes      INT NOT NULL DEFAULT 0,
  room_json  MEDIUMTEXT DEFAULT NULL,
  is_active  TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY ux_pjroom (job_id, rid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE partner_jobs
  ADD COLUMN rp_at DATETIME DEFAULT NULL,
  ADD COLUMN cp_at DATETIME DEFAULT NULL;
ALTER TABLE partner_job_meas
  ADD COLUMN from_rp TINYINT(1) NOT NULL DEFAULT 0;

-- Step 1 of a site visit on the HTML's own form: the lists of a room, and room for the HTML's answers
CREATE TABLE survey_openings (
  id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  room_id INT UNSIGNED NOT NULL,
  otype   VARCHAR(30) NOT NULL DEFAULT '',
  wall    VARCHAR(6) NOT NULL DEFAULT '',
  pos_mm  INT NOT NULL DEFAULT 0,
  w_mm    INT NOT NULL DEFAULT 0,
  h_mm    INT NOT NULL DEFAULT 0,
  bl_mm   INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY ix_svopen (room_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE survey_points (
  id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  room_id INT UNSIGNED NOT NULL,
  pkind   VARCHAR(12) NOT NULL DEFAULT '',
  wall    VARCHAR(6) NOT NULL DEFAULT '',
  pos_mm  INT NOT NULL DEFAULT 0,
  hff_mm  INT NOT NULL DEFAULT 0,
  size    VARCHAR(60) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  KEY ix_svpt (room_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE survey_works (
  id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  room_id INT UNSIGNED NOT NULL,
  name    VARCHAR(50) NOT NULL DEFAULT '',
  wall    VARCHAR(6) NOT NULL DEFAULT '',
  w_mm    INT NOT NULL DEFAULT 0,
  h_mm    INT NOT NULL DEFAULT 0,
  d_mm    INT NOT NULL DEFAULT 0,
  qty     INT NOT NULL DEFAULT 1,
  shutter VARCHAR(40) NOT NULL DEFAULT '',
  inside  VARCHAR(40) NOT NULL DEFAULT '',
  remarks VARCHAR(100) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  KEY ix_svwk (room_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE site_surveys
  MODIFY night_work   VARCHAR(20) NOT NULL DEFAULT '',
  MODIFY truck_access VARCHAR(20) NOT NULL DEFAULT '',
  MODIFY storage      VARCHAR(20) NOT NULL DEFAULT '',
  ADD COLUMN shutdown_at DATETIME DEFAULT NULL;
ALTER TABLE survey_rooms
  MODIFY false_ceil VARCHAR(20) NOT NULL DEFAULT '',
  MODIFY remove_old VARCHAR(20) NOT NULL DEFAULT '',
  MODIFY elec_ready VARCHAR(20) NOT NULL DEFAULT '',
  MODIFY ac_point   VARCHAR(20) NOT NULL DEFAULT '';
