-- B360 · phase 40 · factory step 5: job cards, material allocation, excess pieces, problems
-- Run once on a database that already has phases 1 to 39. A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- Factory step 5: the job card of a box order (inward and handover, log, material allocation, excess pieces) and its problems
ALTER TABLE prod_jobs
  ADD COLUMN created_ms BIGINT NOT NULL DEFAULT 0,
  ADD COLUMN due_ms BIGINT NULL,
  ADD COLUMN priority VARCHAR(8) NOT NULL DEFAULT '',
  ADD COLUMN incharge VARCHAR(40) NOT NULL DEFAULT '',
  ADD COLUMN mat_ok TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN bom_ok TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN plan_ok TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN note VARCHAR(500) NOT NULL DEFAULT '',
  ADD COLUMN inward_ms BIGINT NOT NULL DEFAULT 0,
  ADD COLUMN inward_by VARCHAR(100) NOT NULL DEFAULT '';

CREATE TABLE prod_job_log (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  at_ms    BIGINT NOT NULL,
  txt      VARCHAR(300) NOT NULL,
  by_name  VARCHAR(100) NOT NULL DEFAULT '',
  UNIQUE KEY uq_prod_job_log (order_id, at_ms, txt(120))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE prod_alloc (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_id   INT UNSIGNED NOT NULL,
  uid        VARCHAR(20) NOT NULL,
  code       VARCHAR(40) NOT NULL,
  board_key  VARCHAR(120) NOT NULL DEFAULT '',
  board_name VARCHAR(160) NOT NULL DEFAULT '',
  thk_mm     DECIMAL(5,1) NOT NULL DEFAULT 0,
  sheet_no   INT NOT NULL DEFAULT 0,
  sheet_of   INT NOT NULL DEFAULT 0,
  brand      VARCHAR(40) NOT NULL DEFAULT '',
  batch      VARCHAR(40) NOT NULL DEFAULT '',
  loc        VARCHAR(40) NOT NULL DEFAULT '',
  at_ms      BIGINT NOT NULL DEFAULT 0,
  by_name    VARCHAR(100) NOT NULL DEFAULT '',
  issued_ms  BIGINT NOT NULL DEFAULT 0,
  issued_by  VARCHAR(100) NOT NULL DEFAULT '',
  issued_loc VARCHAR(40) NOT NULL DEFAULT '',
  moved_to   VARCHAR(30) NOT NULL DEFAULT '',
  UNIQUE KEY uq_prod_alloc_code (code),
  KEY ix_prod_alloc_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE prod_alloc_scans (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  alloc_id INT UNSIGNED NOT NULL,
  at_ms    BIGINT NOT NULL,
  by_name  VARCHAR(100) NOT NULL DEFAULT '',
  loc      VARCHAR(40) NOT NULL DEFAULT '',
  ok       TINYINT(1) NOT NULL DEFAULT 1,
  msg      VARCHAR(200) NOT NULL DEFAULT '',
  target   VARCHAR(30) NOT NULL DEFAULT '',
  UNIQUE KEY uq_prod_alloc_scan (alloc_id, at_ms, msg(100))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE prod_excess (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  uid      VARCHAR(20) NOT NULL,
  room     VARCHAR(80) NOT NULL DEFAULT '',
  name     VARCHAR(60) NOT NULL DEFAULT '',
  size     VARCHAR(30) NOT NULL DEFAULT '',
  qty      INT NOT NULL DEFAULT 1,
  at_ms    BIGINT NOT NULL DEFAULT 0,
  by_name  VARCHAR(100) NOT NULL DEFAULT '',
  UNIQUE KEY uq_prod_excess (order_id, uid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE prod_issues (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  uid      VARCHAR(20) NOT NULL,
  n        INT NOT NULL DEFAULT 0,
  kind     VARCHAR(8) NOT NULL DEFAULT '',
  line_no  INT NOT NULL DEFAULT 0,
  part_no  INT NULL,
  box_no   INT NOT NULL DEFAULT 0,
  qty      INT NOT NULL DEFAULT 0,
  txt      VARCHAR(300) NOT NULL DEFAULT '',
  src      VARCHAR(10) NOT NULL DEFAULT '',
  status   VARCHAR(8) NOT NULL DEFAULT 'open',
  answer   VARCHAR(300) NOT NULL DEFAULT '',
  vehicle  VARCHAR(40) NOT NULL DEFAULT '',
  at_ms    BIGINT NOT NULL DEFAULT 0,
  by_name  VARCHAR(100) NOT NULL DEFAULT '',
  UNIQUE KEY uq_prod_issue (order_id, uid),
  KEY ix_prod_issue_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE prod_issue_log (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  issue_id INT UNSIGNED NOT NULL,
  at_ms    BIGINT NOT NULL,
  txt      VARCHAR(200) NOT NULL DEFAULT '',
  by_name  VARCHAR(100) NOT NULL DEFAULT '',
  UNIQUE KEY uq_prod_issue_log (issue_id, at_ms, txt(100))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
