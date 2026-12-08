-- ============================================================
-- Demo accounts: (re)set them to the passwords shown on the login page
--   admin / Manage@2026   (role admin)
--   staff / Station@2026  (role staff)
-- Both meet the strong-password rules, so they sign straight in.
--
-- Run in phpMyAdmin (pis_db -> SQL tab -> paste -> Go) when:
--   * your database was imported before these demo accounts existed, or
--   * a demo password was changed and you want the demo logins back.
-- Run database/add_password_reset.sql first if you haven't already.
-- ============================================================

USE pis_db;

INSERT INTO admin_users (username, password_hash, full_name, role) VALUES
('admin', '$2y$10$0hHsJe1lLl04Yp23YgHps.NorCs2DQ6V9WOjDbZnlQlkq8KjP6Lfq', 'System Administrator', 'admin')
ON DUPLICATE KEY UPDATE
    password_hash = '$2y$10$0hHsJe1lLl04Yp23YgHps.NorCs2DQ6V9WOjDbZnlQlkq8KjP6Lfq',
    role = 'admin', must_change_password = 0, reset_requested_at = NULL;

INSERT INTO admin_users (username, password_hash, full_name, role) VALUES
('staff', '$2y$10$.1.nBJH0u4TsjEFY9bLCIeC06TYqTgV6bvOUbc6HfhMJNCFuLByzm', 'Demo Staff', 'staff')
ON DUPLICATE KEY UPDATE
    password_hash = '$2y$10$.1.nBJH0u4TsjEFY9bLCIeC06TYqTgV6bvOUbc6HfhMJNCFuLByzm',
    role = 'staff', must_change_password = 0, reset_requested_at = NULL;
