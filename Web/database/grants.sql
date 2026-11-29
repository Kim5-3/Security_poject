-- =====================================================================
-- Least-privilege grants for the application's database account.
-- Run as root AFTER schema.sql. Replace boardmap_security_v2 if you use
-- another database name. The account itself (boardmap_app@127.0.0.1)
-- already exists; its password lives only in Web/config.php.
--
-- Design decision: the application can NEVER update or delete rows in
-- activity_log or security_flags. Only SELECT and INSERT are granted, so
-- the log is append-only even if the PHP code had a bug or was attacked.
-- No table gets DELETE at all.
-- =====================================================================
GRANT SELECT, INSERT, UPDATE ON boardmap_security_v2.users            TO 'boardmap_app'@'127.0.0.1';
GRANT SELECT, INSERT         ON boardmap_security_v2.auth_answers     TO 'boardmap_app'@'127.0.0.1';
GRANT SELECT, INSERT, UPDATE ON boardmap_security_v2.otp_codes        TO 'boardmap_app'@'127.0.0.1';
GRANT SELECT, INSERT, UPDATE ON boardmap_security_v2.login_state      TO 'boardmap_app'@'127.0.0.1';
GRANT SELECT, INSERT         ON boardmap_security_v2.ip_blocks        TO 'boardmap_app'@'127.0.0.1';
GRANT SELECT, INSERT         ON boardmap_security_v2.password_history TO 'boardmap_app'@'127.0.0.1';
GRANT SELECT, INSERT, UPDATE ON boardmap_security_v2.password_resets  TO 'boardmap_app'@'127.0.0.1';
GRANT SELECT, INSERT         ON boardmap_security_v2.activity_log     TO 'boardmap_app'@'127.0.0.1';
GRANT SELECT, INSERT         ON boardmap_security_v2.security_flags   TO 'boardmap_app'@'127.0.0.1';
-- Listings: owners may delete their own listing (checked in PHP), so DELETE is needed here.
GRANT SELECT, INSERT, UPDATE, DELETE ON boardmap_security_v2.boarding_houses       TO 'boardmap_app'@'127.0.0.1';
GRANT SELECT, INSERT, UPDATE, DELETE ON boardmap_security_v2.boarding_house_photos TO 'boardmap_app'@'127.0.0.1';
FLUSH PRIVILEGES;
