-- Boxkart · phase 61 · one Material master
-- Five statements. If your tool runs one statement at a time (Railway's Query box), run each block on its own.

-- ---------- Block 1 of 5 ----------
CREATE TABLE IF NOT EXISTS mat_master (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(20) NOT NULL,
  name VARCHAR(160) NOT NULL,
  cat VARCHAR(20) NOT NULL DEFAULT 'other',
  unit VARCHAR(20) NOT NULL DEFAULT 'each',
  buy_rate DECIMAL(12,2) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  note VARCHAR(200) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  updated_by VARCHAR(80) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  UNIQUE KEY uq_mat_code (code),
  KEY ix_mat_cat (cat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 2 of 5 ----------
CREATE TABLE IF NOT EXISTS mat_rate_log (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  material_id INT UNSIGNED NOT NULL,
  old_rate DECIMAL(12,2) NOT NULL DEFAULT 0,
  new_rate DECIMAL(12,2) NOT NULL DEFAULT 0,
  source VARCHAR(20) NOT NULL DEFAULT 'manual',
  ref VARCHAR(160) NOT NULL DEFAULT '',
  by_name VARCHAR(80) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_matlog_mat (material_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 3 of 5 ----------
ALTER TABLE cost_rates ADD COLUMN material_id INT UNSIGNED NULL, ADD COLUMN mat_factor DECIMAL(14,6) NOT NULL DEFAULT 1, ADD KEY ix_cr_mat (material_id);

-- ---------- Block 4 of 5 ----------
ALTER TABLE lib_item_options ADD COLUMN material_id INT UNSIGNED NULL, ADD COLUMN mat_factor DECIMAL(14,6) NOT NULL DEFAULT 1, ADD KEY ix_lio_mat (material_id);

-- ---------- Block 5 of 5 ----------
ALTER TABLE jw_materials ADD COLUMN material_id INT UNSIGNED NULL, ADD COLUMN mat_factor DECIMAL(14,6) NOT NULL DEFAULT 1, ADD KEY ix_jwm_mat (material_id);
