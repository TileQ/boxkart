-- Boxkart · phase 64 · a purchase at a new rate asks before it changes the Material master
-- One statement.

-- ---------- Block 1 of 1 ----------
CREATE TABLE IF NOT EXISTS mat_rate_asks (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  material_id INT UNSIGNED NOT NULL,
  old_rate DECIMAL(12,2) NOT NULL DEFAULT 0,
  new_rate DECIMAL(12,2) NOT NULL DEFAULT 0,
  qty DECIMAL(12,2) NOT NULL DEFAULT 0,
  party VARCHAR(60) NOT NULL DEFAULT '',
  ref_no VARCHAR(40) NOT NULL DEFAULT '',
  buy_date DATE NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'pending',
  asked_by VARCHAR(80) NOT NULL DEFAULT '',
  asked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  decided_by VARCHAR(80) NOT NULL DEFAULT '',
  decided_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY ix_mra_mat (material_id),
  KEY ix_mra_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
