-- B360 · phase 14 · the public home page in the look of the HTML site: new headline and introduction
-- Run once on a database that already has phases 1 to 13. A new installation imports only b360.sql.
-- The text is changed only if it is still the old default; you can edit it any time in Customers > What clients see.
SET NAMES utf8mb4;
UPDATE settings SET svalue = 'Factory-made modular units / boxes, ordered online.' WHERE skey = 'site_headline' AND svalue = 'Modular kitchen and wardrobe boxes, made to your size';
UPDATE settings SET svalue = 'Built for interior designers, architects, engineers, carpenters and interior professionals. We make carcasses, shutters, panels and complete modular units, in standard or custom sizes, to your exact specification. Prices are open to everyone. Log in for sizes, specifications and ordering.' WHERE skey = 'site_intro' AND svalue = 'B360 makes boxes for interior designers, dealers and contractors. Choose a box, give the size, and get a factory price at once.';
