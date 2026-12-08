-- ============================================================
--  B360 · Phase 2 · Quotes and invoices
--  Run this ONCE on a database that already has phase 1 (b360.sql imported earlier).
--  A new installation does not need it: b360.sql already contains everything below.
-- ============================================================
SET NAMES utf8mb4;

-- one quotation or invoice (kind q / i); a number is given only when it is submitted or generated
CREATE TABLE com_docs (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kind           CHAR(1) NOT NULL,                       -- q quotation, i invoice
  doc_no         VARCHAR(40) NULL,
  status         VARCHAR(20) NOT NULL DEFAULT 'draft',   -- q: draft submitted review revise accepted rejected · i: draft generated sent cancelled
  client_id      INT UNSIGNED NOT NULL,
  title          VARCHAR(120) NULL,
  project_ref    VARCHAR(60) NULL,
  from_doc_id    INT UNSIGNED NULL,                      -- the accepted quotation an invoice was made from
  template_id    INT UNSIGNED NULL,
  intro          VARCHAR(300) NULL,
  terms          TEXT NULL,
  notes          VARCHAR(600) NULL,
  terms_name     VARCHAR(80) NULL,
  adv_pct        DECIMAL(5,2) NULL,
  disc_type      VARCHAR(4) NOT NULL DEFAULT 'pct',      -- pct | flat
  disc_value     DECIMAL(14,2) NOT NULL DEFAULT 0,
  disc_name      VARCHAR(80) NULL,
  doc_date       DATE NOT NULL,
  valid_until    DATE NULL,
  due_date       DATE NULL,
  total          DECIMAL(14,2) NOT NULL DEFAULT 0,       -- kept in step with the lines on every save
  shared_at      DATETIME NULL,
  decided_status VARCHAR(20) NULL,
  decided_at     DATETIME NULL,
  decided_by     VARCHAR(100) NULL,
  invoice_doc_id INT UNSIGNED NULL,                      -- the invoice raised from this quotation
  made_by        VARCHAR(100) NULL,
  created_by     INT UNSIGNED NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_com_doc_no (kind, doc_no),
  KEY ix_com_doc_client (client_id),
  KEY ix_com_doc_kind (kind, status),
  CONSTRAINT fk_com_doc_client FOREIGN KEY (client_id) REFERENCES jw_clients (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE com_doc_lines (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  doc_id      INT UNSIGNED NOT NULL,
  ltype       VARCHAR(12) NOT NULL DEFAULT 'box',        -- box material service labour production admin other
  description VARCHAR(160) NOT NULL,
  hsn         VARCHAR(12) NULL,
  qty         DECIMAL(12,3) NOT NULL DEFAULT 1,
  unit        VARCHAR(12) NULL,
  rate        DECIMAL(14,2) NOT NULL DEFAULT 0,
  disc_pct    DECIMAL(5,2) NOT NULL DEFAULT 0,
  gst_pct     DECIMAL(5,2) NOT NULL DEFAULT 18,
  sort_order  INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY ix_com_line_doc (doc_id),
  CONSTRAINT fk_com_line_doc FOREIGN KEY (doc_id) REFERENCES com_docs (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE com_doc_payments (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  doc_id     INT UNSIGNED NOT NULL,
  pay_date   DATE NOT NULL,
  amount     DECIMAL(14,2) NOT NULL,
  mode       VARCHAR(12) NOT NULL DEFAULT 'NEFT',
  reference  VARCHAR(40) NULL,
  by_name    VARCHAR(100) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_com_pay_doc (doc_id),
  CONSTRAINT fk_com_pay_doc FOREIGN KEY (doc_id) REFERENCES com_docs (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE com_doc_logs (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  doc_id    INT UNSIGNED NOT NULL,
  logged_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  who       VARCHAR(100) NULL,
  note      VARCHAR(255) NOT NULL,
  PRIMARY KEY (id),
  KEY ix_com_log_doc (doc_id),
  CONSTRAINT fk_com_log_doc FOREIGN KEY (doc_id) REFERENCES com_docs (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE com_templates (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kind       CHAR(1) NOT NULL,
  name       VARCHAR(60) NOT NULL,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  intro      VARCHAR(300) NULL,
  terms      TEXT NULL,
  notes      VARCHAR(600) NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE com_terms (
  id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name    VARCHAR(80) NOT NULL,
  wording VARCHAR(600) NULL,
  adv_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE com_discounts (
  id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name  VARCHAR(80) NOT NULL,
  dtype VARCHAR(4) NOT NULL DEFAULT 'pct',
  value DECIMAL(14,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO com_templates (kind, name, is_default, intro, terms, notes) VALUES
('q', 'Standard quotation', 1, 'Thank you for your enquiry. Our quotation for the work below.',
 'Prices are valid until the date shown.\nDelivery 15 to 20 working days from the advance.\nInstallation, if listed, excludes civil, electrical and plumbing work.',
 'Sizes are as per the approved drawings. Any change after approval is quoted again.'),
('i', 'Standard tax invoice', 1, '',
 'Payment by bank transfer or UPI to the account shown.\nInterest at 18% a year on payments past the due date.',
 'Goods once delivered and checked are not taken back.');

INSERT INTO com_terms (name, wording, adv_pct) VALUES
('50% advance, balance before dispatch', '50% advance with the order; the balance before dispatch. Prices are ex-factory Coimbatore unless delivery is listed.', 50),
('100% advance', 'Full payment with the order.', 100),
('30 days credit', 'Payment within 30 days of the invoice date.', 0);

INSERT INTO com_discounts (name, dtype, value) VALUES
('Trade discount', 'pct', 5), ('Bulk order (above ₹5 lakh)', 'pct', 8), ('Festive offer', 'flat', 2500);

INSERT INTO settings (skey, svalue) VALUES
('com_gst', '18'), ('com_state', 'Tamil Nadu'), ('com_state_code', '33'), ('com_valid_days', '15'), ('com_due_days', '7'), ('com_max_disc', '15'),
('com_hsn_box', '9403'), ('com_hsn_material', '4412'), ('com_hsn_service', '998397'), ('com_hsn_labour', '998729'), ('com_hsn_production', '998898'), ('com_hsn_admin', '999799'), ('com_hsn_other', '999799'),
('com_q_prefix', 'HMK/QT/'), ('com_i_prefix', 'HMK/INV/'), ('com_q_next', '1'), ('com_i_next', '1'), ('com_pad', '4'), ('com_fy', '1'),
('company_bank', ''), ('company_ifsc', ''), ('company_upi', ''), ('company_web', ''), ('company_whatsapp', ''), ('company_hours', '');
