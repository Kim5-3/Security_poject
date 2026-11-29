-- =====================================================================
-- Migration 001 - Boarding house listings and approval
--
-- Adds the two tables the listing feature needs. Nothing existing is
-- changed or dropped, and every statement uses IF NOT EXISTS, so it is
-- safe to run more than once.
--
-- How to apply (as the database administrator, e.g. root):
--   1. Back up first:
--        mysqldump -h 127.0.0.1 -P 3307 -u root boardmap_security_v2 > storage/backups/before_001.sql
--   2. Create the tables:
--        mysql -h 127.0.0.1 -P 3307 -u root boardmap_security_v2 < database/migrations/001_boarding_house_listings.sql
--   3. Give the application account its rights on the new tables
--      (the two GRANT lines at the end of database/grants.sql):
--        GRANT SELECT, INSERT, UPDATE, DELETE ON boardmap_security_v2.boarding_houses       TO 'boardmap_app'@'127.0.0.1';
--        GRANT SELECT, INSERT, UPDATE, DELETE ON boardmap_security_v2.boarding_house_photos TO 'boardmap_app'@'127.0.0.1';
--   Repeat steps 2-3 for boardmap_security_test (the test database).
-- =====================================================================

-- ---------------------------------------------------------------------
-- boarding_houses: one listing, always owned by one owner account.
-- status:   pending     - new or changed, waiting for an administrator
--           approved    - visible to renters
--           rejected    - not visible; rejection_reason tells the owner why
--           unavailable - approved before, hidden by the owner for now
-- Approval record: reviewed_by / reviewed_at (last decision) and
-- approved_by / approved_at (last approval). Every decision is also
-- written to the append-only activity_log.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS boarding_houses (
  id               INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  owner_id         CHAR(9)           NOT NULL COMMENT 'Always taken from the session, never from a form',
  name             VARCHAR(80)       NOT NULL,
  address          VARCHAR(200)      NOT NULL,
  monthly_price    INT UNSIGNED      NOT NULL COMMENT 'Philippine pesos per month',
  description      VARCHAR(500)      NOT NULL,
  total_rooms      SMALLINT UNSIGNED NOT NULL,
  available_rooms  SMALLINT UNSIGNED NOT NULL,
  amenities        VARCHAR(300)      NOT NULL COMMENT 'Comma-separated keys from LISTING_AMENITIES',
  house_rules      VARCHAR(1000)     NOT NULL,
  contact_phone    CHAR(11)          NOT NULL,
  contact_email    VARCHAR(100)      NULL,
  status           ENUM('pending','approved','rejected','unavailable') NOT NULL DEFAULT 'pending',
  rejection_reason VARCHAR(500)      NULL,
  reviewed_by      CHAR(9)           NULL,
  reviewed_at      DATETIME          NULL,
  approved_by      CHAR(9)           NULL,
  approved_at      DATETIME          NULL,
  submitted_at     DATETIME          NOT NULL,
  created_at       DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_bh_owner (owner_id, status),
  KEY ix_bh_status_price (status, monthly_price),
  KEY ix_bh_status_submitted (status, submitted_at),
  CONSTRAINT fk_bh_owner    FOREIGN KEY (owner_id)    REFERENCES users (id_number),
  CONSTRAINT fk_bh_reviewer FOREIGN KEY (reviewed_by) REFERENCES users (id_number),
  CONSTRAINT fk_bh_approver FOREIGN KEY (approved_by) REFERENCES users (id_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- boarding_house_photos: the files live in storage/uploads/listings/
-- (outside the web root) under a random name; they are served only by
-- /photo, which checks who may see the listing. Every upload is
-- re-encoded to JPEG by the server, so no original file is ever kept.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS boarding_house_photos (
  id          INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  house_id    INT UNSIGNED     NOT NULL,
  file_name   CHAR(36)         NOT NULL COMMENT '32 random hex characters + .jpg',
  width       SMALLINT UNSIGNED NOT NULL,
  height      SMALLINT UNSIGNED NOT NULL,
  sort_order  TINYINT UNSIGNED NOT NULL DEFAULT 0,
  created_at  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_photo_file (file_name),
  KEY ix_photo_house (house_id, sort_order),
  CONSTRAINT fk_photo_house FOREIGN KEY (house_id) REFERENCES boarding_houses (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
