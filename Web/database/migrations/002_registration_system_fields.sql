-- =====================================================================
-- Migration 002 - two more registration system fields (handout 2.1 / 4.2)
--
-- The handout asks for at least four system fields of at least three
-- kinds. Together with Contact Number (formatted number) and Account Type
-- (dropdown) these make four fields of four kinds:
--   id_expiry_date - Valid ID Expiration Date (date; must not be expired)
--   affiliation    - School / Workplace / Business (free text)
--
-- The columns allow NULL only so that accounts created before this
-- migration keep working; the registration form REQUIRES both for every
-- new account (php/validation.php).
--
-- How to apply (as root, after a backup):
--   mysqldump -h 127.0.0.1 -P 3307 -u root boardmap_security_v2 > storage/backups/before_002.sql
--   mysql -h 127.0.0.1 -P 3307 -u root boardmap_security_v2 < database/migrations/002_registration_system_fields.sql
-- No new grant is needed: the app account already has SELECT, INSERT and
-- UPDATE on the whole users table.
-- =====================================================================

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS id_expiry_date DATE NULL COMMENT 'System field: Valid ID Expiration Date' AFTER account_type,
  ADD COLUMN IF NOT EXISTS affiliation VARCHAR(100) NULL COMMENT 'System field: School / Workplace / Business' AFTER id_expiry_date;
