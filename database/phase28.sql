-- B360 · phase 28 · team logins of a client firm; the builder's Cost management and Unit management tabs need no new table
-- Run once on a database that already has phases 1 to 27. A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- the people of a client firm who have their own login, each with a role
CREATE TABLE IF NOT EXISTS client_members (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id      INT UNSIGNED NOT NULL,
  account_id     INT UNSIGNED NOT NULL,
  login_id       VARCHAR(40) NOT NULL,
  name           VARCHAR(60) NOT NULL,
  phone          VARCHAR(20) NOT NULL DEFAULT '',
  role           VARCHAR(10) NOT NULL DEFAULT 'viewer',
  password_hash  VARCHAR(255) NOT NULL,
  status         VARCHAR(10) NOT NULL DEFAULT 'Active',
  must_change    TINYINT(1) NOT NULL DEFAULT 1,
  failed_logins  INT UNSIGNED NOT NULL DEFAULT 0,
  locked_until   DATETIME NULL,
  last_login_at  DATETIME NULL,
  created_at     DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY ux_cmem_login (login_id),
  KEY ix_cmem_client (client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
