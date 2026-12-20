/* @author enoch.nartey */

SET NAMES utf8mb4;

DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS alerts;
DROP TABLE IF EXISTS household_invites;
DROP TABLE IF EXISTS household_members;
DROP TABLE IF EXISTS appliance_readers;
DROP TABLE IF EXISTS appliances;
DROP TABLE IF EXISTS demo_meter_state;
DROP TABLE IF EXISTS topups;
DROP TABLE IF EXISTS simulated_meter_samples;
DROP TABLE IF EXISTS readings;
DROP TABLE IF EXISTS devices;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS tips;
DROP TABLE IF EXISTS households;
DROP TABLE IF EXISTS users;

-- 1. users: one row per account (sign up / log in)
CREATE TABLE users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username      VARCHAR(50) NOT NULL,
    email         VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL, -- from PHP password_hash(), never plain text
    role          ENUM('student', 'household_manager') NOT NULL DEFAULT 'student',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. settings: one row per user (1:1) holding tariff and monthly budget
CREATE TABLE settings (
    user_id             INT UNSIGNED NOT NULL, -- PK and FK: enforces one row per user
    meter_id            VARCHAR(32) NULL,
    tariff_per_kwh      DECIMAL(8,4) NOT NULL DEFAULT 0.0000, -- cedis per kWh
    monthly_budget      DECIMAL(10,2) NOT NULL DEFAULT 0.00, -- cedis per month
    opening_credit      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    opening_credit_at   DATETIME NULL,
    usual_topup_amount  DECIMAL(10,2) NULL,
    usual_topup_days    SMALLINT NULL,
    updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (user_id),

    CONSTRAINT fk_settings_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,

    CONSTRAINT chk_settings_tariff CHECK (tariff_per_kwh >= 0),
    CONSTRAINT chk_settings_budget CHECK (monthly_budget >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. readings: many per user (1:N).
-- kwh = cumulative meter total on this date, not units used that day.
CREATE TABLE readings (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id      INT UNSIGNED NOT NULL,
    reading_date DATE NOT NULL,
    kwh          DECIMAL(10,2) NOT NULL,
    note         VARCHAR(255) NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_readings_user_date (user_id, reading_date), -- fast monthly queries

    CONSTRAINT fk_readings_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,

    CONSTRAINT chk_readings_kwh CHECK (kwh >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. topups: many per user (1:N). amount in cedis.
CREATE TABLE topups (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    topup_date DATE NOT NULL,
    amount     DECIMAL(10,2) NOT NULL,
    note       VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_topups_user_date (user_id, topup_date),

    CONSTRAINT fk_topups_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,

    CONSTRAINT chk_topups_amount CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. tips: energy-saving tips shown to everyone (no user link, no relationship)
CREATE TABLE tips (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title      VARCHAR(100) NOT NULL,
    body       VARCHAR(500) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Starter tips (real data, safe to keep)
INSERT INTO tips (title, body) VALUES
    ('Unplug idle chargers', 'Chargers and adapters draw a little power even when nothing is connected.'),
    ('Use LED bulbs', 'LED bulbs give the same light as older bulbs for a fraction of the electricity.'),
    ('Switch off, do not stand by', 'Turn TVs, fans and laptops off at the socket when you leave the room.');

-- Sample data and the 2 test accounts come in a separate seed script.
-- Passwords must be hashed with PHP password_hash(), so they are not typed in here.