-- B360 · phase 26 · pay window, cancel request and change request on Track Orders; Payments and Quotations pages
-- Run once on a database that already has phases 1 to 25. A new installation imports only b360.sql.
SET NAMES utf8mb4;

ALTER TABLE orders ADD COLUMN cancel_req_at DATETIME NULL;

-- a change the client asks for on an order that is not yet cut: new sizes or quantities per line, and a note
CREATE TABLE IF NOT EXISTS order_changes (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id    INT UNSIGNED NOT NULL,
  items_json  MEDIUMTEXT NULL,
  note        VARCHAR(500) NOT NULL DEFAULT '',
  new_total   DECIMAL(14,2) NULL,
  status      VARCHAR(10) NOT NULL DEFAULT 'open',
  answer      VARCHAR(500) NOT NULL DEFAULT '',
  by_name     VARCHAR(100) NOT NULL DEFAULT '',
  created_at  DATETIME NOT NULL,
  closed_by   VARCHAR(100) NOT NULL DEFAULT '',
  closed_at   DATETIME NULL,
  PRIMARY KEY (id),
  KEY ix_ochg_order (order_id),
  CONSTRAINT fk_ochg_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
