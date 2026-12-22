-- Boxkart · phase 75 · Client daily updates
-- One statement.

-- ---------- Block 1 of 1 ----------
CREATE TABLE IF NOT EXISTS client_updates (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id INT UNSIGNED NOT NULL,
  upd_date DATE NOT NULL,
  body TEXT NOT NULL,
  by_name VARCHAR(80) NOT NULL DEFAULT '',
  posts SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  posted_at DATETIME NOT NULL,
  wa_at DATETIME NULL,
  seen_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY ux_cu_day (client_id, upd_date),
  KEY ix_cu_date (upd_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
