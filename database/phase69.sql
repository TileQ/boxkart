-- Boxkart · phase 69 · Attendance: check in and check out for the day, with the place
-- One statement.

-- ---------- Block 1 of 1 ----------
CREATE TABLE IF NOT EXISTS att_days (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  att_date DATE NOT NULL,
  in_at DATETIME NOT NULL,
  in_lat DECIMAL(9,6) NULL,
  in_lng DECIMAL(9,6) NULL,
  in_acc INT NULL,
  out_at DATETIME NULL,
  out_lat DECIMAL(9,6) NULL,
  out_lng DECIMAL(9,6) NULL,
  out_acc INT NULL,
  note VARCHAR(200) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  UNIQUE KEY uq_att_user_day (user_id, att_date),
  KEY ix_att_date (att_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
