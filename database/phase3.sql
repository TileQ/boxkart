-- ============================================================
--  B360 · Phase 3 (part 1) · Material library, stock and purchases, trade tiers
--  Run this ONCE on a database that already has phases 1 and 2.
--  A new installation does not need it: b360.sql already contains everything below.
-- ============================================================
SET NAMES utf8mb4;

-- material groups shown in the library and in Material Mart
CREATE TABLE lib_categories (
  code        VARCHAR(12) NOT NULL,
  name        VARCHAR(40) NOT NULL,
  grp         VARCHAR(6)  NOT NULL DEFAULT 'board',     -- board | hw
  mart_markup DECIMAL(6,2) NULL,                        -- own Material Mart markup %, empty = the general one
  sort_order  INT NOT NULL DEFAULT 0,
  PRIMARY KEY (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- every material B360 buys: brand, specification, colours, and where it is used
CREATE TABLE lib_items (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cat           VARCHAR(12) NOT NULL,
  brand         VARCHAR(60) NOT NULL,
  name          VARCHAR(120) NOT NULL,
  unit          VARCHAR(12) NOT NULL DEFAULT 'sheet',
  spec          TEXT NULL,                              -- one "Label: value" per line
  colours       VARCHAR(255) NULL,                      -- comma separated
  swatch        VARCHAR(9) NULL,
  use_units     TINYINT(1) NOT NULL DEFAULT 0,          -- used for making units (boxes)
  use_panels    TINYINT(1) NOT NULL DEFAULT 0,          -- sold as finished panels (Cutlist Pro)
  show_mart     TINYINT(1) NOT NULL DEFAULT 1,          -- shown to clients in Material Mart
  reorder_level DECIMAL(10,2) NOT NULL DEFAULT 0,
  mart_markup   DECIMAL(6,2) NULL,                      -- own Material Mart markup %, empty = the group's or the general one
  sort_order    INT NOT NULL DEFAULT 0,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_lib_item_cat (cat),
  CONSTRAINT fk_lib_item_cat FOREIGN KEY (cat) REFERENCES lib_categories (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- the thicknesses or options of a material, each with its buy rate and its sell rate
CREATE TABLE lib_item_options (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  item_id    INT UNSIGNED NOT NULL,
  label      VARCHAR(40) NOT NULL,                      -- 18 mm, Full overlay, 450 mm ...
  buy_rate   DECIMAL(12,2) NOT NULL DEFAULT 0,          -- what B360 pays
  sell_rate  DECIMAL(12,2) NOT NULL DEFAULT 0,          -- what clients pay in Material Mart; 0 = buy rate + markup
  sort_order INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_lib_opt (item_id, label),
  CONSTRAINT fk_lib_opt_item FOREIGN KEY (item_id) REFERENCES lib_items (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- stock on hand, per option and colour
CREATE TABLE lib_stock (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  option_id INT UNSIGNED NOT NULL,
  colour    VARCHAR(60) NOT NULL DEFAULT '',
  qty       DECIMAL(12,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_lib_stock (option_id, colour),
  CONSTRAINT fk_lib_stock_opt FOREIGN KEY (option_id) REFERENCES lib_item_options (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- every purchase and every issue
CREATE TABLE lib_stock_moves (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  item_id    INT UNSIGNED NOT NULL,
  option_id  INT UNSIGNED NOT NULL,
  colour     VARCHAR(60) NOT NULL DEFAULT '',
  qty        DECIMAL(12,2) NOT NULL,                    -- + in, - out
  kind       VARCHAR(8) NOT NULL,                       -- buy units panels mart adjust ret
  rate       DECIMAL(12,2) NULL,
  party      VARCHAR(60) NULL,
  ref_no     VARCHAR(40) NULL,
  note       VARCHAR(120) NULL,
  move_date  DATE NOT NULL,
  by_name    VARCHAR(100) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_lib_move_item (item_id),
  KEY ix_lib_move_date (move_date),
  CONSTRAINT fk_lib_move_item FOREIGN KEY (item_id) REFERENCES lib_items (id) ON DELETE CASCADE,
  CONSTRAINT fk_lib_move_opt FOREIGN KEY (option_id) REFERENCES lib_item_options (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- trade price tiers: a % off the list price
CREATE TABLE trade_tiers (
  id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(30) NOT NULL,
  pct  DECIMAL(5,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE jw_clients ADD COLUMN tier_id INT UNSIGNED NULL;

INSERT INTO trade_tiers (id, name, pct) VALUES (1, 'Designer', 0), (2, 'Dealer', 8), (3, 'Contractor', 5);

INSERT INTO settings (skey, svalue) VALUES ('markup_units', '15'), ('markup_panels', '15'), ('markup_mart', '12'), ('cost_overhead', '10');

INSERT INTO lib_categories (code, name, grp, sort_order) VALUES
('innerlam', 'Inner Laminate', 'board', 1), ('laminate', 'Laminate', 'board', 2), ('acrylic', 'Acrylic', 'board', 3), ('plywood', 'Plywood', 'board', 4), ('mdf', 'MDF', 'board', 5),
('mfc', 'MFC', 'board', 6), ('hdhmr', 'HDHMR', 'board', 7), ('boilo', 'BOILO', 'board', 8), ('hinges', 'Hinges', 'hw', 9), ('channels', 'Channels', 'hw', 10), ('acc', 'Accessories', 'hw', 11);
INSERT INTO lib_items (id, cat, brand, name, unit, spec, colours, swatch, use_units, use_panels, show_mart, sort_order) VALUES
(1, 'innerlam', 'Merino', 'Inner liner laminate', 'sheet', 'Type: Liner (inner) laminate\nFinish: Suede / matt\nColours: White, ivory, light grey\nUse: Inside of carcasses and back of shutters\nSheet: 8 × 4 ft (2440 × 1220 mm)', 'White, Ivory, Light grey', '#EDEBE4', 1, 1, 1, 1),
(2, 'innerlam', 'Greenlam', 'Inner liner laminate', 'sheet', 'Type: Liner (inner) laminate\nFinish: Suede\nColours: White, ivory, grey\nUse: Inside of carcasses, balancing sheet\nSheet: 8 × 4 ft (2440 × 1220 mm)', 'White, Ivory, Grey', '#E9E6DD', 1, 1, 1, 2),
(3, 'innerlam', 'Century Laminates', 'Inner liner laminate', 'sheet', 'Type: Liner (inner) laminate\nFinish: Matt\nColours: White, frosty white\nUse: Inside of carcasses\nSheet: 8 × 4 ft (2440 × 1220 mm)', 'White, Frosty white', '#F1F0EB', 1, 1, 1, 3),
(4, 'laminate', 'Merino', 'Decorative laminate', 'sheet', 'Type: Decorative high-pressure laminate (HPL)\nFinishes: Suede, matt, gloss, textured\nUse: Shutters, exposed sides, panels\nSheet: 8 × 4 ft (2440 × 1220 mm)', 'White, Ivory, Grey, Black, Walnut, Teak, Oak, Wenge, Suede shades (catalogue)', '#8B5E3C', 1, 1, 1, 4),
(5, 'laminate', 'Greenlam', 'Decorative laminate', 'sheet', 'Type: Decorative high-pressure laminate (HPL)\nFinishes: Suede, high gloss, textured woods and stones\nUse: Shutters and panels\nSheet: 8 × 4 ft (2440 × 1220 mm)', 'White, Ivory, Grey, Black, Walnut, Teak, Oak, Wenge, Suede shades (catalogue)', '#6E4A2F', 1, 1, 1, 5),
(6, 'laminate', 'Century Laminates', 'Decorative laminate', 'sheet', 'Type: Decorative high-pressure laminate (HPL)\nFinishes: Suede, gloss\nUse: Shutters and panels\nSheet: 8 × 4 ft (2440 × 1220 mm)', 'White, Ivory, Grey, Black, Walnut, Teak, Oak, Wenge, Suede shades (catalogue)', '#9C7A55', 1, 1, 1, 6),
(7, 'laminate', 'Royal Crown', 'Decorative laminate', 'sheet', 'Type: Decorative high-pressure laminate (HPL)\nFinishes: Suede, gloss, matt\nUse: Shutters and panels\nSheet: 8 × 4 ft (2440 × 1220 mm)', 'White, Ivory, Grey, Black, Walnut, Teak, Oak, Wenge, Suede shades (catalogue)', '#5C6B73', 1, 1, 1, 7),
(8, 'acrylic', 'Rehau', 'Acrylic sheet, high gloss', 'sheet', 'Type: Acrylic (PMMA) surface sheet\nFinishes: High gloss, super matt\nUse: Kitchen and wardrobe shutters, pressed on MDF or HDHMR\nEdge: Matching acrylic edge band\nSheet: 8 × 4 ft (2440 × 1220 mm)', 'White, Black, Red, Grey, Cream, Blue', '#B22D35', 1, 1, 1, 8),
(9, 'acrylic', 'Merino', 'Acrylic solid laminate', 'sheet', 'Type: Solid acrylic laminate\nFinish: High gloss mirror\nUse: Shutters and feature panels\nSheet: 8 × 4 ft (2440 × 1220 mm)', 'White, Black, Red, Grey, Cream, Blue', '#1F3A5F', 1, 1, 1, 9),
(10, 'plywood', 'Century Ply', 'BWP plywood (marine grade)', 'sheet', 'Grade: BWP, IS 710 (marine)\nCore: Hardwood\nGlue: Phenol formaldehyde, boiling-water proof\nUse: Kitchen carcasses, sink units, wet areas\nSheet: 8 × 4 ft (2440 × 1220 mm)', 'Natural (unfinished)', '#C9A27A', 1, 1, 1, 10),
(11, 'plywood', 'Greenply', 'BWP plywood', 'sheet', 'Grade: BWP, IS 710\nCore: Hardwood\nUse: Kitchens, bathrooms, carcasses\nSheet: 8 × 4 ft (2440 × 1220 mm)', 'Natural (unfinished)', '#C49B72', 1, 1, 1, 11),
(12, 'plywood', 'Century Ply', 'BWR plywood', 'sheet', 'Grade: BWR, IS 303\nCore: Hardwood\nUse: Wardrobes, living and bedroom furniture\nSheet: 8 × 4 ft (2440 × 1220 mm)', 'Natural (unfinished)', '#D1AC86', 1, 1, 1, 12),
(13, 'plywood', 'Kitply', 'MR plywood', 'sheet', 'Grade: MR (moisture resistant), IS 303\nUse: Dry areas: wardrobes, study, backs\nSheet: 8 × 4 ft (2440 × 1220 mm)', 'Natural (unfinished)', '#D8B892', 1, 1, 1, 13),
(14, 'mdf', 'Action Tesa', 'MDF board', 'sheet', 'Type: Medium density fibreboard, interior grade\nSurface: Smooth, ready for paint, PU, acrylic or laminate\nUse: Shutters, CNC jaali and fluted work, panels\nSheet: 8 × 4 ft (2440 × 1220 mm)', 'Natural (unfinished)', '#A8825A', 1, 1, 1, 14),
(15, 'mdf', 'Century', 'MDF board', 'sheet', 'Type: MDF, interior grade\nUse: Shutters, routing, painted finishes\nSheet: 8 × 4 ft (2440 × 1220 mm)', 'Natural (unfinished)', '#AD8760', 1, 1, 1, 15),
(16, 'mdf', 'Greenpanel', 'MDF board', 'sheet', 'Type: MDF, interior grade\nUse: Shutters, panels, CNC work\nSheet: 8 × 4 ft (2440 × 1220 mm)', 'Natural (unfinished)', '#A57F57', 1, 1, 1, 16),
(17, 'mfc', 'Action Tesa', 'Pre-laminated particle board (MFC)', 'sheet', 'Type: Melamine-faced particle board, both sides\nFinishes: Woods, solids, textures\nUse: Wardrobes, office furniture, carcasses for dry areas\nSheet: 8 × 4 ft (2440 × 1220 mm)', 'Frosty white, Light oak, Walnut, Grey, Black', '#E2D6C4', 1, 1, 1, 17),
(18, 'mfc', 'Century', 'Pre-lam particle board', 'sheet', 'Type: Pre-laminated particle board\nUse: Wardrobes, study and office units\nSheet: 8 × 4 ft (2440 × 1220 mm)', 'Frosty white, Light oak, Walnut, Grey, Black', '#D9CBB5', 1, 1, 1, 18),
(19, 'hdhmr', 'Action Tesa', 'HDHMR board', 'sheet', 'Type: High density, high moisture resistant board\nUse: Kitchen carcasses and shutters, CNC work, screws hold well\nSurface: Plain, for laminate, acrylic or PU\nSheet: 8 × 4 ft (2440 × 1220 mm)', 'Natural (unfinished)', '#7E8A6A', 1, 1, 1, 19),
(20, 'hdhmr', 'Action Tesa', 'Pre-lam HDHMR', 'sheet', 'Type: HDHMR with decorative melamine both sides\nUse: Ready-finished carcasses and shutters\nSheet: 8 × 4 ft (2440 × 1220 mm)', 'Frosty white, Light oak, Walnut, Grey, Black', '#8E9A78', 1, 1, 1, 20),
(21, 'boilo', 'Action Tesa', 'BOILO board', 'sheet', 'Type: Boiling-water resistant board\nUse: Kitchens, bathrooms and other wet areas, as a plywood alternative\nSurface: Plain, for laminate, acrylic or PU\nSheet: 8 × 4 ft (2440 × 1220 mm)', 'Natural (unfinished)', '#6C7F5E', 1, 1, 1, 21),
(22, 'boilo', 'Action Tesa', 'BOILO pre-lam', 'sheet', 'Type: BOILO board, pre-laminated both sides\nUse: Ready-finished carcasses for wet areas\nSheet: 8 × 4 ft (2440 × 1220 mm)', 'Frosty white, Light oak, Walnut, Grey, Black', '#7B8E6C', 1, 1, 1, 22),
(23, 'hinges', 'Hettich', 'Soft-close hinge', 'piece', 'Opening: 110°\nClose: Soft close, built in\nFitting: Clip-on, 35 mm cup, mounting plate included\nUse: Shutters 16–19 mm', 'Nickel', '#9AA3A8', 1, 0, 1, 23),
(24, 'hinges', 'Hafele', 'Soft-close hinge', 'piece', 'Opening: 110°\nClose: Soft close\nFitting: Clip-on, 35 mm cup, with plate', 'Nickel', '#9AA3A8', 1, 0, 1, 24),
(25, 'hinges', 'Blum', 'Clip top Blumotion hinge', 'piece', 'Opening: 110°\nClose: Blumotion soft close\nFitting: Tool-free clip, 35 mm cup', 'Nickel', '#9AA3A8', 1, 0, 1, 25),
(26, 'hinges', 'Ebco', 'Auto-close hinge', 'piece', 'Opening: 105°\nClose: Auto close\nFitting: Slide-on, 35 mm cup', 'Nickel', '#9AA3A8', 1, 0, 1, 26),
(27, 'hinges', 'Hettich', '165° corner hinge', 'piece', 'Opening: 165°\nUse: Corner units and wide-opening shutters\nFitting: 35 mm cup', 'Nickel', '#9AA3A8', 1, 0, 1, 27),
(28, 'channels', 'Hettich', 'Telescopic soft-close channel', 'pair', 'Extension: Full\nRunning: Ball bearing\nClose: Soft close\nLoad: Up to 35 kg per pair', 'Zinc / steel', '#8C959B', 1, 0, 1, 28),
(29, 'channels', 'Ebco', 'Telescopic ball-bearing channel', 'pair', 'Extension: Full\nRunning: Ball bearing\nLoad: Up to 35 kg per pair', 'Zinc / steel', '#8C959B', 1, 0, 1, 29),
(30, 'channels', 'Hafele', 'Concealed tandem runner', 'pair', 'Type: Concealed under-mount runner\nExtension: Full\nClose: Soft close\nUse: Wooden drawer boxes', 'Zinc / steel', '#8C959B', 1, 0, 1, 30),
(31, 'channels', 'Blum', 'Tandembox drawer system', 'set', 'Type: Metal-sided drawer system\nClose: Blumotion soft close\nUse: Kitchen drawers and pot drawers', 'Zinc / steel', '#8C959B', 1, 0, 1, 31),
(32, 'acc', 'Ebco', 'Wire basket', 'piece', 'Types: Plain, cutlery, thali, cup and saucer\nMaterial: Stainless steel wire\nFits: Base units of the width chosen', 'Steel', '#B8C0C4', 0, 0, 1, 32),
(33, 'acc', 'Hettich', 'Tall pantry pull-out', 'set', 'Use: Tall pantry units\nShelves: 5 or 6\nRunning: Soft close', 'Steel', '#B8C0C4', 0, 0, 1, 33),
(34, 'acc', 'Hafele', 'Magic corner', 'set', 'Use: Blind corner base units, 900–1000 mm\nClose: Soft close', 'Steel', '#B8C0C4', 0, 0, 1, 34),
(35, 'acc', 'Blum', 'Aventos HK lift-up', 'set', 'Use: Wall units with lift-up flap\nStays open at any height', 'Steel', '#B8C0C4', 0, 0, 1, 35),
(36, 'acc', 'Ebco', 'Gas lift (flap stay)', 'piece', 'Use: Lift-up wall unit shutters', 'Steel', '#B8C0C4', 0, 0, 1, 36),
(37, 'acc', 'B360', 'G-profile handle, aluminium', 'piece', 'Use: Handle-free shutters, top or side\nFinish: Natural, black, champagne', 'Natural, Black, Champagne', '#C9CDD0', 0, 0, 1, 37),
(38, 'acc', 'Hettich', 'Minifix connector set', 'set', 'Use: Knock-down carcass joints\nIncludes: Cam, bolt and dowel', 'Steel', '#B8C0C4', 0, 0, 1, 38),
(39, 'acc', 'Ebco', 'Adjustable cabinet leg', 'set', 'Use: Base and tall units, with skirting clip\nSet: 4 legs', 'Steel', '#B8C0C4', 0, 0, 1, 39);

INSERT INTO lib_item_options (item_id, label, sort_order) VALUES
(1, '0.7 mm', 0),
(1, '0.8 mm', 1),
(2, '0.7 mm', 0),
(2, '0.8 mm', 1),
(3, '0.8 mm', 0),
(4, '0.8 mm', 0),
(4, '1.0 mm', 1),
(4, '1.25 mm', 2),
(5, '1.0 mm', 0),
(5, '1.25 mm', 1),
(6, '1.0 mm', 0),
(7, '0.8 mm', 0),
(7, '1.0 mm', 1),
(8, '1.0 mm', 0),
(8, '1.5 mm', 1),
(9, '1.5 mm', 0),
(10, '6 mm', 0),
(10, '9 mm', 1),
(10, '12 mm', 2),
(10, '16 mm', 3),
(10, '19 mm', 4),
(10, '25 mm', 5),
(11, '6 mm', 0),
(11, '9 mm', 1),
(11, '12 mm', 2),
(11, '16 mm', 3),
(11, '19 mm', 4),
(11, '25 mm', 5),
(12, '6 mm', 0),
(12, '9 mm', 1),
(12, '12 mm', 2),
(12, '16 mm', 3),
(12, '19 mm', 4),
(13, '4 mm', 0),
(13, '6 mm', 1),
(13, '9 mm', 2),
(13, '12 mm', 3),
(13, '16 mm', 4),
(13, '19 mm', 5),
(14, '2.5 mm', 0),
(14, '3 mm', 1),
(14, '6 mm', 2),
(14, '9 mm', 3),
(14, '12 mm', 4),
(14, '18 mm', 5),
(14, '25 mm', 6),
(15, '3 mm', 0),
(15, '6 mm', 1),
(15, '12 mm', 2),
(15, '18 mm', 3),
(16, '3 mm', 0),
(16, '6 mm', 1),
(16, '9 mm', 2),
(16, '12 mm', 3),
(16, '18 mm', 4),
(16, '25 mm', 5),
(17, '9 mm', 0),
(17, '12 mm', 1),
(17, '18 mm', 2),
(17, '25 mm', 3),
(18, '12 mm', 0),
(18, '18 mm', 1),
(19, '6 mm', 0),
(19, '8 mm', 1),
(19, '12 mm', 2),
(19, '16 mm', 3),
(19, '18 mm', 4),
(19, '25 mm', 5),
(20, '8 mm', 0),
(20, '12 mm', 1),
(20, '18 mm', 2),
(21, '6 mm', 0),
(21, '12 mm', 1),
(21, '16 mm', 2),
(21, '18 mm', 3),
(21, '25 mm', 4),
(22, '12 mm', 0),
(22, '18 mm', 1),
(23, 'Full overlay', 0),
(23, 'Half overlay', 1),
(23, 'Inset', 2),
(24, 'Full overlay', 0),
(24, 'Half overlay', 1),
(24, 'Inset', 2),
(25, 'Full overlay', 0),
(25, 'Half overlay', 1),
(25, 'Inset', 2),
(26, 'Full overlay', 0),
(26, 'Half overlay', 1),
(26, 'Inset', 2),
(27, 'Full overlay', 0),
(28, '300 mm', 0),
(28, '350 mm', 1),
(28, '400 mm', 2),
(28, '450 mm', 3),
(28, '500 mm', 4),
(28, '550 mm', 5),
(29, '300 mm', 0),
(29, '350 mm', 1),
(29, '400 mm', 2),
(29, '450 mm', 3),
(29, '500 mm', 4),
(29, '550 mm', 5),
(30, '400 mm', 0),
(30, '450 mm', 1),
(30, '500 mm', 2),
(30, '550 mm', 3),
(31, '450 mm', 0),
(31, '500 mm', 1),
(32, '450 mm', 0),
(32, '600 mm', 1),
(32, '750 mm', 2),
(32, '900 mm', 3),
(33, '300 mm', 0),
(33, '450 mm', 1),
(33, '600 mm', 2),
(34, 'Left', 0),
(34, 'Right', 1),
(35, 'Small', 0),
(35, 'Medium', 1),
(35, 'Large', 2),
(36, '80 N', 0),
(36, '100 N', 1),
(36, '120 N', 2),
(37, '2440 mm length', 0),
(38, 'Box of 100', 0),
(39, '100 mm', 0),
(39, '150 mm', 1);
