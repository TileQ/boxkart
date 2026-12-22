-- Boxkart · phase 62 · the engine moves to Boxkart Box Units v266
-- One statement. Payment terms follow the HTML (v241): 80% advance to start production, 20% before delivery.
-- Orders already placed keep the terms they were placed on. Skip this file if you want to stay on 50%.

-- ---------- Block 1 of 1 ----------
UPDATE settings SET svalue = '80' WHERE skey = 'order_advance_pct' AND svalue = '50';
