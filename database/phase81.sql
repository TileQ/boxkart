-- Boxkart · phase 81 · Supplier quotes and the price comparison
-- One statement.

-- ---------- Block 1 of 1 ----------
CREATE TABLE IF NOT EXISTS pur_quotes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  supplier_id INT UNSIGNED NOT NULL,
  option_id INT UNSIGNED NOT NULL,
  rate DECIMAL(12,2) NOT NULL DEFAULT 0,
  gst_pct DECIMAL(5,2) NOT NULL DEFAULT 18,
  moq DECIMAL(12,2) NOT NULL DEFAULT 0,
  lead_days SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  quote_date DATE NOT NULL,
  valid_till DATE NULL,
  note VARCHAR(160) NOT NULL DEFAULT '',
  by_name VARCHAR(80) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_pq_opt (option_id, supplier_id, quote_date),
  KEY ix_pq_sup (supplier_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
