-- B360 · phase 47 · partner login, full registration, files, measurements, QC checklist
-- Run once on a database that already has phases 1 to 46. A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- Partner login, the full registration form and the partner's work: files, measurements and the QC checklist
ALTER TABLE partners
  MODIFY COLUMN skills    VARCHAR(600) NOT NULL DEFAULT '',
  MODIFY COLUMN portfolio VARCHAR(600) NOT NULL DEFAULT '',
  ADD COLUMN pw_hash       VARCHAR(255) NOT NULL DEFAULT '',
  ADD COLUMN activated_at  DATETIME DEFAULT NULL,
  ADD COLUMN last_login_at DATETIME DEFAULT NULL,
  ADD COLUMN failed_logins INT NOT NULL DEFAULT 0,
  ADD COLUMN locked_until  DATETIME DEFAULT NULL,
  ADD COLUMN agreed_at     DATETIME DEFAULT NULL;

ALTER TABLE partner_jobs
  ADD COLUMN qc_rem VARCHAR(1000) NOT NULL DEFAULT '';

CREATE TABLE partner_files (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  partner_id INT UNSIGNED DEFAULT NULL,
  job_id     INT UNSIGNED DEFAULT NULL,
  kind       VARCHAR(10) NOT NULL,
  name       VARCHAR(160) NOT NULL,
  mime       VARCHAR(80) NOT NULL DEFAULT '',
  size       INT UNSIGNED NOT NULL DEFAULT 0,
  stored     VARCHAR(40) NOT NULL,
  by_name    VARCHAR(100) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_pfile_partner (partner_id),
  KEY ix_pfile_job (job_id),
  CONSTRAINT fk_pfile_partner FOREIGN KEY (partner_id) REFERENCES partners (id) ON DELETE CASCADE,
  CONSTRAINT fk_pfile_job FOREIGN KEY (job_id) REFERENCES partner_jobs (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE partner_job_meas (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  job_id     INT UNSIGNED NOT NULL,
  lab        VARCHAR(60) NOT NULL,
  w          INT UNSIGNED NOT NULL DEFAULT 0,
  h          INT UNSIGNED NOT NULL DEFAULT 0,
  d          INT UNSIGNED NOT NULL DEFAULT 0,
  note       VARCHAR(120) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_pjmeas_job (job_id),
  CONSTRAINT fk_pjmeas_job FOREIGN KEY (job_id) REFERENCES partner_jobs (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE partner_job_qc (
  job_id INT UNSIGNED NOT NULL,
  item   VARCHAR(12) NOT NULL,
  result VARCHAR(4) NOT NULL,
  PRIMARY KEY (job_id, item),
  CONSTRAINT fk_pjqc_job FOREIGN KEY (job_id) REFERENCES partner_jobs (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
