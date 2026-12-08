-- B360 · phase 8 · Fixio service desk and the partner network
-- Run once on a database that already has phases 1 to 7. A new installation imports only b360.sql.
SET NAMES utf8mb4;

CREATE TABLE fx_teams (
  id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name   VARCHAR(60) NOT NULL,
  branch VARCHAR(60) NOT NULL DEFAULT '',
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE fx_people (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name      VARCHAR(100) NOT NULL,
  phone     VARCHAR(20) NOT NULL DEFAULT '',
  role      VARCHAR(10) NOT NULL DEFAULT 'tech',
  team_id   INT UNSIGNED NULL,
  skills    VARCHAR(200) NOT NULL DEFAULT '',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  CONSTRAINT fk_fxp_team FOREIGN KEY (team_id) REFERENCES fx_teams (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE fx_plans (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name      VARCHAR(80) NOT NULL,
  visits    INT NOT NULL DEFAULT 1,
  months    INT NOT NULL DEFAULT 12,
  price     DECIMAL(12,2) NOT NULL DEFAULT 0,
  included  VARCHAR(400) NOT NULL DEFAULT '',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE fx_contracts (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  plan_id     INT UNSIGNED NULL,
  kind        VARCHAR(10) NOT NULL DEFAULT 'AMC',
  customer    VARCHAR(150) NOT NULL,
  phone       VARCHAR(20) NOT NULL DEFAULT '',
  address     VARCHAR(255) NOT NULL DEFAULT '',
  covers      VARCHAR(200) NOT NULL DEFAULT '',
  start_date  DATE NOT NULL,
  end_date    DATE NOT NULL,
  visits      INT NOT NULL DEFAULT 0,
  price       DECIMAL(12,2) NOT NULL DEFAULT 0,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_fxc_plan FOREIGN KEY (plan_id) REFERENCES fx_plans (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE fx_orders (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  wo_no        VARCHAR(30) NOT NULL,
  customer     VARCHAR(150) NOT NULL,
  phone        VARCHAR(20) NOT NULL DEFAULT '',
  address      VARCHAR(255) NOT NULL DEFAULT '',
  branch       VARCHAR(60) NOT NULL DEFAULT '',
  service      VARCHAR(60) NOT NULL,
  title        VARCHAR(200) NOT NULL DEFAULT '',
  status       VARCHAR(12) NOT NULL DEFAULT 'new',
  visit_date   DATE NULL,
  slot         VARCHAR(30) NOT NULL DEFAULT '',
  team_id      INT UNSIGNED NULL,
  amount       DECIMAL(12,2) NOT NULL DEFAULT 0,
  gst_pct      DECIMAL(5,2) NOT NULL DEFAULT 18,
  warranty_months INT NOT NULL DEFAULT 0,
  checks       VARCHAR(400) NOT NULL DEFAULT '',
  qc_checks    VARCHAR(400) NOT NULL DEFAULT '',
  approval     VARCHAR(250) NOT NULL DEFAULT '',
  cancel_reason VARCHAR(250) NOT NULL DEFAULT '',
  contract_id  INT UNSIGNED NULL,
  order_ref    VARCHAR(40) NOT NULL DEFAULT '',
  completed_at DATETIME NULL,
  created_by   INT UNSIGNED NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_fx_wo (wo_no),
  KEY ix_fx_status (status),
  KEY ix_fx_date (visit_date),
  CONSTRAINT fk_fxo_team FOREIGN KEY (team_id) REFERENCES fx_teams (id) ON DELETE SET NULL,
  CONSTRAINT fk_fxo_contract FOREIGN KEY (contract_id) REFERENCES fx_contracts (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE fx_logs (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id  INT UNSIGNED NOT NULL,
  note      VARCHAR(400) NOT NULL,
  by_name   VARCHAR(100) NOT NULL DEFAULT '',
  logged_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_fxl_order (order_id),
  CONSTRAINT fk_fxl_order FOREIGN KEY (order_id) REFERENCES fx_orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE fx_requests (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  req_no     VARCHAR(30) NOT NULL,
  customer   VARCHAR(150) NOT NULL,
  phone      VARCHAR(20) NOT NULL DEFAULT '',
  address    VARCHAR(255) NOT NULL DEFAULT '',
  service    VARCHAR(60) NOT NULL,
  note       VARCHAR(400) NOT NULL DEFAULT '',
  source     VARCHAR(10) NOT NULL DEFAULT 'office',
  status     VARCHAR(10) NOT NULL DEFAULT 'New',
  answer     VARCHAR(250) NOT NULL DEFAULT '',
  fx_order_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_fx_req (req_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- installation firms that want to work with Fixio
CREATE TABLE fx_partners (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  firm       VARCHAR(150) NOT NULL,
  contact    VARCHAR(100) NOT NULL,
  phone      VARCHAR(20) NOT NULL,
  city       VARCHAR(80) NOT NULL DEFAULT '',
  services   VARCHAR(250) NOT NULL DEFAULT '',
  team_size  INT NOT NULL DEFAULT 1,
  status     VARCHAR(10) NOT NULL DEFAULT 'To check',
  reason     VARCHAR(250) NOT NULL DEFAULT '',
  decided_by VARCHAR(100) NOT NULL DEFAULT '',
  decided_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- the partner network: designers, architects, engineers, QC and site supervisors who take assignments
CREATE TABLE partners (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  partner_no   VARCHAR(20) NOT NULL,
  name         VARCHAR(100) NOT NULL,
  phone        VARCHAR(20) NOT NULL,
  email        VARCHAR(120) NOT NULL DEFAULT '',
  city         VARCHAR(80) NOT NULL DEFAULT '',
  role         VARCHAR(30) NOT NULL DEFAULT 'Designer',
  availability VARCHAR(20) NOT NULL DEFAULT 'Full time',
  experience   VARCHAR(200) NOT NULL DEFAULT '',
  status       VARCHAR(10) NOT NULL DEFAULT 'pending',
  note         VARCHAR(300) NOT NULL DEFAULT '',
  decided_by   VARCHAR(100) NOT NULL DEFAULT '',
  decided_at   DATETIME NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_partner_no (partner_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE partner_jobs (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  job_no     VARCHAR(20) NOT NULL,
  partner_id INT UNSIGNED NOT NULL,
  jtype      VARCHAR(10) NOT NULL DEFAULT 'visit',
  title      VARCHAR(200) NOT NULL,
  ref        VARCHAR(60) NOT NULL DEFAULT '',
  site       VARCHAR(255) NOT NULL DEFAULT '',
  due_date   DATE NULL,
  fee        DECIMAL(12,2) NOT NULL DEFAULT 0,
  status     VARCHAR(12) NOT NULL DEFAULT 'open',
  brief      VARCHAR(500) NOT NULL DEFAULT '',
  report     VARCHAR(800) NOT NULL DEFAULT '',
  review     VARCHAR(300) NOT NULL DEFAULT '',
  rating     TINYINT NOT NULL DEFAULT 0,
  paid       TINYINT(1) NOT NULL DEFAULT 0,
  created_by VARCHAR(100) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  closed_at  DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pjob_no (job_no),
  KEY ix_pjob_partner (partner_id),
  CONSTRAINT fk_pjob_partner FOREIGN KEY (partner_id) REFERENCES partners (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO counters (name, prefix, use_yymm, pad, next_no) VALUES ('fxwo', 'FX-', 1, 3, 1), ('fxreq', 'SR-', 1, 3, 1), ('partner', 'PN-', 0, 3, 1), ('pjob', 'PA-', 1, 3, 1);
INSERT INTO settings (skey, svalue) VALUES ('fx_warranty_months', '12'), ('fx_gst', '18'), ('fx_slots', '9 to 11 am, 11 am to 1 pm, 2 to 4 pm, 4 to 6 pm'), ('fx_branches', 'Coimbatore'), ('fx_services_off', '');
INSERT INTO fx_plans (name, visits, months, price, included) VALUES
 ('Basic care', 2, 12, 0, 'Two visits a year: hinge and channel adjustment, cleaning of hardware, minor touch-ups.'),
 ('Complete care', 4, 12, 0, 'Four visits a year: everything in Basic care, plus replacement of worn hardware at cost and priority visits.');
