-- B360 · phase 5 · team logins and roles, orders, order payments
-- Run once on a database that already has phases 1 to 4. A new installation imports only b360.sql.
SET NAMES utf8mb4;

ALTER TABLE users ADD COLUMN phone VARCHAR(20) NOT NULL DEFAULT '';
ALTER TABLE users ADD COLUMN email VARCHAR(120) NOT NULL DEFAULT '';
ALTER TABLE users ADD COLUMN is_supervisor TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE users ADD COLUMN must_change TINYINT(1) NOT NULL DEFAULT 0;

CREATE TABLE orders (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_no      VARCHAR(30) NOT NULL,
  client_id     INT UNSIGNED NOT NULL,
  channel       VARCHAR(10) NOT NULL DEFAULT 'box',
  title         VARCHAR(150) NOT NULL DEFAULT '',
  stage         VARCHAR(12) NOT NULL DEFAULT 'confirm',
  order_date    DATE NOT NULL,
  need_by       DATE NULL,
  site_address  VARCHAR(255) NOT NULL DEFAULT '',
  note          VARCHAR(500) NOT NULL DEFAULT '',
  sub_total     DECIMAL(14,2) NOT NULL DEFAULT 0,
  gst_pct       DECIMAL(5,2) NOT NULL DEFAULT 18,
  gst_amount    DECIMAL(14,2) NOT NULL DEFAULT 0,
  total         DECIMAL(14,2) NOT NULL DEFAULT 0,
  advance_pct   DECIMAL(5,2) NOT NULL DEFAULT 50,
  vehicle_no    VARCHAR(30) NOT NULL DEFAULT '',
  driver        VARCHAR(80) NOT NULL DEFAULT '',
  cancel_reason VARCHAR(250) NOT NULL DEFAULT '',
  approved_at   DATETIME NULL,
  prod_at       DATETIME NULL,
  ready_at      DATETIME NULL,
  dispatched_at DATETIME NULL,
  delivered_at  DATETIME NULL,
  cancelled_at  DATETIME NULL,
  created_by    INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_order_no (order_no),
  KEY ix_order_client (client_id),
  KEY ix_order_stage (stage),
  CONSTRAINT fk_order_client FOREIGN KEY (client_id) REFERENCES jw_clients (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE order_lines (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id    INT UNSIGNED NOT NULL,
  box_id      INT UNSIGNED NULL,
  tier        CHAR(1) NULL,
  w           INT NOT NULL DEFAULT 0,
  h           INT NOT NULL DEFAULT 0,
  d           INT NOT NULL DEFAULT 0,
  description VARCHAR(300) NOT NULL,
  qty         DECIMAL(12,2) NOT NULL DEFAULT 1,
  unit        VARCHAR(12) NOT NULL DEFAULT 'nos',
  rate        DECIMAL(14,2) NOT NULL DEFAULT 0,
  disc_pct    DECIMAL(5,2) NOT NULL DEFAULT 0,
  amount      DECIMAL(14,2) NOT NULL DEFAULT 0,
  sort_order  INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY ix_oline_order (order_id),
  CONSTRAINT fk_oline_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
  CONSTRAINT fk_oline_box FOREIGN KEY (box_id) REFERENCES boxes (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE order_payments (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id   INT UNSIGNED NOT NULL,
  kind       VARCHAR(10) NOT NULL DEFAULT 'receipt',
  amount     DECIMAL(14,2) NOT NULL,
  mode       VARCHAR(20) NOT NULL DEFAULT 'Bank transfer',
  ref_no     VARCHAR(60) NOT NULL DEFAULT '',
  pay_date   DATE NOT NULL,
  status     VARCHAR(12) NOT NULL DEFAULT 'To check',
  note       VARCHAR(250) NOT NULL DEFAULT '',
  checked_by VARCHAR(100) NOT NULL DEFAULT '',
  checked_at DATETIME NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_opay_order (order_id),
  KEY ix_opay_status (status),
  CONSTRAINT fk_opay_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE order_logs (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id  INT UNSIGNED NOT NULL,
  note      VARCHAR(400) NOT NULL,
  by_name   VARCHAR(100) NOT NULL DEFAULT '',
  logged_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_olog_order (order_id),
  CONSTRAINT fk_olog_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO counters (name, prefix, use_yymm, pad, next_no) VALUES ('order', 'ORD-', 1, 3, 1);
INSERT INTO settings (skey, svalue) VALUES ('order_advance_pct', '50'), ('order_gst_pct', '18');
