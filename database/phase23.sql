-- B360 · phase 23 · the Box builder saves to MySQL
-- Run once on a database that already has phases 1 to 22. A new installation imports only b360.sql.
SET NAMES utf8mb4;

ALTER TABLE boxes ADD COLUMN model_id VARCHAR(40) NULL, ADD KEY ix_box_model (model_id);

UPDATE boxes SET model_id = 'uxi8c05kd' WHERE code = 'PNL-FL01';
UPDATE boxes SET model_id = 'uxorndwt4' WHERE code = 'TVP-01';
UPDATE boxes SET model_id = 'ux2dav40h' WHERE code = 'SHT-AL01';
UPDATE boxes SET model_id = 'uxope9tho' WHERE code = 'DR-FL01';
UPDATE boxes SET model_id = 'uxr45m4ek' WHERE code = 'TB-ST01';
UPDATE boxes SET model_id = 'uxrcawpg7' WHERE code = 'COT-ST01';
UPDATE boxes SET model_id = 'ux8k0esxs' WHERE code = 'CTR-RC01';
UPDATE boxes SET model_id = 'uxbtoyw8w' WHERE code = 'PRT-GL01';
UPDATE boxes SET model_id = 'uxyt0bpio' WHERE code = 'FC-GY01';
UPDATE boxes SET model_id = 'uxc7gw4i1' WHERE code = 'CNC-JL01';
UPDATE boxes SET model_id = 'uxme258f8' WHERE code = 'UPH-HB01';
UPDATE boxes SET model_id = 'uxtpd3yxg' WHERE code = 'RL-GL01';
UPDATE boxes SET model_id = 'ux3zvz29o' WHERE code = 'LGT-CV01';

-- builder-made boxes take part in the price recalculation
UPDATE box_prices p JOIN boxes b ON b.id = p.box_id SET p.raw = p.sell WHERE p.raw IS NULL AND b.model_json IS NOT NULL;

-- what the Box builder keeps beside a box: its notes for the factory and its photos
CREATE TABLE IF NOT EXISTS engine_store (
  k           VARCHAR(80) NOT NULL,
  data        MEDIUMTEXT NOT NULL,
  updated_at  DATETIME NOT NULL,
  updated_by  VARCHAR(100) NOT NULL DEFAULT '',
  PRIMARY KEY (k)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
