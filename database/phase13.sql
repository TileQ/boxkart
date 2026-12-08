-- B360 · phase 13 · Lead desk (pipeline value, forecast, lead score, capture inbox, round-robin) and Sales Management live figures
-- Run once on a database that already has phases 1 to 12. A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- the chance of winning at each stage, used for the weighted forecast and the lead score
ALTER TABLE jw_lead_stages ADD COLUMN win_pct INT NOT NULL DEFAULT 0;
UPDATE jw_lead_stages SET win_pct = CASE name WHEN 'New' THEN 5 WHEN 'Contacted' THEN 15 WHEN 'Qualified' THEN 30 WHEN 'Measurement' THEN 50
       WHEN 'Quoted' THEN 65 WHEN 'Negotiation' THEN 80 WHEN 'Won' THEN 100 ELSE 0 END;

-- a lead can be put on hold: it stays open but leaves the workable list
ALTER TABLE jw_leads ADD COLUMN on_hold TINYINT(1) NOT NULL DEFAULT 0;

-- capture inbox: a login request from the website can be made a lead or dismissed
ALTER TABLE login_requests ADD COLUMN lead_id INT UNSIGNED NULL, ADD COLUMN lead_skip TINYINT(1) NOT NULL DEFAULT 0;

INSERT INTO settings (skey, svalue) VALUES ('lead_rr_last', '0'), ('lead_idle_days', '14');
