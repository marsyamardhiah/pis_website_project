-- ============================================================
-- Upgrade: "Forgot password?" reset requests + temporary passwords
--
-- Run this ONCE if you imported schema.sql before this feature was added
-- (phpMyAdmin -> pis_db -> SQL tab -> paste -> Go).
-- A fresh import of schema.sql already has these columns: don't run it then.
-- ============================================================

USE pis_db;

ALTER TABLE admin_users
    ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN reset_requested_at   DATETIME NULL DEFAULT NULL;
