-- Boxkart · phase 83 · Supplier bills: the GST inside the bill, for input credit
-- One statement. Run it once.

-- ---------- Block 1 of 1 ----------
ALTER TABLE pur_bills
  ADD COLUMN taxable DECIMAL(14,2) NOT NULL DEFAULT 0,
  ADD COLUMN gst_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  ADD COLUMN igst TINYINT(1) NOT NULL DEFAULT 0;
