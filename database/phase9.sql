-- B360 · phase 9 · public website and client portal
-- Run once on a database that already has phases 1 to 8. A new installation imports only b360.sql.
SET NAMES utf8mb4;

ALTER TABLE orders ADD COLUMN source VARCHAR(10) NOT NULL DEFAULT 'office';

-- drawings, panel lists and photos a client sends with an order
CREATE TABLE order_files (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id   INT UNSIGNED NOT NULL,
  name       VARCHAR(200) NOT NULL,
  stored     VARCHAR(80) NOT NULL,
  size_kb    INT NOT NULL DEFAULT 0,
  by_name    VARCHAR(100) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_ofile_order (order_id),
  CONSTRAINT fk_ofile_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO settings (skey, svalue) VALUES ('site_headline', 'Modular kitchen and wardrobe boxes, made to your size'),
 ('site_intro', 'B360 makes boxes for interior designers, dealers and contractors. Choose a box, give the size, and get a factory price at once.');
