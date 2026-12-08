-- B360 · phase 12 · M2D of HTML v219: site work for designers and partners, the site measurement form, material specification,
--                    box construction and shutter opening on order lines
-- Run once on a database that already has phases 1 to 11. A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- an assignment can go to a network partner or to a B360 designer (a team login), and can belong to an order
ALTER TABLE partner_jobs MODIFY partner_id INT UNSIGNED NULL;
ALTER TABLE partner_jobs ADD COLUMN user_id INT UNSIGNED NULL, ADD COLUMN order_id INT UNSIGNED NULL, ADD KEY ix_pjob_user (user_id), ADD KEY ix_pjob_order (order_id);

ALTER TABLE orders ADD COLUMN spec_json TEXT NULL;
ALTER TABLE order_lines ADD COLUMN construction VARCHAR(60) NOT NULL DEFAULT '', ADD COLUMN opening VARCHAR(40) NOT NULL DEFAULT '';

-- Step 1 · initial site measurement: the site conditions, once per job
CREATE TABLE site_surveys (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  job_id        INT UNSIGNED NOT NULL,
  status        VARCHAR(10) NOT NULL DEFAULT 'draft',
  building_type VARCHAR(40) NOT NULL DEFAULT '',
  work_kind     VARCHAR(20) NOT NULL DEFAULT '',
  floors_total  INT NOT NULL DEFAULT 0,
  floor_working VARCHAR(30) NOT NULL DEFAULT '',
  lift          VARCHAR(12) NOT NULL DEFAULT '',
  wall_type     VARCHAR(40) NOT NULL DEFAULT '',
  r_putty       VARCHAR(12) NOT NULL DEFAULT '',
  r_flooring    VARCHAR(12) NOT NULL DEFAULT '',
  r_ceiling     VARCHAR(12) NOT NULL DEFAULT '',
  r_power       VARCHAR(12) NOT NULL DEFAULT '',
  r_lighting    VARCHAR(12) NOT NULL DEFAULT '',
  r_water       VARCHAR(12) NOT NULL DEFAULT '',
  r_restroom    VARCHAR(12) NOT NULL DEFAULT '',
  r_stay        VARCHAR(12) NOT NULL DEFAULT '',
  night_work    VARCHAR(12) NOT NULL DEFAULT '',
  work_hours    VARCHAR(40) NOT NULL DEFAULT '',
  time_limit    VARCHAR(80) NOT NULL DEFAULT '',
  truck_access  VARCHAR(12) NOT NULL DEFAULT '',
  shutdown      VARCHAR(12) NOT NULL DEFAULT '',
  shutdown_date DATE NULL,
  storage       VARCHAR(12) NOT NULL DEFAULT '',
  note          VARCHAR(500) NOT NULL DEFAULT '',
  by_name       VARCHAR(100) NOT NULL DEFAULT '',
  saved_at      DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_survey_job (job_id),
  CONSTRAINT fk_survey_job FOREIGN KEY (job_id) REFERENCES partner_jobs (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- one row per room: details, condition, walls A to D going round from the door, openings, service points and the list of work
CREATE TABLE survey_rooms (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  survey_id   INT UNSIGNED NOT NULL,
  name        VARCHAR(80) NOT NULL,
  rtype       VARCHAR(30) NOT NULL DEFAULT '',
  layout      VARCHAR(20) NOT NULL DEFAULT '',
  floor_level VARCHAR(30) NOT NULL DEFAULT '',
  ceiling     INT NOT NULL DEFAULT 0,
  slab        INT NOT NULL DEFAULT 0,
  beam        INT NOT NULL DEFAULT 0,
  qty         INT NOT NULL DEFAULT 1,
  flooring    VARCHAR(40) NOT NULL DEFAULT '',
  wall_finish VARCHAR(40) NOT NULL DEFAULT '',
  false_ceil  VARCHAR(12) NOT NULL DEFAULT '',
  fc_height   INT NOT NULL DEFAULT 0,
  remove_old  VARCHAR(12) NOT NULL DEFAULT '',
  elec_ready  VARCHAR(12) NOT NULL DEFAULT '',
  ac_point    VARCHAR(12) NOT NULL DEFAULT '',
  a_len INT NOT NULL DEFAULT 0, a_side CHAR(1) NOT NULL DEFAULT '', a_units TINYINT(1) NOT NULL DEFAULT 0,
  b_len INT NOT NULL DEFAULT 0, b_side CHAR(1) NOT NULL DEFAULT '', b_units TINYINT(1) NOT NULL DEFAULT 0,
  c_len INT NOT NULL DEFAULT 0, c_side CHAR(1) NOT NULL DEFAULT '', c_units TINYINT(1) NOT NULL DEFAULT 0,
  d_len INT NOT NULL DEFAULT 0, d_side CHAR(1) NOT NULL DEFAULT '', d_units TINYINT(1) NOT NULL DEFAULT 0,
  openings    VARCHAR(800) NOT NULL DEFAULT '',
  points      VARCHAR(800) NOT NULL DEFAULT '',
  works       VARCHAR(800) NOT NULL DEFAULT '',
  note        VARCHAR(300) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  KEY ix_sroom_survey (survey_id),
  CONSTRAINT fk_sroom_survey FOREIGN KEY (survey_id) REFERENCES site_surveys (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
