-- Boxkart · phase 80 · Purchase returns to a supplier, with the debit note
-- Three statements. On Railway run them one block at a time, in this order. Run each block once.

-- ---------- Block 1 of 3 ----------
CREATE TABLE IF NOT EXISTS pur_returns (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ret_no VARCHAR(30) NOT NULL,
  ret_date DATE NOT NULL,
  po_id INT UNSIGNED NOT NULL,
  supplier_id INT UNSIGNED NOT NULL,
  challan VARCHAR(60) NOT NULL DEFAULT '',
  vehicle VARCHAR(40) NOT NULL DEFAULT '',
  note VARCHAR(200) NOT NULL DEFAULT '',
  sub DECIMAL(14,2) NOT NULL DEFAULT 0,
  gst DECIMAL(14,2) NOT NULL DEFAULT 0,
  total DECIMAL(14,2) NOT NULL DEFAULT 0,
  status VARCHAR(10) NOT NULL DEFAULT 'open',
  bill_id INT UNSIGNED NULL,
  settle_ref VARCHAR(80) NOT NULL DEFAULT '',
  settled_at DATETIME NULL,
  settled_by VARCHAR(80) NOT NULL DEFAULT '',
  by_name VARCHAR(80) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY ux_pret_no (ret_no),
  KEY ix_pret_sup (supplier_id, status),
  KEY ix_pret_po (po_id),
  KEY ix_pret_bill (bill_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 2 of 3 ----------
CREATE TABLE IF NOT EXISTS pur_return_lines (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  return_id INT UNSIGNED NOT NULL,
  po_line_id INT UNSIGNED NOT NULL,
  option_id INT UNSIGNED NOT NULL,
  colour VARCHAR(60) NOT NULL DEFAULT '',
  qty DECIMAL(12,2) NOT NULL DEFAULT 0,
  rate DECIMAL(12,2) NOT NULL DEFAULT 0,
  gst_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
  reason VARCHAR(60) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  KEY ix_pretl_ret (return_id),
  KEY ix_pretl_line (po_line_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 3 of 3 ----------
INSERT IGNORE INTO counters (name, prefix, use_yymm, pad, next_no) VALUES ('pur_ret', 'DN-', 1, 3, 1);
