-- B360 · phase 6 · production, packing, labels, dispatch loads and site work
-- Run once on a database that already has phases 1 to 5. A new installation imports only b360.sql.
SET NAMES utf8mb4;

ALTER TABLE orders ADD COLUMN plan_start DATE NULL;
ALTER TABLE orders ADD COLUMN plan_end DATE NULL;
ALTER TABLE orders ADD COLUMN priority VARCHAR(10) NOT NULL DEFAULT 'Normal';
ALTER TABLE orders ADD COLUMN fitting TINYINT(1) NOT NULL DEFAULT 0;

-- a dispatch load: one vehicle trip with some or all pieces of an order
CREATE TABLE order_loads (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id      INT UNSIGNED NOT NULL,
  load_no       VARCHAR(30) NOT NULL,
  vehicle_no    VARCHAR(30) NOT NULL DEFAULT '',
  driver        VARCHAR(80) NOT NULL DEFAULT '',
  note          VARCHAR(250) NOT NULL DEFAULT '',
  dispatched_at DATETIME NOT NULL,
  received_at   DATETIME NULL,
  received_by   VARCHAR(100) NOT NULL DEFAULT '',
  by_name       VARCHAR(100) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  UNIQUE KEY uq_load_no (load_no),
  KEY ix_load_order (order_id),
  CONSTRAINT fk_load_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- one row for every physical piece of an order; station is how far it has got in the factory
CREATE TABLE order_pieces (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id    INT UNSIGNED NOT NULL,
  line_id     INT UNSIGNED NULL,
  code        VARCHAR(40) NOT NULL,
  description VARCHAR(300) NOT NULL,
  station     TINYINT NOT NULL DEFAULT 0,
  package_no  VARCHAR(20) NOT NULL DEFAULT '',
  recuts      INT NOT NULL DEFAULT 0,
  load_id     INT UNSIGNED NULL,
  site_status VARCHAR(10) NOT NULL DEFAULT '',
  fixed_at    DATETIME NULL,
  updated_at  DATETIME NULL,
  updated_by  VARCHAR(100) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  UNIQUE KEY uq_piece_code (code),
  KEY ix_piece_order (order_id),
  KEY ix_piece_load (load_id),
  CONSTRAINT fk_piece_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
  CONSTRAINT fk_piece_load FOREIGN KEY (load_id) REFERENCES order_loads (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE order_problems (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id   INT UNSIGNED NOT NULL,
  piece_id   INT UNSIGNED NULL,
  place      VARCHAR(10) NOT NULL DEFAULT 'factory',
  kind       VARCHAR(30) NOT NULL,
  note       VARCHAR(300) NOT NULL DEFAULT '',
  status     VARCHAR(10) NOT NULL DEFAULT 'Open',
  answer     VARCHAR(300) NOT NULL DEFAULT '',
  raised_by  VARCHAR(100) NOT NULL DEFAULT '',
  raised_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  closed_by  VARCHAR(100) NOT NULL DEFAULT '',
  closed_at  DATETIME NULL,
  PRIMARY KEY (id),
  KEY ix_prob_order (order_id),
  KEY ix_prob_status (status),
  CONSTRAINT fk_prob_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
  CONSTRAINT fk_prob_piece FOREIGN KEY (piece_id) REFERENCES order_pieces (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO counters (name, prefix, use_yymm, pad, next_no) VALUES ('load', 'LOAD-', 1, 3, 1);
