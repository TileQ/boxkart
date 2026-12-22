-- Boxkart · phase 70 · People: employees, leave, payroll, responsibilities and reviews, holidays
-- Eight statements. In a tool that runs one statement at a time, run each block on its own.

-- ---------- Block 1 of 8 ----------
CREATE TABLE IF NOT EXISTS hr_employees (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(12) NOT NULL,
  name VARCHAR(120) NOT NULL,
  user_id INT UNSIGNED NULL,
  desig VARCHAR(80) NOT NULL DEFAULT '',
  dept VARCHAR(40) NOT NULL DEFAULT 'Office',
  doj DATE NULL,
  phone VARCHAR(30) NOT NULL DEFAULT '',
  email VARCHAR(120) NOT NULL DEFAULT '',
  ctc DECIMAL(12,2) NOT NULL DEFAULT 0,
  has_pf TINYINT(1) NOT NULL DEFAULT 1,
  has_esi TINYINT(1) NOT NULL DEFAULT 0,
  emergency VARCHAR(120) NOT NULL DEFAULT '',
  status VARCHAR(10) NOT NULL DEFAULT 'active',
  dol DATE NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_hremp_code (code),
  KEY ix_hremp_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 2 of 8 ----------
CREATE TABLE IF NOT EXISTS hr_leaves (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  emp_id INT UNSIGNED NOT NULL,
  ltype VARCHAR(4) NOT NULL,
  from_date DATE NOT NULL,
  to_date DATE NOT NULL,
  half TINYINT(1) NOT NULL DEFAULT 0,
  days DECIMAL(5,1) NOT NULL DEFAULT 0,
  reason VARCHAR(200) NOT NULL DEFAULT '',
  status VARCHAR(10) NOT NULL DEFAULT 'pending',
  decided_by VARCHAR(80) NOT NULL DEFAULT '',
  decided_note VARCHAR(200) NOT NULL DEFAULT '',
  decided_at DATETIME NULL,
  by_name VARCHAR(80) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_hrleave_emp (emp_id),
  KEY ix_hrleave_dates (from_date, to_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 3 of 8 ----------
CREATE TABLE IF NOT EXISTS hr_payroll (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ym CHAR(7) NOT NULL,
  finalised_at DATETIME NOT NULL,
  finalised_by VARCHAR(80) NOT NULL DEFAULT '',
  paid_at DATETIME NULL,
  paid_by VARCHAR(80) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  UNIQUE KEY uq_hrpay_ym (ym)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 4 of 8 ----------
CREATE TABLE IF NOT EXISTS hr_payroll_rows (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  payroll_id INT UNSIGNED NOT NULL,
  emp_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  dept VARCHAR(40) NOT NULL DEFAULT '',
  ctc DECIMAL(12,2) NOT NULL DEFAULT 0,
  work_days DECIMAL(5,1) NOT NULL DEFAULT 0,
  present DECIMAL(5,1) NULL,
  paid_leave DECIMAL(5,1) NOT NULL DEFAULT 0,
  lop DECIMAL(5,1) NOT NULL DEFAULT 0,
  pay_days DECIMAL(5,1) NOT NULL DEFAULT 0,
  gross DECIMAL(12,2) NOT NULL DEFAULT 0,
  pf DECIMAL(12,2) NOT NULL DEFAULT 0,
  esi DECIMAL(12,2) NOT NULL DEFAULT 0,
  other DECIMAL(12,2) NOT NULL DEFAULT 0,
  net DECIMAL(12,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY ix_hrpayrow_run (payroll_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 5 of 8 ----------
CREATE TABLE IF NOT EXISTS hr_pay_adj (
  ym CHAR(7) NOT NULL,
  emp_id INT UNSIGNED NOT NULL,
  lop DECIMAL(5,1) NOT NULL DEFAULT 0,
  other DECIMAL(12,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (ym, emp_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 6 of 8 ----------
CREATE TABLE IF NOT EXISTS hr_kras (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  emp_id INT UNSIGNED NOT NULL,
  title VARCHAR(160) NOT NULL,
  weight DECIMAL(5,1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY ix_hrkra_emp (emp_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 7 of 8 ----------
CREATE TABLE IF NOT EXISTS hr_reviews (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  emp_id INT UNSIGNED NOT NULL,
  period VARCHAR(20) NOT NULL DEFAULT '',
  score DECIMAL(3,2) NOT NULL DEFAULT 0,
  detail VARCHAR(600) NOT NULL DEFAULT '',
  note VARCHAR(300) NOT NULL DEFAULT '',
  by_name VARCHAR(80) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_hrrev_emp (emp_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 8 of 8 ----------
CREATE TABLE IF NOT EXISTS hr_holidays (
  hol_date DATE NOT NULL,
  name VARCHAR(80) NOT NULL,
  PRIMARY KEY (hol_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
