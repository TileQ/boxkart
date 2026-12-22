-- Boxkart · phase 76 · Material Management, part 1: issue slips to orders and job cards, stock counts
-- Five statements. In a tool that runs one statement at a time, run each block on its own.

-- ---------- Block 1 of 5 ----------
CREATE TABLE IF NOT EXISTS mi_slips (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slip_no VARCHAR(20) NOT NULL,
  slip_date DATE NOT NULL,
  kind VARCHAR(10) NOT NULL DEFAULT 'issue',
  ref_kind VARCHAR(10) NOT NULL DEFAULT 'other',
  ref_no VARCHAR(40) NOT NULL DEFAULT '',
  order_id INT UNSIGNED NULL,
  job_id INT UNSIGNED NULL,
  taken_by VARCHAR(80) NOT NULL DEFAULT '',
  note VARCHAR(160) NOT NULL DEFAULT '',
  amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  by_name VARCHAR(80) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY ux_mi_no (slip_no),
  KEY ix_mi_order (order_id),
  KEY ix_mi_job (job_id),
  KEY ix_mi_date (slip_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 2 of 5 ----------
CREATE TABLE IF NOT EXISTS mi_lines (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slip_id INT UNSIGNED NOT NULL,
  item_id INT UNSIGNED NOT NULL,
  option_id INT UNSIGNED NOT NULL,
  colour VARCHAR(60) NOT NULL DEFAULT '',
  qty DECIMAL(10,2) NOT NULL DEFAULT 0,
  rate DECIMAL(12,2) NOT NULL DEFAULT 0,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY ix_mil_slip (slip_id),
  KEY ix_mil_opt (option_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 3 of 5 ----------
CREATE TABLE IF NOT EXISTS sc_counts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  count_no VARCHAR(20) NOT NULL,
  count_date DATE NOT NULL,
  cat VARCHAR(40) NOT NULL DEFAULT '',
  note VARCHAR(160) NOT NULL DEFAULT '',
  status VARCHAR(10) NOT NULL DEFAULT 'draft',
  diff_value DECIMAL(12,2) NOT NULL DEFAULT 0,
  by_name VARCHAR(80) NOT NULL DEFAULT '',
  posted_by VARCHAR(80) NOT NULL DEFAULT '',
  posted_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY ux_sc_no (count_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 4 of 5 ----------
CREATE TABLE IF NOT EXISTS sc_lines (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  count_id INT UNSIGNED NOT NULL,
  item_id INT UNSIGNED NOT NULL,
  option_id INT UNSIGNED NOT NULL,
  colour VARCHAR(60) NOT NULL DEFAULT '',
  sys_qty DECIMAL(10,2) NOT NULL DEFAULT 0,
  counted DECIMAL(10,2) NULL,
  rate DECIMAL(12,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY ix_scl_count (count_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 5 of 5 ----------
INSERT IGNORE INTO counters (name, prefix, use_yymm, pad, next_no) VALUES ('mi_slip', 'MI-', 1, 3, 1), ('sc_count', 'SC-', 1, 3, 1);
