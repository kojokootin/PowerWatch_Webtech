SET NAMES utf8mb4;

-- Drop in any order: the household and reader tables added by
-- households.sql and smart_reader.sql point back at these ones.
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS household_invites;
DROP TABLE IF EXISTS household_members;
DROP TABLE IF EXISTS households;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS alerts;
DROP TABLE IF EXISTS appliances;
DROP TABLE IF EXISTS devices;
DROP TABLE IF EXISTS topups;
DROP TABLE IF EXISTS readings;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS tips;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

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
    meter_id            VARCHAR(32) NULL, -- prepaid meter number (enoch.nartey)
    tariff_per_kwh      DECIMAL(8,4) NOT NULL DEFAULT 0.0000, -- cedis per kWh
    monthly_budget      DECIMAL(10,2) NOT NULL DEFAULT 0.00, -- cedis per month
    opening_credit      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    opening_credit_at   DATETIME NULL,
    usual_topup_amount  DECIMAL(10,2) NULL,
    usual_topup_days    SMALLINT NULL,

    -- Alert levels (task 10.2). Read by the alert rules in api/lib/alerts.php.
    low_credit_days       SMALLINT NOT NULL DEFAULT 3,  -- warn at this many days left
    budget_warn_pct       SMALLINT NOT NULL DEFAULT 80, -- warn at this % of budget
    reading_reminder_days SMALLINT NOT NULL DEFAULT 7,  -- remind after this long with no reading

    updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (user_id),

    CONSTRAINT fk_settings_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,

    CONSTRAINT chk_settings_tariff CHECK (tariff_per_kwh >= 0),
    CONSTRAINT chk_settings_budget CHECK (monthly_budget >= 0),
    CONSTRAINT chk_settings_low_credit CHECK (low_credit_days BETWEEN 1 AND 14),
    CONSTRAINT chk_settings_warn_pct CHECK (budget_warn_pct BETWEEN 50 AND 100),
    CONSTRAINT chk_settings_reminder CHECK (reading_reminder_days BETWEEN 1 AND 30)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. readings: many per user (1:N).
-- kwh = cumulative meter total on this date, not units used that day.
CREATE TABLE readings (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id      INT UNSIGNED NOT NULL,
    reading_date DATE NOT NULL,
    kwh          DECIMAL(10,2) NOT NULL,
    note         VARCHAR(255) NULL,

    -- Task 10.3. reading_date stays the key for the daily maths; reading_at is
    -- the exact moment, which matters when a reader reports every 15 minutes.
    source       ENUM('manual', 'reader') NOT NULL DEFAULT 'manual',
    reading_at   DATETIME NULL,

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

-- 5. appliances: what the user owns, so the app can estimate each one's cost
-- (task 10.1). One meter cannot measure appliances separately, so these are
-- estimates worked out from the watts and hours the user enters.
CREATE TABLE appliances (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id        INT UNSIGNED NOT NULL,
    name           VARCHAR(60) NOT NULL,
    category       ENUM('cooling', 'cooking', 'lighting', 'entertainment', 'charging', 'other')
                   NOT NULL DEFAULT 'other',
    rated_power_w  INT UNSIGNED NOT NULL,         -- from the label on the appliance
    hours_per_day  DECIMAL(4,1) NOT NULL,
    quantity       SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_appliances_user (user_id),

    CONSTRAINT fk_appliances_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,

    CONSTRAINT chk_appliances_power CHECK (rated_power_w BETWEEN 1 AND 10000),
    CONSTRAINT chk_appliances_hours CHECK (hours_per_day BETWEEN 0 AND 24),
    CONSTRAINT chk_appliances_quantity CHECK (quantity BETWEEN 1 AND 50)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. alerts: warnings saved so the user can read them later and mark them read
-- (task 10.2).
CREATE TABLE alerts (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    type       ENUM('low_credit', 'budget_80', 'budget_100', 'no_reading', 'reader_offline', 'household')
               NOT NULL,
    message    VARCHAR(255) NOT NULL,
    is_read    TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_alerts_user_read (user_id, is_read), -- the header bell counts unread

    CONSTRAINT fk_alerts_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. devices: the clip-on light reader (task 10.3). user_id is NULL until the
-- reader is paired. The device key is hashed like a password, never stored raw.
CREATE TABLE devices (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id       INT UNSIGNED NULL,
    device_code   VARCHAR(12) NOT NULL,
    api_key_hash  VARCHAR(255) NULL,
    last_seen_at  DATETIME NULL,
    battery_pct   TINYINT UNSIGNED NULL,
    `signal`      ENUM('good', 'fair', 'poor') NULL, -- reserved word, so quoted
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_devices_code (device_code),
    KEY idx_devices_user (user_id),

    CONSTRAINT fk_devices_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE SET NULL,

    CONSTRAINT chk_devices_battery CHECK (battery_pct IS NULL OR battery_pct <= 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. password_resets: one-time tokens for forgotten passwords (task 10.5).
-- The token is hashed; it lasts 1 hour and works once.
CREATE TABLE password_resets (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    token_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at    DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_password_resets_user (user_id),

    CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. tips: energy-saving tips shown to everyone (no user link, no relationship)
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