-- B360 · phase 24 · quotes in tables, the checkout of the Box Units page, and the estimation / revision / quotation / approval steps
-- Run once on a database that already has phases 1 to 23. A new installation imports only b360.sql.
SET NAMES utf8mb4;

ALTER TABLE orders
  ADD COLUMN qf_state VARCHAR(12) NOT NULL DEFAULT '',
  ADD COLUMN est_no VARCHAR(40) NOT NULL DEFAULT '',
  ADD COLUMN est_rev INT NOT NULL DEFAULT 0,
  ADD COLUMN est_at DATETIME NULL,
  ADD COLUMN est_valid DATE NULL,
  ADD COLUMN est_amount DECIMAL(14,2) NULL,
  ADD COLUMN accepted_at DATETIME NULL,
  ADD COLUMN qt_no VARCHAR(40) NOT NULL DEFAULT '',
  ADD COLUMN qt_at DATETIME NULL,
  ADD COLUMN qt_valid DATE NULL,
  ADD COLUMN client_ok_at DATETIME NULL,
  ADD COLUMN client_ok_by VARCHAR(100) NOT NULL DEFAULT '',
  ADD COLUMN po_no VARCHAR(60) NOT NULL DEFAULT '',
  ADD COLUMN site_pincode VARCHAR(10) NOT NULL DEFAULT '',
  ADD COLUMN delivery_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  ADD COLUMN delivery_note VARCHAR(150) NOT NULL DEFAULT '',
  ADD COLUMN gst_intra TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN cgst DECIMAL(12,2) NOT NULL DEFAULT 0,
  ADD COLUMN sgst DECIMAL(12,2) NOT NULL DEFAULT 0,
  ADD COLUMN igst DECIMAL(12,2) NOT NULL DEFAULT 0,
  ADD COLUMN bill_address VARCHAR(255) NOT NULL DEFAULT '',
  ADD COLUMN bill_gstin VARCHAR(20) NOT NULL DEFAULT '',
  ADD COLUMN contact_name VARCHAR(100) NOT NULL DEFAULT '',
  ADD COLUMN contact_phone VARCHAR(30) NOT NULL DEFAULT '',
  ADD COLUMN pay_terms VARCHAR(20) NOT NULL DEFAULT '',
  ADD COLUMN spec_name VARCHAR(100) NOT NULL DEFAULT '';

UPDATE orders SET igst = gst_amount WHERE igst = 0 AND gst_amount > 0;

CREATE TABLE IF NOT EXISTS order_revisions (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id    INT UNSIGNED NOT NULL,
  rev_no      INT NOT NULL DEFAULT 1,
  message     VARCHAR(1000) NOT NULL,
  on_est      VARCHAR(40) NOT NULL DEFAULT '',
  by_name     VARCHAR(100) NOT NULL DEFAULT '',
  created_at  DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY ix_orev_order (order_id),
  CONSTRAINT fk_orev_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- the client's quotes in progress on the Box Units page
CREATE TABLE IF NOT EXISTS portal_quotes (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id   INT UNSIGNED NOT NULL,
  qid         VARCHAR(40) NOT NULL,
  name        VARCHAR(150) NOT NULL DEFAULT '',
  pincode     VARCHAR(10) NOT NULL DEFAULT '',
  spec_name   VARCHAR(100) NOT NULL DEFAULT '',
  spec_edited TINYINT(1) NOT NULL DEFAULT 0,
  spec_json   MEDIUMTEXT NULL,
  meta_json   TEXT NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 0,
  sort_order  INT NOT NULL DEFAULT 0,
  updated_at  DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY ux_pq (client_id, qid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS portal_quote_lines (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  quote_id    INT UNSIGNED NOT NULL,
  lid         VARCHAR(40) NOT NULL DEFAULT '',
  box_code    VARCHAR(20) NOT NULL DEFAULT '',
  h           INT NOT NULL DEFAULT 0,
  w           INT NOT NULL DEFAULT 0,
  d           INT NOT NULL DEFAULT 0,
  fronts      TINYINT(1) NOT NULL DEFAULT 1,
  minifix     TINYINT(1) NOT NULL DEFAULT 0,
  qty         INT NOT NULL DEFAULT 1,
  note        VARCHAR(255) NOT NULL DEFAULT '',
  line_json   MEDIUMTEXT NULL,
  sort_order  INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY ix_pql_quote (quote_id),
  CONSTRAINT fk_pql_quote FOREIGN KEY (quote_id) REFERENCES portal_quotes (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- the client's saved specifications
CREATE TABLE IF NOT EXISTS portal_specs (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id   INT UNSIGNED NOT NULL,
  sid         VARCHAR(40) NOT NULL,
  name        VARCHAR(100) NOT NULL DEFAULT '',
  is_default  TINYINT(1) NOT NULL DEFAULT 0,
  spec_json   MEDIUMTEXT NULL,
  sort_order  INT NOT NULL DEFAULT 0,
  updated_at  DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY ux_ps (client_id, sid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
