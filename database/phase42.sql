-- B360 · phase 42 · site ready confirmation, site marks of the job card
-- Run once on a database that already has phases 1 to 40 (phase 41 had no SQL). A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- Delivery: the client confirms the site is ready; the job card's site inward and installation marks per panel
ALTER TABLE orders
  ADD COLUMN site_day DATE NULL,
  ADD COLUMN site_slot VARCHAR(4) NOT NULL DEFAULT '',
  ADD COLUMN site_person VARCHAR(60) NOT NULL DEFAULT '',
  ADD COLUMN site_phone VARCHAR(15) NOT NULL DEFAULT '',
  ADD COLUMN site_floor VARCHAR(30) NOT NULL DEFAULT '',
  ADD COLUMN site_lift VARCHAR(8) NOT NULL DEFAULT '',
  ADD COLUMN site_road VARCHAR(8) NOT NULL DEFAULT '',
  ADD COLUMN site_unload VARCHAR(8) NOT NULL DEFAULT '',
  ADD COLUMN site_note VARCHAR(300) NOT NULL DEFAULT '',
  ADD COLUMN site_ready_at DATETIME NULL,
  ADD COLUMN site_ready_by VARCHAR(100) NOT NULL DEFAULT '';

CREATE TABLE prod_panel_site (
  order_id INT UNSIGNED NOT NULL,
  pid      VARCHAR(20) NOT NULL,
  kind     VARCHAR(6) NOT NULL,
  state    VARCHAR(12) NOT NULL DEFAULT '',
  at_ms    BIGINT NOT NULL DEFAULT 0,
  by_name  VARCHAR(100) NOT NULL DEFAULT '',
  PRIMARY KEY (order_id, pid, kind)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
