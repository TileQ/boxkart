-- B360 · phase 39 · factory step 4: packing completed per box
-- Run once on a database that already has phases 1 to 38. A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- Factory step 4: a box (or the hardware / excess package) marked "packing completed"
CREATE TABLE prod_box_done (
  order_id  INT UNSIGNED NOT NULL,
  box_label VARCHAR(40) NOT NULL,
  at_ms     BIGINT NOT NULL DEFAULT 0,
  by_name   VARCHAR(100) NOT NULL DEFAULT '',
  PRIMARY KEY (order_id, box_label)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
