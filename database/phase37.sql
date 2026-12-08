-- B360 · phase 37 · factory step 2: scans of panels and packages
-- Run once on a database that already has phases 1 to 36. A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- Factory step 2: every scan or hand mark of a panel, a package, a box line or a whole order
CREATE TABLE prod_scans (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_id   INT UNSIGNED NOT NULL,
  code       VARCHAR(10) NOT NULL,
  scope      VARCHAR(20) NOT NULL,
  at_ms      BIGINT NOT NULL,
  by_name    VARCHAR(100) NOT NULL DEFAULT '',
  note       VARCHAR(200) NOT NULL DEFAULT '',
  via        VARCHAR(8) NOT NULL DEFAULT 'scan',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_prod_scan (order_id, code, scope, at_ms),
  KEY ix_prod_scan_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
