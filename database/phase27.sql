-- B360 · phase 27 · chat, support tickets and invoices for the client
-- Run once on a database that already has phases 1 to 26. A new installation imports only b360.sql.
SET NAMES utf8mb4;

ALTER TABLE orders ADD COLUMN pi_no VARCHAR(30) NOT NULL DEFAULT '', ADD COLUMN inv_no VARCHAR(30) NOT NULL DEFAULT '';

-- chat threads and support tickets between a client and B360
CREATE TABLE IF NOT EXISTS portal_threads (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id       INT UNSIGNED NOT NULL,
  kind            VARCHAR(10) NOT NULL DEFAULT 'chat',
  uid             VARCHAR(40) NOT NULL,
  ref_type        VARCHAR(20) NOT NULL DEFAULT '',
  ref_id          VARCHAR(60) NOT NULL DEFAULT '',
  title           VARCHAR(150) NOT NULL DEFAULT '',
  ticket_no       VARCHAR(20) NOT NULL DEFAULT '',
  cat             VARCHAR(20) NOT NULL DEFAULT '',
  prio            VARCHAR(10) NOT NULL DEFAULT '',
  status          VARCHAR(12) NOT NULL DEFAULT 'open',
  client_read_at  DATETIME NULL,
  office_read_at  DATETIME NULL,
  last_at         DATETIME NOT NULL,
  created_at      DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY ux_pth (client_id, kind, uid),
  KEY ix_pth_last (last_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS portal_messages (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  thread_id   INT UNSIGNED NOT NULL,
  uid         VARCHAR(40) NOT NULL,
  from_who    VARCHAR(6) NOT NULL DEFAULT 'me',
  body        TEXT NOT NULL,
  by_name     VARCHAR(100) NOT NULL DEFAULT '',
  created_at  DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY ux_pmsg (thread_id, uid),
  CONSTRAINT fk_pmsg_thread FOREIGN KEY (thread_id) REFERENCES portal_threads (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
