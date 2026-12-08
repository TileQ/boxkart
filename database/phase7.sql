-- B360 · phase 7 · customers: follow-ups, client accounts, login requests, CRM rules
-- Run once on a database that already has phases 1 to 6. A new installation imports only b360.sql.
SET NAMES utf8mb4;

CREATE TABLE crm_followups (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id  INT UNSIGNED NOT NULL,
  kind       VARCHAR(14) NOT NULL DEFAULT 'followup',
  due_date   DATE NOT NULL,
  note       VARCHAR(300) NOT NULL DEFAULT '',
  status     VARCHAR(6) NOT NULL DEFAULT 'Open',
  outcome    VARCHAR(300) NOT NULL DEFAULT '',
  owner      VARCHAR(100) NOT NULL DEFAULT '',
  done_by    VARCHAR(100) NOT NULL DEFAULT '',
  done_at    DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_fu_client (client_id),
  KEY ix_fu_status (status, due_date),
  CONSTRAINT fk_fu_client FOREIGN KEY (client_id) REFERENCES jw_clients (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- the login a client uses on the client portal
CREATE TABLE client_accounts (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id     INT UNSIGNED NOT NULL,
  login_id      VARCHAR(30) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  status        VARCHAR(10) NOT NULL DEFAULT 'Active',
  must_change   TINYINT(1) NOT NULL DEFAULT 1,
  failed_logins INT UNSIGNED NOT NULL DEFAULT 0,
  locked_until  DATETIME NULL,
  last_login_at DATETIME NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cacc_client (client_id),
  UNIQUE KEY uq_cacc_login (login_id),
  CONSTRAINT fk_cacc_client FOREIGN KEY (client_id) REFERENCES jw_clients (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE login_requests (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  firm       VARCHAR(150) NOT NULL,
  contact    VARCHAR(100) NOT NULL,
  phone      VARCHAR(20) NOT NULL,
  email      VARCHAR(120) NOT NULL DEFAULT '',
  gstin      VARCHAR(20) NOT NULL DEFAULT '',
  city       VARCHAR(80) NOT NULL DEFAULT '',
  trade      VARCHAR(30) NOT NULL DEFAULT '',
  note       VARCHAR(300) NOT NULL DEFAULT '',
  source     VARCHAR(10) NOT NULL DEFAULT 'office',
  status     VARCHAR(10) NOT NULL DEFAULT 'Received',
  reason     VARCHAR(250) NOT NULL DEFAULT '',
  client_id  INT UNSIGNED NULL,
  decided_by VARCHAR(100) NOT NULL DEFAULT '',
  decided_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_lreq_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO counters (name, prefix, use_yymm, pad, next_no) VALUES ('clientlogin', 'B360-', 0, 4, 1001);
INSERT INTO settings (skey, svalue) VALUES
 ('crm_risk_x', '1.5'), ('crm_react_x', '2'), ('crm_react_days', '90'), ('crm_dormant_days', '180'), ('crm_new_days', '30'),
 ('crm_vip_pct', '10'), ('crm_low_margin', '10'), ('crm_growth_pct', '20'), ('crm_growth_months', '3'),
 ('see_ch_box', '1'), ('see_ch_room', '1'), ('see_ch_cutlist', '1'), ('see_ch_drawing', '1'), ('see_ch_m2d', '1'),
 ('see_prices_public', '1'), ('see_mart_rates_public', '0'), ('see_progress', '1'), ('see_invoices', '1'), ('see_mart', '1');
