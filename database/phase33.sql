-- B360 · phase 33 · M2D slots: visit time, visit steps, fee
-- Run once on a database that already has phases 1 to 31 (phases 30 and 32 had no SQL). A new installation imports only b360.sql.
SET NAMES utf8mb4;

-- M2D measurement visits: the booked time, the visit steps, who measures and the visit fee
ALTER TABLE orders
  ADD COLUMN visit_at DATETIME NULL,
  ADD COLUMN visit_state VARCHAR(12) NOT NULL DEFAULT '',
  ADD COLUMN visit_by VARCHAR(100) NOT NULL DEFAULT '',
  ADD COLUMN visit_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
  ADD COLUMN visit_fee_paid_at DATETIME NULL,
  ADD COLUMN visit_done_at DATETIME NULL,
  ADD KEY ix_orders_visit (visit_at);
