-- =====================================================================
-- BoardMap Security - MySQL / MariaDB schema
-- IT 107 Final Laboratory Project
--
-- All timestamps are stored in Philippine time (UTC+08:00). The PHP
-- connection runs "SET time_zone = '+08:00'" so NOW() is PHT too.
--
-- Usage (run as the database administrator, e.g. root):
--   mysql -u root -h 127.0.0.1 -P 3307 -e "CREATE DATABASE boardmap_security_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
--   mysql -u root -h 127.0.0.1 -P 3307 boardmap_security_v2 < database/schema.sql
--   then apply database/grants.sql (edit the database name first if needed)
--
-- Every statement uses IF NOT EXISTS, so running it again never
-- drops or empties a table.
-- =====================================================================

-- ---------------------------------------------------------------------
-- users: one row per registered account.
-- ID Number (xxxx-xxxx) is the PRIMARY KEY, as the handout requires.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id_number          CHAR(9)      NOT NULL,
  first_name         VARCHAR(50)  NOT NULL,
  middle_name        VARCHAR(50)  NULL,
  family_name        VARCHAR(50)  NOT NULL,
  name_extension     VARCHAR(10)  NULL,
  birthdate          DATE         NOT NULL,
  age                TINYINT UNSIGNED NOT NULL COMMENT 'Calculated by the server, never taken from the browser',
  street             VARCHAR(50)  NOT NULL,
  barangay           VARCHAR(50)  NOT NULL,
  city               VARCHAR(50)  NOT NULL,
  province           VARCHAR(50)  NOT NULL,
  country            VARCHAR(50)  NOT NULL,
  zip_code           CHAR(4)      NOT NULL,
  email              VARCHAR(100) NOT NULL,
  username           VARCHAR(20)  NOT NULL,
  password_hash      VARCHAR(255) NOT NULL COMMENT 'password_hash() Argon2id - never plain text',
  role               ENUM('user','admin') NOT NULL DEFAULT 'user' COMMENT 'admin is only set by scripts/create_admin.php',
  -- System fields (BoardMap-specific)
  contact_number_enc VARCHAR(255) NOT NULL COMMENT 'AES-256-GCM ciphertext (protection 13)',
  account_type       VARCHAR(30)  NOT NULL,
  -- Account state
  privacy_consent_at DATETIME     NOT NULL,
  email_verified_at  DATETIME     NULL,
  session_version    INT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Incremented on password change to end other sessions',
  created_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_number),
  UNIQUE KEY uq_users_email (email),
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- auth_answers: the three security questions a user chose.
-- Answers are lower-cased, then hashed with password_hash().
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS auth_answers (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id      CHAR(9)      NOT NULL,
  question_no  TINYINT UNSIGNED NOT NULL COMMENT '1-8, see php/questions.php (handout section 5)',
  answer_hash  VARCHAR(255) NOT NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_answer_user_question (user_id, question_no),
  CONSTRAINT fk_answer_user FOREIGN KEY (user_id) REFERENCES users (id_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- otp_codes: 6-digit one-time passwords (stored hashed).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS otp_codes (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id      CHAR(9)      NOT NULL,
  purpose      ENUM('register','login','reset') NOT NULL,
  code_hash    VARCHAR(255) NOT NULL,
  attempts     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  expires_at   DATETIME     NOT NULL,
  used_at      DATETIME     NULL,
  cancelled_at DATETIME     NULL COMMENT 'Set when 3 wrong tries or a newer code replaces it',
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_otp_user_purpose (user_id, purpose, created_at),
  CONSTRAINT fk_otp_user FOREIGN KEY (user_id) REFERENCES users (id_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- login_state: consecutive failures and lockout per typed username.
-- Keyed by the username AS TYPED (lower-cased), so a username that does
-- not exist is locked exactly like a real one (no enumeration).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS login_state (
  username_key         VARCHAR(100) NOT NULL,
  consecutive_failures INT UNSIGNED NOT NULL DEFAULT 0,
  locked_until         DATETIME     NULL,
  alerted_tier         TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Highest tier already emailed (once per tier)',
  last_ip              VARCHAR(45)  NULL,
  last_failure_at      DATETIME     NULL,
  PRIMARY KEY (username_key),
  KEY ix_login_state_ip (last_ip, locked_until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- ip_blocks: an IP that failed 10 times in 10 minutes (any accounts).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS ip_blocks (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ip_address    VARCHAR(45)  NOT NULL,
  failure_count INT UNSIGNED NOT NULL,
  blocked_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  blocked_until DATETIME     NOT NULL,
  PRIMARY KEY (id),
  KEY ix_ip_blocks (ip_address, blocked_until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- password_history: hashes of previous passwords (last 3 are checked).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS password_history (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       CHAR(9)      NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_history_user (user_id, created_at),
  CONSTRAINT fk_history_user FOREIGN KEY (user_id) REFERENCES users (id_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- password_resets: the server-side proof that a user finished
-- Forgot Password (question + reset OTP). One-time, expiring, bound to
-- one account. The browser only holds the random token in its session;
-- the database stores the SHA-256 of that token.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS password_resets (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     CHAR(9)      NOT NULL,
  token_hash  CHAR(64)     NOT NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at  DATETIME     NOT NULL,
  used_at     DATETIME     NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reset_token (token_hash),
  CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users (id_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- activity_log: APPEND-ONLY security log (handout 13.4).
-- The application account only has SELECT and INSERT on this table
-- (see grants.sql), so even a bug cannot edit or delete a row.
-- No foreign key on user_id: a FK with ON DELETE would UPDATE the log.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS activity_log (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  event_type     VARCHAR(40)  NOT NULL,
  username_typed VARCHAR(100) NULL COMMENT 'Exactly as typed - attacker controlled, always escape on output',
  user_id        CHAR(9)      NULL,
  ip_address     VARCHAR(45)  NOT NULL,
  user_agent     VARCHAR(255) NOT NULL DEFAULT '',
  details        VARCHAR(500) NOT NULL DEFAULT '',
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_log_time (created_at),
  KEY ix_log_type_time (event_type, created_at),
  KEY ix_log_ip_time (ip_address, created_at),
  KEY ix_log_user_time (username_typed, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- security_flags: findings written by scripts/monitor.php.
-- The UNIQUE key prevents a duplicate flag for the same pattern and
-- target on the same day.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS security_flags (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pattern     VARCHAR(40)  NOT NULL,
  severity    ENUM('HIGH','MED','LOW') NOT NULL,
  target      VARCHAR(100) NOT NULL,
  details     VARCHAR(255) NOT NULL,
  flag_day    DATE         NOT NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_flag_daily (pattern, target, flag_day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
