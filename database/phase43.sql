-- B360 · phase 43 · enquiries from the public site
-- Run once on a database that already has phases 1 to 42. A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- Enquiries from "Talk to us" on the public site
CREATE TABLE enquiries (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  enq_no     VARCHAR(20) NOT NULL,
  name       VARCHAR(100) NOT NULL,
  phone      VARCHAR(15) NOT NULL,
  email      VARCHAR(120) NOT NULL DEFAULT '',
  city       VARCHAR(80) NOT NULL DEFAULT '',
  topic      VARCHAR(40) NOT NULL DEFAULT '',
  message    VARCHAR(600) NOT NULL DEFAULT '',
  status     VARCHAR(10) NOT NULL DEFAULT 'new',
  note       VARCHAR(300) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  updated_by VARCHAR(100) NOT NULL DEFAULT '',
  UNIQUE KEY uq_enq_no (enq_no),
  KEY ix_enq_status (status),
  KEY ix_enq_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
