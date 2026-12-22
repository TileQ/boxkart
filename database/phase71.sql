-- Boxkart · phase 71 · Cash flow and budget, machines
-- Five statements. In a tool that runs one statement at a time, run each block on its own.

-- ---------- Block 1 of 5 ----------
CREATE TABLE IF NOT EXISTS fin_budget (
  head VARCHAR(20) NOT NULL,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  updated_by VARCHAR(80) NOT NULL DEFAULT '',
  updated_at DATETIME NULL,
  PRIMARY KEY (head)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 2 of 5 ----------
CREATE TABLE IF NOT EXISTS fin_expenses (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  exp_date DATE NOT NULL,
  head VARCHAR(20) NOT NULL,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  note VARCHAR(120) NOT NULL DEFAULT '',
  by_name VARCHAR(80) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_finexp_date (exp_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 3 of 5 ----------
CREATE TABLE IF NOT EXISTS mc_machines (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(12) NOT NULL,
  name VARCHAR(60) NOT NULL,
  mtype VARCHAR(30) NOT NULL DEFAULT 'Other',
  hrs DECIMAL(4,1) NOT NULL DEFAULT 8,
  shifts TINYINT UNSIGNED NOT NULL DEFAULT 1,
  status VARCHAR(10) NOT NULL DEFAULT 'ok',
  next_service DATE NULL,
  note VARCHAR(160) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY ux_mc_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 4 of 5 ----------
CREATE TABLE IF NOT EXISTS mc_alloc (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  alloc_date DATE NOT NULL,
  machine_id INT UNSIGNED NOT NULL,
  ref VARCHAR(40) NOT NULL,
  hrs DECIMAL(4,1) NOT NULL DEFAULT 0,
  note VARCHAR(120) NOT NULL DEFAULT '',
  by_name VARCHAR(80) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_mcalloc_day (alloc_date, machine_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 5 of 5 ----------
CREATE TABLE IF NOT EXISTS mc_log (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  machine_id INT UNSIGNED NOT NULL,
  log_date DATE NOT NULL,
  kind VARCHAR(20) NOT NULL,
  note VARCHAR(160) NOT NULL DEFAULT '',
  by_name VARCHAR(80) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_mclog_m (machine_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
