-- B360 · phase 49 · Fixio work order on the HTML's own screen
-- Run once on a database that already has phases 1 to 48. A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- Fixio work order on the HTML's own screen: who does the job, the customer's code, payment state, a new date asked, the booking's first wishes
ALTER TABLE fx_orders
  ADD COLUMN tech_id      INT UNSIGNED DEFAULT NULL,
  ADD COLUMN sup_id       INT UNSIGNED DEFAULT NULL,
  ADD COLUMN qc_id        INT UNSIGNED DEFAULT NULL,
  ADD COLUMN svc_list     VARCHAR(300) NOT NULL DEFAULT '',
  ADD COLUMN pref_date    DATE DEFAULT NULL,
  ADD COLUMN pref_slot    VARCHAR(30) NOT NULL DEFAULT '',
  ADD COLUMN notes        VARCHAR(600) NOT NULL DEFAULT '',
  ADD COLUMN approve_code VARCHAR(8)  NOT NULL DEFAULT '',
  ADD COLUMN approved_by  VARCHAR(10) NOT NULL DEFAULT '',
  ADD COLUMN rating       TINYINT NOT NULL DEFAULT 0,
  ADD COLUMN feedback     VARCHAR(400) NOT NULL DEFAULT '',
  ADD COLUMN pay_state    VARCHAR(10) NOT NULL DEFAULT '',
  ADD COLUMN pay_mode     VARCHAR(20) NOT NULL DEFAULT '',
  ADD COLUMN pay_ref      VARCHAR(40) NOT NULL DEFAULT '',
  ADD COLUMN pay_at       DATETIME DEFAULT NULL,
  ADD COLUMN rq_date      DATE DEFAULT NULL,
  ADD COLUMN rq_slot      VARCHAR(30) NOT NULL DEFAULT '',
  ADD COLUMN rq_why       VARCHAR(200) NOT NULL DEFAULT '',
  ADD COLUMN sd_from      VARCHAR(10) NOT NULL DEFAULT '',
  ADD COLUMN sd_to        VARCHAR(10) NOT NULL DEFAULT '',
  ADD KEY ix_fxo_tech (tech_id);
