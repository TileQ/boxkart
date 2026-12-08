-- B360 · phase 11 · Fixio of HTML v219: full booking, schedule and quotation, daily progress, sub-contractors, project profit and loss
-- Run once on a database that already has phases 1 to 10. A new installation imports only b360.sql.
SET NAMES utf8mb4;

ALTER TABLE fx_orders
  ADD COLUMN client_id INT UNSIGNED NULL,
  ADD COLUMN company VARCHAR(150) NOT NULL DEFAULT '',
  ADD COLUMN email VARCHAR(120) NOT NULL DEFAULT '',
  ADD COLUMN site_contact VARCHAR(100) NOT NULL DEFAULT '',
  ADD COLUMN site_phone VARCHAR(20) NOT NULL DEFAULT '',
  ADD COLUMN site_name VARCHAR(150) NOT NULL DEFAULT '',
  ADD COLUMN city VARCHAR(80) NOT NULL DEFAULT '',
  ADD COLUMN pincode VARCHAR(10) NOT NULL DEFAULT '',
  ADD COLUMN map_link VARCHAR(255) NOT NULL DEFAULT '',
  ADD COLUMN floor_no VARCHAR(20) NOT NULL DEFAULT '',
  ADD COLUMN access_note VARCHAR(200) NOT NULL DEFAULT '',
  ADD COLUMN sd_on TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN sd_date DATE NULL,
  ADD COLUMN sd_hours VARCHAR(40) NOT NULL DEFAULT '',
  ADD COLUMN sd_note VARCHAR(200) NOT NULL DEFAULT '',
  ADD COLUMN fac_stay TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN fac_food TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN fac_bath TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN fac_note VARCHAR(200) NOT NULL DEFAULT '',
  ADD COLUMN cad_link VARCHAR(255) NOT NULL DEFAULT '',
  ADD COLUMN sqft DECIMAL(10,2) NOT NULL DEFAULT 0,
  ADD COLUMN source VARCHAR(10) NOT NULL DEFAULT 'office',
  ADD KEY ix_fx_client (client_id);

-- what is to be installed, one line per work, grouped by room
CREATE TABLE fx_works (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id INT UNSIGNED NOT NULL,
  room     VARCHAR(80) NOT NULL DEFAULT '',
  work     VARCHAR(150) NOT NULL,
  wtype    VARCHAR(20) NOT NULL DEFAULT 'Box',
  w        INT NOT NULL DEFAULT 0,
  h        INT NOT NULL DEFAULT 0,
  d        INT NOT NULL DEFAULT 0,
  qty      INT NOT NULL DEFAULT 1,
  sqft     DECIMAL(10,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY ix_fxw_order (order_id),
  CONSTRAINT fk_fxw_order FOREIGN KEY (order_id) REFERENCES fx_orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- the schedule and quotation B360 sends to the client; a revised one is a new version
CREATE TABLE fx_quotes (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id     INT UNSIGNED NOT NULL,
  version      INT NOT NULL DEFAULT 1,
  status       VARCHAR(10) NOT NULL DEFAULT 'draft',
  start_date   DATE NULL,
  days         INT NOT NULL DEFAULT 1,
  skip_sunday  TINYINT(1) NOT NULL DEFAULT 1,
  crew         INT NOT NULL DEFAULT 2,
  plan         TEXT NULL,
  basis        VARCHAR(6) NOT NULL DEFAULT 'sqft',
  rate         DECIMAL(12,2) NOT NULL DEFAULT 0,
  install      DECIMAL(12,2) NOT NULL DEFAULT 0,
  opt_clean    DECIMAL(12,2) NOT NULL DEFAULT 0,
  opt_sheet    DECIMAL(12,2) NOT NULL DEFAULT 0,
  opt_deep     DECIMAL(12,2) NOT NULL DEFAULT 0,
  pick_clean   TINYINT(1) NOT NULL DEFAULT 0,
  pick_sheet   TINYINT(1) NOT NULL DEFAULT 0,
  pick_deep    TINYINT(1) NOT NULL DEFAULT 0,
  travel_km    DECIMAL(10,2) NOT NULL DEFAULT 0,
  km_rate      DECIMAL(10,2) NOT NULL DEFAULT 0,
  stay_nights  INT NOT NULL DEFAULT 0,
  stay_rate    DECIMAL(10,2) NOT NULL DEFAULT 0,
  da_days      INT NOT NULL DEFAULT 0,
  da_rate      DECIMAL(10,2) NOT NULL DEFAULT 0,
  gst_pct      DECIMAL(5,2) NOT NULL DEFAULT 18,
  valid_until  DATE NULL,
  terms        VARCHAR(500) NOT NULL DEFAULT '',
  client_note  VARCHAR(300) NOT NULL DEFAULT '',
  by_name      VARCHAR(100) NOT NULL DEFAULT '',
  sent_at      DATETIME NULL,
  decided_at   DATETIME NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_fxq_order (order_id),
  CONSTRAINT fk_fxq_order FOREIGN KEY (order_id) REFERENCES fx_orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE fx_progress (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id  INT UNSIGNED NOT NULL,
  pdate     DATE NOT NULL,
  day_no    INT NOT NULL DEFAULT 1,
  done      VARCHAR(500) NOT NULL,
  pct       INT NOT NULL DEFAULT 0,
  crew      INT NOT NULL DEFAULT 0,
  issues    VARCHAR(300) NOT NULL DEFAULT '',
  tomorrow  VARCHAR(300) NOT NULL DEFAULT '',
  by_name   VARCHAR(100) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_fxpr_order (order_id),
  CONSTRAINT fk_fxpr_order FOREIGN KEY (order_id) REFERENCES fx_orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE fx_files (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id    INT UNSIGNED NOT NULL,
  progress_id INT UNSIGNED NULL,
  name        VARCHAR(200) NOT NULL,
  stored      VARCHAR(80) NOT NULL,
  size_kb     INT NOT NULL DEFAULT 0,
  by_name     VARCHAR(100) NOT NULL DEFAULT '',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_fxf_order (order_id),
  CONSTRAINT fk_fxf_order FOREIGN KEY (order_id) REFERENCES fx_orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- sub-contractor firms that take Fixio work; each has its own login (ID and PIN)
CREATE TABLE fx_subs (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  login_id      VARCHAR(20) NOT NULL,
  pin_hash      VARCHAR(255) NOT NULL,
  firm          VARCHAR(150) NOT NULL,
  contact       VARCHAR(100) NOT NULL DEFAULT '',
  phone         VARCHAR(20) NOT NULL DEFAULT '',
  gstin         VARCHAR(20) NOT NULL DEFAULT '',
  skills        VARCHAR(250) NOT NULL DEFAULT '',
  crew          INT NOT NULL DEFAULT 1,
  bank          VARCHAR(200) NOT NULL DEFAULT '',
  upi           VARCHAR(80) NOT NULL DEFAULT '',
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  failed_logins INT UNSIGNED NOT NULL DEFAULT 0,
  locked_until  DATETIME NULL,
  last_login_at DATETIME NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_fxs_login (login_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- a work order given to a sub-contractor
CREATE TABLE fx_sub_jobs (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id   INT UNSIGNED NOT NULL,
  sub_id     INT UNSIGNED NOT NULL,
  scope      VARCHAR(500) NOT NULL,
  basis      VARCHAR(10) NOT NULL DEFAULT 'lump',
  amount     DECIMAL(12,2) NOT NULL DEFAULT 0,
  finish_by  DATE NULL,
  status     VARCHAR(10) NOT NULL DEFAULT 'offered',
  note       VARCHAR(250) NOT NULL DEFAULT '',
  by_name    VARCHAR(100) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  decided_at DATETIME NULL,
  done_at    DATETIME NULL,
  PRIMARY KEY (id),
  KEY ix_fxsj_order (order_id),
  KEY ix_fxsj_sub (sub_id),
  CONSTRAINT fk_fxsj_order FOREIGN KEY (order_id) REFERENCES fx_orders (id) ON DELETE CASCADE,
  CONSTRAINT fk_fxsj_sub FOREIGN KEY (sub_id) REFERENCES fx_subs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE fx_claims (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  sub_job_id INT UNSIGNED NOT NULL,
  note       VARCHAR(300) NOT NULL,
  amount     DECIMAL(12,2) NOT NULL,
  status     VARCHAR(10) NOT NULL DEFAULT 'Claimed',
  answer     VARCHAR(250) NOT NULL DEFAULT '',
  decided_by VARCHAR(100) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_fxcl_job (sub_job_id),
  CONSTRAINT fk_fxcl_job FOREIGN KEY (sub_job_id) REFERENCES fx_sub_jobs (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- every rupee on a Fixio project: received from the client, paid to the partner, and other expenses
CREATE TABLE fx_money (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id   INT UNSIGNED NOT NULL,
  kind       VARCHAR(12) NOT NULL,
  head       VARCHAR(40) NOT NULL DEFAULT '',
  amount     DECIMAL(12,2) NOT NULL,
  mdate      DATE NOT NULL,
  sub_job_id INT UNSIGNED NULL,
  note       VARCHAR(250) NOT NULL DEFAULT '',
  by_name    VARCHAR(100) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_fxm_order (order_id),
  CONSTRAINT fk_fxm_order FOREIGN KEY (order_id) REFERENCES fx_orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO counters (name, prefix, use_yymm, pad, next_no) VALUES ('fxsub', 'FXP-', 0, 3, 101);
INSERT INTO settings (skey, svalue) VALUES ('fx_sqft_rate', '45'), ('fx_km_rate', '12'), ('fx_stay_rate', '1200'), ('fx_da_rate', '400'),
 ('fx_terms', 'Material to be at the site before the crew arrives. Power and a clear work area by the client. Extra work is charged separately.');
