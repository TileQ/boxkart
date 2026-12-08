-- B360 · phase 20 · the full box studio: a box with its own 16-line specification, kept on the order line and re-checked by the office
-- Run once on a database that already has phases 1 to 18. A new installation imports only b360.sql.
SET NAMES utf8mb4;

ALTER TABLE order_lines
  ADD COLUMN sku VARCHAR(80) NOT NULL DEFAULT '',
  ADD COLUMN cfg_json MEDIUMTEXT NULL,
  ADD COLUMN spec_json MEDIUMTEXT NULL,
  ADD COLUMN price_src VARCHAR(10) NOT NULL DEFAULT 'table',
  ADD COLUMN price_checked TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN client_rate DECIMAL(12,2) NULL;
