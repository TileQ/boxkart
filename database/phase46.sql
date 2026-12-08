-- B360 · phase 46 · partner network on the HTML's own screens
-- Run once on a database that already has phases 1 to 44. A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- Partner network on the HTML's own screens: the registration check, its history, and the assignment timeline and messages
ALTER TABLE partners
  ADD COLUMN wa          VARCHAR(20)  NOT NULL DEFAULT '' AFTER phone,
  ADD COLUMN pwork       VARCHAR(200) NOT NULL DEFAULT '' AFTER city,
  ADD COLUMN skills      VARCHAR(300) NOT NULL DEFAULT '' AFTER experience,
  ADD COLUMN portfolio   VARCHAR(200) NOT NULL DEFAULT '' AFTER skills,
  ADD COLUMN chk_id      TINYINT(1)   NOT NULL DEFAULT 0,
  ADD COLUMN chk_port    TINYINT(1)   NOT NULL DEFAULT 0,
  ADD COLUMN chk_cred    TINYINT(1)   NOT NULL DEFAULT 0,
  ADD COLUMN desk_notes  VARCHAR(1000) NOT NULL DEFAULT '',
  ADD COLUMN desk_by     VARCHAR(100) NOT NULL DEFAULT '',
  ADD COLUMN desk_msg    VARCHAR(1000) NOT NULL DEFAULT '',
  ADD COLUMN act_code    VARCHAR(10)  NOT NULL DEFAULT '',
  ADD COLUMN approved_at DATETIME     DEFAULT NULL,
  ADD COLUMN updated_at  DATETIME     DEFAULT NULL;

CREATE TABLE partner_log (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  partner_id INT UNSIGNED NOT NULL,
  at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  who        VARCHAR(100) NOT NULL DEFAULT '',
  t          VARCHAR(200) NOT NULL,
  msg        VARCHAR(1000) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  KEY ix_plog_partner (partner_id),
  CONSTRAINT fk_plog_partner FOREIGN KEY (partner_id) REFERENCES partners (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE partner_jobs
  MODIFY COLUMN brief VARCHAR(2000) NOT NULL DEFAULT '',
  ADD COLUMN client_id     INT UNSIGNED DEFAULT NULL,
  ADD COLUMN submitted_at  DATETIME DEFAULT NULL,
  ADD COLUMN review_by     VARCHAR(100) NOT NULL DEFAULT '',
  ADD COLUMN review_at     DATETIME DEFAULT NULL,
  ADD COLUMN paid_at       DATETIME DEFAULT NULL,
  ADD COLUMN unread_office INT NOT NULL DEFAULT 0,
  ADD KEY ix_pjob_client (client_id);

CREATE TABLE partner_job_log (
  id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  job_id INT UNSIGNED NOT NULL,
  at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  who    VARCHAR(100) NOT NULL DEFAULT '',
  t      VARCHAR(200) NOT NULL,
  msg    VARCHAR(1000) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  KEY ix_pjlog_job (job_id),
  CONSTRAINT fk_pjlog_job FOREIGN KEY (job_id) REFERENCES partner_jobs (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE partner_job_msgs (
  id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  job_id  INT UNSIGNED NOT NULL,
  at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sender  VARCHAR(6) NOT NULL DEFAULT 'b360',
  name    VARCHAR(100) NOT NULL DEFAULT '',
  body    VARCHAR(2000) NOT NULL,
  PRIMARY KEY (id),
  KEY ix_pjmsg_job (job_id),
  CONSTRAINT fk_pjmsg_job FOREIGN KEY (job_id) REFERENCES partner_jobs (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
