-- B360 · phase 25 · Track Orders and Specifications as in the HTML
-- Run once on a database that already has phases 1 to 24. A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- what the client saw when the order was submitted (lines, drawings, specification), for the Track Orders screen
ALTER TABLE orders ADD COLUMN engine_json MEDIUMTEXT NULL;
