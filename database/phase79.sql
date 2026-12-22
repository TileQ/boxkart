-- Boxkart · phase 79 · Calendar notes board and task board; site labour attendance and cost
-- Five statements. On Railway run them one block at a time, in this order. Run each block once.

-- ---------- Block 1 of 5 ----------
ALTER TABLE cal_events
  ADD COLUMN status VARCHAR(12) NOT NULL DEFAULT 'scheduled',
  ADD COLUMN stage VARCHAR(10) NOT NULL DEFAULT '',
  ADD COLUMN priority VARCHAR(6) NOT NULL DEFAULT 'Medium',
  ADD COLUMN category VARCHAR(30) NOT NULL DEFAULT '',
  ADD COLUMN owner VARCHAR(80) NOT NULL DEFAULT '',
  ADD COLUMN client VARCHAR(120) NOT NULL DEFAULT '',
  ADD COLUMN place VARCHAR(80) NOT NULL DEFAULT '',
  ADD COLUMN dept VARCHAR(20) NOT NULL DEFAULT '',
  ADD COLUMN work VARCHAR(120) NOT NULL DEFAULT '',
  ADD COLUMN progress TINYINT UNSIGNED NOT NULL DEFAULT 0,
  ADD COLUMN ref_no VARCHAR(20) NOT NULL DEFAULT '',
  ADD KEY ix_cal_kind (kind, stage);

-- ---------- Block 2 of 5 ----------
UPDATE cal_events SET status = IF(done_at IS NULL, 'scheduled', 'completed'), stage = IF(kind = 'task', IF(done_at IS NULL, 'assigned', 'completed'), ''), progress = IF(kind = 'task' AND done_at IS NOT NULL, 100, 0) WHERE stage = '' AND status = 'scheduled';

-- ---------- Block 3 of 5 ----------
CREATE TABLE IF NOT EXISTS site_att (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  who_kind VARCHAR(4) NOT NULL DEFAULT 'user',
  who_id INT UNSIGNED NOT NULL,
  job_kind VARCHAR(5) NOT NULL DEFAULT 'order',
  job_id INT UNSIGNED NOT NULL,
  job_no VARCHAR(30) NOT NULL DEFAULT '',
  in_at DATETIME NOT NULL,
  in_lat DECIMAL(9,6) NULL,
  in_lng DECIMAL(9,6) NULL,
  in_acc INT NULL,
  out_at DATETIME NULL,
  out_lat DECIMAL(9,6) NULL,
  out_lng DECIMAL(9,6) NULL,
  out_acc INT NULL,
  rate DECIMAL(10,2) NOT NULL DEFAULT 0,
  closed_by VARCHAR(80) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  KEY ix_satt_who (who_kind, who_id, out_at),
  KEY ix_satt_job (job_kind, job_id),
  KEY ix_satt_in (in_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 4 of 5 ----------
CREATE TABLE IF NOT EXISTS site_rates (
  who_kind VARCHAR(4) NOT NULL,
  who_id INT UNSIGNED NOT NULL,
  rate DECIMAL(10,2) NOT NULL DEFAULT 0,
  updated_by VARCHAR(80) NOT NULL DEFAULT '',
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (who_kind, who_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Block 5 of 5 ----------
INSERT IGNORE INTO counters (name, prefix, use_yymm, pad, next_no) VALUES ('cal_task', 'TK-', 0, 4, 1);
