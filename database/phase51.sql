-- B360 · phase 51 · Fixio for the client on the HTML's own screens
-- Run once on a database that already has phases 1 to 50. A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- Fixio for the client on the HTML's own screens: what the client may not see on the timeline, and the client's own requests
ALTER TABLE fx_logs
  ADD COLUMN internal TINYINT(1) NOT NULL DEFAULT 0;
UPDATE fx_logs SET internal = 1 WHERE note REGEXP '^(Work offered to|Work taken back|Sub-contract|Sub-contractor|Paid the partner|Paid to the sub-contractor|Payment to the partner|Extra claim|Approved extra for the partner|Expense|Offer withdrawn|.*sub-contractor)';
ALTER TABLE fx_requests
  ADD COLUMN client_id INT UNSIGNED DEFAULT NULL,
  ADD COLUMN job_id    INT UNSIGNED DEFAULT NULL,
  ADD COLUMN rtype     VARCHAR(40) NOT NULL DEFAULT '',
  ADD KEY ix_fxreq_client (client_id);
ALTER TABLE fx_files
  ADD COLUMN request_id INT UNSIGNED DEFAULT NULL;
ALTER TABLE fx_orders
  ADD COLUMN charge_ok_at   DATETIME DEFAULT NULL,
  ADD COLUMN client_seen_at DATETIME DEFAULT NULL;

-- the public Fixio page: wrong tries at "Track my job" are counted by address
CREATE TABLE fx_track_tries (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ip       VARCHAR(45) NOT NULL,
  tried_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_fxtt (ip, tried_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
