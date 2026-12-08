-- B360 · phase 48 · Fixio office screens on the HTML's own screens (registers)
-- Run once on a database that already has phases 1 to 47. A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- Fixio office screens on the HTML's own screens: what the registers of the HTML keep and the PHP tables lacked
ALTER TABLE fx_people
  ADD COLUMN pin_hash   VARCHAR(255) NOT NULL DEFAULT '',
  ADD COLUMN city       VARCHAR(80)  NOT NULL DEFAULT '',
  ADD COLUMN partner_id INT UNSIGNED DEFAULT NULL,
  ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE fx_teams
  ADD COLUMN lead_id INT UNSIGNED DEFAULT NULL;
ALTER TABLE fx_subs
  ADD COLUMN email      VARCHAR(120) NOT NULL DEFAULT '',
  ADD COLUMN city       VARCHAR(80)  NOT NULL DEFAULT '',
  ADD COLUMN pan        VARCHAR(10)  NOT NULL DEFAULT '',
  ADD COLUMN bank_name  VARCHAR(80)  NOT NULL DEFAULT '',
  ADD COLUMN bank_acc   VARCHAR(20)  NOT NULL DEFAULT '',
  ADD COLUMN bank_ifsc  VARCHAR(11)  NOT NULL DEFAULT '',
  ADD COLUMN note       VARCHAR(200) NOT NULL DEFAULT '',
  ADD COLUMN partner_id INT UNSIGNED DEFAULT NULL;
ALTER TABLE fx_partners
  ADD COLUMN prole     VARCHAR(10)  NOT NULL DEFAULT 'team',
  ADD COLUMN exp_years INT NOT NULL DEFAULT 0,
  ADD COLUMN about     VARCHAR(400) NOT NULL DEFAULT '',
  ADD COLUMN person_id INT UNSIGNED DEFAULT NULL,
  ADD COLUMN sub_id    INT UNSIGNED DEFAULT NULL;
ALTER TABLE fx_contracts
  ADD COLUMN status    VARCHAR(10) NOT NULL DEFAULT 'active',
  ADD COLUMN client_id INT UNSIGNED DEFAULT NULL;
ALTER TABLE fx_requests
  ADD COLUMN under_warranty TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN closed_at      DATETIME DEFAULT NULL;
