-- B360 · phase 34 · Material orders (Material Mart list and order requests)
-- Run once on a database that already has phases 1 to 33. A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- Material Mart: the client's material list (before sending) and the order requests sent to B360
CREATE TABLE mart_cart (
  client_id INT UNSIGNED NOT NULL,
  option_id INT UNSIGNED NOT NULL,
  colour    VARCHAR(60) NOT NULL DEFAULT '',
  qty       INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (client_id, option_id, colour)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE mart_orders (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_no   VARCHAR(24) NOT NULL,
  client_id  INT UNSIGNED NOT NULL,
  by_name    VARCHAR(100) NOT NULL DEFAULT '',
  note       VARCHAR(400) NOT NULL DEFAULT '',
  sub        DECIMAL(12,2) NOT NULL DEFAULT 0,
  gst        DECIMAL(12,2) NOT NULL DEFAULT 0,
  total      DECIMAL(12,2) NOT NULL DEFAULT 0,
  open_price TINYINT(1) NOT NULL DEFAULT 0,
  quote      DECIMAL(12,2) NULL,
  status     VARCHAR(12) NOT NULL DEFAULT 'received',
  reply      VARCHAR(160) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  updated_by VARCHAR(100) NOT NULL DEFAULT '',
  UNIQUE KEY uq_mart_no (order_no),
  KEY ix_mart_client (client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE mart_order_lines (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_id  INT UNSIGNED NOT NULL,
  item_id   INT UNSIGNED NOT NULL,
  option_id INT UNSIGNED NOT NULL,
  cat       VARCHAR(12) NOT NULL DEFAULT '',
  brand     VARCHAR(60) NOT NULL DEFAULT '',
  name      VARCHAR(120) NOT NULL DEFAULT '',
  opt       VARCHAR(40) NOT NULL DEFAULT '',
  colour    VARCHAR(60) NOT NULL DEFAULT '',
  unit      VARCHAR(12) NOT NULL DEFAULT '',
  qty       INT UNSIGNED NOT NULL DEFAULT 1,
  price     DECIMAL(12,2) NOT NULL DEFAULT 0,
  KEY ix_mart_line_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
