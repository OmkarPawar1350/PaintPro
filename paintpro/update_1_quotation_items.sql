-- ============================================================
-- Run this once in phpMyAdmin (Import tab) AFTER schema.sql
-- Adds a column to store the itemized material breakdown
-- for each quotation, so the quotation view page can show it.
-- ============================================================

USE paintpro_ai;

ALTER TABLE quotations
ADD COLUMN line_items TEXT AFTER misc_cost;
