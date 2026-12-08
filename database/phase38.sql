-- B360 · phase 38 · factory step 3: production runs, offcuts, part sizes
-- Run once on a database that already has phases 1 to 37. A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- Factory step 3: production runs (orders cut together), the offcut library, and the part sizes the factory often cuts
CREATE TABLE prod_runs (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  run_no      VARCHAR(12) NOT NULL,
  released_at DATETIME NOT NULL,
  at_ms       BIGINT NOT NULL DEFAULT 0,
  by_name     VARCHAR(100) NOT NULL DEFAULT '',
  sheets      INT NOT NULL DEFAULT 0,
  sep_sheets  INT NOT NULL DEFAULT 0,
  pieces      INT NOT NULL DEFAULT 0,
  yield_pct   INT NOT NULL DEFAULT 0,
  off_used    INT NOT NULL DEFAULT 0,
  off_added   INT NOT NULL DEFAULT 0,
  parts_m2    DECIMAL(10,2) NOT NULL DEFAULT 0,
  est_sheets  DECIMAL(10,1) NOT NULL DEFAULT 0,
  act_sheets  INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_prod_run_no (run_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE prod_run_orders (
  run_id   INT UNSIGNED NOT NULL,
  order_id INT UNSIGNED NOT NULL,
  sort_no  INT NOT NULL DEFAULT 0,
  PRIMARY KEY (run_id, order_id),
  UNIQUE KEY uq_prod_run_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE prod_offcuts (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code       VARCHAR(12) NOT NULL,
  board_key  VARCHAR(120) NOT NULL,
  board_name VARCHAR(160) NOT NULL DEFAULT '',
  thk_mm     DECIMAL(5,1) NOT NULL DEFAULT 0,
  grain      TINYINT(1) NOT NULL DEFAULT 0,
  len_mm     INT NOT NULL DEFAULT 0,
  wid_mm     INT NOT NULL DEFAULT 0,
  src_run    VARCHAR(12) NOT NULL DEFAULT '',
  status     VARCHAR(6) NOT NULL DEFAULT 'stock',
  used_run   VARCHAR(12) NOT NULL DEFAULT '',
  at_ms      BIGINT NOT NULL DEFAULT 0,
  used_ms    BIGINT NOT NULL DEFAULT 0,
  gone_ms    BIGINT NOT NULL DEFAULT 0,
  gone_by    VARCHAR(100) NOT NULL DEFAULT '',
  UNIQUE KEY uq_prod_offcut_code (code),
  KEY ix_prod_offcut_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE prod_part_sizes (
  len_mm INT NOT NULL,
  wid_mm INT NOT NULL,
  times  INT NOT NULL DEFAULT 0,
  PRIMARY KEY (len_mm, wid_mm)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
