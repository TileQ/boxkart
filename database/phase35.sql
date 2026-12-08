-- B360 · phase 35 · attachments on chat messages and support tickets
-- Run once on a database that already has phases 1 to 34. A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- Files a client attaches to a chat message or a support ticket
CREATE TABLE portal_message_files (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  message_id INT UNSIGNED NOT NULL,
  name       VARCHAR(200) NOT NULL,
  stored     VARCHAR(80) NOT NULL,
  size_kb    INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_pmf_message (message_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
