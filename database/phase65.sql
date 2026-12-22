-- Boxkart · phase 65 · Client material store
-- One statement.

-- ---------- Block 1 of 1 ----------
CREATE TABLE IF NOT EXISTS client_mat_moves (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kind VARCHAR(8) NOT NULL,
  ref_type VARCHAR(8) NOT NULL,
  ref_id INT UNSIGNED NOT NULL,
  ref_no VARCHAR(40) NOT NULL DEFAULT '',
  client_id INT UNSIGNED NULL,
  client_name VARCHAR(160) NOT NULL DEFAULT '',
  item VARCHAR(120) NOT NULL,
  unit VARCHAR(20) NOT NULL DEFAULT 'pieces',
  qty DECIMAL(12,2) NOT NULL DEFAULT 0,
  move_date DATE NOT NULL,
  doc_no VARCHAR(60) NOT NULL DEFAULT '',
  note VARCHAR(200) NOT NULL DEFAULT '',
  grn_item_id INT UNSIGNED NULL,
  by_name VARCHAR(80) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cmm_grn (grn_item_id),
  KEY ix_cmm_ref (ref_type, ref_id),
  KEY ix_cmm_client (client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
