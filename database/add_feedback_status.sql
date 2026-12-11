-- ============================================================
-- Upgrade: feedback status (Unread / Read / Replied) for the staff
-- Feedback page
--
-- Run this ONCE if you imported schema.sql before this column was added
-- (phpMyAdmin -> pis_db -> SQL tab -> paste -> Go).
-- A fresh import of schema.sql already has it: don't run it then.
-- ============================================================

USE pis_db;

ALTER TABLE feedback
    ADD COLUMN status ENUM('unread', 'read', 'replied') NOT NULL DEFAULT 'unread';
