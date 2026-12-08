-- PowerWatch: database schema v2
-- Team 5 (EWIA) | @author Enoch
-- Target: MySQL 8.0.16+ (CHECK constraints are enforced from this version)
-- Changes from v1, to match the frontend and docs/API_CONTRACT.md:
--   users:    username/role removed; first_name, last_name, phone, household_name, profile_image added
--   readings: kwh renamed meter_kwh (now a CUMULATIVE meter value, not usage per entry)
--   topups:   note replaced by reference; units_added_kwh added (nullable)
-- Consumption = a later meter_kwh minus an earlier meter_kwh (calculated in PHP, not stored).

SET NAMES utf8mb4;

DROP TABLE IF EXISTS topups;
DROP TABLE IF EXISTS readings;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS tips;
DROP TABLE IF EXISTS users;

-- 1. users: one row per account (sign up / log in / profile)
CREATE TABLE users (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  first_name     VARCHAR(60)  NOT NULL,
  last_name      VARCHAR(60)  NOT NULL DEFAULT '',
  email          VARCHAR(100) NOT NULL,          -- used to log in
  password_hash  VARCHAR(255) NOT NULL,          -- from PHP password_hash(), never plain text
  phone          VARCHAR(20)  NULL,
  household_name VARCHAR(100) NULL,
  profile_image  VARCHAR(255) NULL,              -- file path, NULL means default avatar
  created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. settings: one row per user (1:1) holding tariff and monthly budget
CREATE TABLE settings (
  user_id        INT UNSIGNED  NOT NULL,        -- PK and FK: enforces one row per user
  tariff_per_kwh DECIMAL(8,4)  NOT NULL DEFAULT 0.0000,   -- GH cedis per kWh
  monthly_budget DECIMAL(10,2) NOT NULL DEFAULT 0.00,     -- GH cedis per month
  updated_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  CONSTRAINT fk_settings_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT chk_settings_tariff CHECK (tariff_per_kwh >= 0),
  CONSTRAINT chk_settings_budget CHECK (monthly_budget >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. readings: many per user (1:N). meter_kwh = cumulative value shown on the meter.
CREATE TABLE readings (
  id           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  user_id      INT UNSIGNED  NOT NULL,
  reading_date DATE          NOT NULL,
  meter_kwh    DECIMAL(10,2) NOT NULL,
  note         VARCHAR(255)  NULL,
  created_at   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_readings_user_date (user_id, reading_date),
  CONSTRAINT fk_readings_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT chk_readings_meter CHECK (meter_kwh >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. topups: many per user (1:N). amount = money paid in GH cedis.
CREATE TABLE topups (
  id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  user_id         INT UNSIGNED  NOT NULL,
  topup_date      DATE          NOT NULL,
  amount          DECIMAL(10,2) NOT NULL,
  reference       VARCHAR(100)  NULL,             -- transaction reference (optional)
  units_added_kwh DECIMAL(10,2) NULL,             -- optional, if the user knows it
  created_at      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_topups_user_date (user_id, topup_date),
  CONSTRAINT fk_topups_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT chk_topups_amount CHECK (amount > 0),
  CONSTRAINT chk_topups_units CHECK (units_added_kwh IS NULL OR units_added_kwh >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. tips: energy-saving tips shown to everyone (no user link, so no relationship)
CREATE TABLE tips (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title      VARCHAR(100) NOT NULL,
  body       VARCHAR(500) NOT NULL,
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO tips (title, body) VALUES
  ('Unplug idle chargers', 'Chargers and adapters draw a little power even when nothing is connected.'),
  ('Use LED bulbs', 'LED bulbs give the same light as older bulbs for a fraction of the electricity.'),
  ('Switch off, do not stand by', 'Turn TVs, fans and laptops off at the socket when you leave the room.');

-- Test accounts and sample data: run setup/seed.php (passwords must be hashed in PHP).
