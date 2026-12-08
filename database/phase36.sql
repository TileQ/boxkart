-- B360 · phase 36 · factory step 1: job cards and panels of box orders
-- Run once on a database that already has phases 1 to 35. A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- Factory, panel by panel (step 1): the job card of a box order and its panels, as worked out by the B360 engine
CREATE TABLE prod_jobs (
  order_id   INT UNSIGNED NOT NULL PRIMARY KEY,
  job_no     VARCHAR(30) NOT NULL,
  boxes      INT NOT NULL DEFAULT 0,
  panels     INT NOT NULL DEFAULT 0,
  created_by VARCHAR(100) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_prod_job_no (job_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE prod_panels (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_id  INT UNSIGNED NOT NULL,
  label     VARCHAR(40) NOT NULL,
  pkg_label VARCHAR(40) NOT NULL DEFAULT '',
  line_no   INT NOT NULL DEFAULT 0,
  box_no    INT NOT NULL DEFAULT 0,
  box_code  VARCHAR(40) NOT NULL DEFAULT '',
  part      VARCHAR(80) NOT NULL DEFAULT '',
  len_mm    INT NOT NULL DEFAULT 0,
  wid_mm    INT NOT NULL DEFAULT 0,
  thk_mm    DECIMAL(5,1) NOT NULL DEFAULT 0,
  material  VARCHAR(160) NOT NULL DEFAULT '',
  UNIQUE KEY uq_prod_panel_label (label),
  KEY ix_prod_panel_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
