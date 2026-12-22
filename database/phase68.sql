-- Boxkart · phase 68 · Calendar: the teams' own activities
-- One statement.

-- ---------- Block 1 of 1 ----------
CREATE TABLE IF NOT EXISTS cal_events (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  team VARCHAR(10) NOT NULL DEFAULT 'sales',
  kind VARCHAR(10) NOT NULL DEFAULT 'task',
  title VARCHAR(160) NOT NULL,
  ev_date DATE NOT NULL,
  ev_time VARCHAR(5) NOT NULL DEFAULT '',
  note VARCHAR(300) NOT NULL DEFAULT '',
  done_at DATETIME NULL,
  done_by VARCHAR(80) NOT NULL DEFAULT '',
  by_user INT UNSIGNED NULL,
  by_name VARCHAR(80) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_cal_date (ev_date),
  KEY ix_cal_team (team)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
