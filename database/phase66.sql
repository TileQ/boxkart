-- Boxkart · phase 66 · Purchasing: suppliers, purchase orders, goods received, supplier bills and payments
-- Eight statements. In a tool that runs one statement at a time (Railway's Query box), run each block on its own.

-- ---------- Block 1 of 8 ----------
CREATE TABLE IF NOT EXISTS pur_suppliers (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(20) NOT NULL,
  name VARCHAR(140) NOT NULL,
  contact VARCHAR(100) NOT NULL DEFAULT '',
  phone VARCHAR(30) NOT NULL DEFAULT '',
  email VARCHAR(120) NOT NULL DEFAULT '',
  gstin VARCHAR(20) NOT NULL DEFAULT '',
  state VARCHAR(60) NOT NULL DEFAULT '',
  address VARCHAR(300) NOT NULL DEFAULT '',
  credit_days INT NOT NULL DEFAULT 0,
  supplies VARCHAR(200) NOT NULL DEFAULT '',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pursup_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 2 of 8 ----------
CREATE TABLE IF NOT EXISTS pur_orders (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  po_no VARCHAR(30) NOT NULL,
  po_date DATE NOT NULL,
  supplier_id INT UNSIGNED NOT NULL,
  expected_date DATE NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'draft',
  note VARCHAR(300) NOT NULL DEFAULT '',
  by_name VARCHAR(80) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_purpo_no (po_no),
  KEY ix_purpo_sup (supplier_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 3 of 8 ----------
CREATE TABLE IF NOT EXISTS pur_order_lines (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  po_id INT UNSIGNED NOT NULL,
  option_id INT UNSIGNED NULL,
  colour VARCHAR(60) NOT NULL DEFAULT '',
  item_text VARCHAR(200) NOT NULL DEFAULT '',
  unit VARCHAR(20) NOT NULL DEFAULT 'piece',
  qty DECIMAL(12,2) NOT NULL DEFAULT 0,
  rate DECIMAL(12,2) NOT NULL DEFAULT 0,
  gst_pct DECIMAL(5,2) NOT NULL DEFAULT 18,
  PRIMARY KEY (id),
  KEY ix_purpol_po (po_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 4 of 8 ----------
CREATE TABLE IF NOT EXISTS pur_grn (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  grn_no VARCHAR(30) NOT NULL,
  po_id INT UNSIGNED NOT NULL,
  grn_date DATE NOT NULL,
  doc_no VARCHAR(60) NOT NULL DEFAULT '',
  expenses DECIMAL(12,2) NOT NULL DEFAULT 0,
  note VARCHAR(200) NOT NULL DEFAULT '',
  by_name VARCHAR(80) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_purgrn_no (grn_no),
  KEY ix_purgrn_po (po_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 5 of 8 ----------
CREATE TABLE IF NOT EXISTS pur_grn_lines (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  grn_id INT UNSIGNED NOT NULL,
  po_line_id INT UNSIGNED NOT NULL,
  qty DECIMAL(12,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY ix_purgrnl_grn (grn_id),
  KEY ix_purgrnl_line (po_line_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 6 of 8 ----------
CREATE TABLE IF NOT EXISTS pur_bills (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  supplier_id INT UNSIGNED NOT NULL,
  po_id INT UNSIGNED NULL,
  bill_no VARCHAR(60) NOT NULL,
  bill_date DATE NOT NULL,
  due_date DATE NULL,
  amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  note VARCHAR(200) NOT NULL DEFAULT '',
  by_name VARCHAR(80) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_purbill_sup (supplier_id),
  KEY ix_purbill_po (po_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 7 of 8 ----------
CREATE TABLE IF NOT EXISTS pur_payments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  bill_id INT UNSIGNED NOT NULL,
  pay_date DATE NOT NULL,
  amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  mode VARCHAR(20) NOT NULL DEFAULT 'Bank transfer',
  ref_no VARCHAR(60) NOT NULL DEFAULT '',
  by_name VARCHAR(80) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_purpay_bill (bill_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 8 of 8 ----------
INSERT IGNORE INTO counters (name, prefix, use_yymm, pad, next_no) VALUES ('pur_po', 'PO-', 1, 3, 1), ('pur_grn', 'PGRN-', 1, 3, 1), ('pur_sup', 'SUP-', 0, 3, 1);
