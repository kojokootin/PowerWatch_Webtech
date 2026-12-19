/* @author enoch.nartey */

-- Run once after the appliances and smart reader schemas.
CREATE TABLE households (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    home_user_id INT UNSIGNED NULL,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_households_home_user (home_user_id),
    CONSTRAINT fk_households_home_user FOREIGN KEY (home_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE household_members (
    user_id INT UNSIGNED NOT NULL,
    household_id INT UNSIGNED NOT NULL,
    role ENUM('manager', 'member') NOT NULL,
    joined_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    KEY idx_household_members_household (household_id),
    CONSTRAINT fk_household_members_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_household_members_household FOREIGN KEY (household_id) REFERENCES households (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE household_invites (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    household_id INT UNSIGNED NOT NULL,
    email VARCHAR(100) NOT NULL,
    status ENUM('pending', 'accepted', 'declined') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_household_invites_email (household_id, email),
    KEY idx_household_invites_inbox (email, status),
    CONSTRAINT fk_household_invites_household FOREIGN KEY (household_id) REFERENCES households (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO households (home_user_id, name)
SELECT id, CONCAT(username, ' household') FROM users;

INSERT INTO household_members (user_id, household_id, role)
SELECT home_user_id, id, 'manager' FROM households;

ALTER TABLE settings ADD COLUMN household_id INT UNSIGNED NULL;
ALTER TABLE readings ADD COLUMN household_id INT UNSIGNED NULL;
ALTER TABLE topups ADD COLUMN household_id INT UNSIGNED NULL;
ALTER TABLE appliances ADD COLUMN household_id INT UNSIGNED NULL;
ALTER TABLE devices ADD COLUMN household_id INT UNSIGNED NULL;

UPDATE settings s JOIN households h ON h.home_user_id = s.user_id SET s.household_id = h.id;
UPDATE readings r JOIN households h ON h.home_user_id = r.user_id SET r.household_id = h.id;
UPDATE topups t JOIN households h ON h.home_user_id = t.user_id SET t.household_id = h.id;
UPDATE appliances a JOIN households h ON h.home_user_id = a.user_id SET a.household_id = h.id;
UPDATE devices d JOIN households h ON h.home_user_id = d.user_id SET d.household_id = h.id;

ALTER TABLE settings
    MODIFY household_id INT UNSIGNED NOT NULL,
    ADD UNIQUE KEY uq_settings_household (household_id),
    ADD CONSTRAINT fk_settings_household FOREIGN KEY (household_id) REFERENCES households (id) ON DELETE CASCADE;
ALTER TABLE readings
    MODIFY household_id INT UNSIGNED NOT NULL,
    ADD KEY idx_readings_household_day (household_id, reading_date),
    ADD CONSTRAINT fk_readings_household FOREIGN KEY (household_id) REFERENCES households (id) ON DELETE CASCADE;
ALTER TABLE topups
    MODIFY household_id INT UNSIGNED NOT NULL,
    ADD KEY idx_topups_household_day (household_id, topup_date),
    ADD CONSTRAINT fk_topups_household FOREIGN KEY (household_id) REFERENCES households (id) ON DELETE CASCADE;
ALTER TABLE appliances
    MODIFY household_id INT UNSIGNED NOT NULL,
    ADD KEY idx_appliances_household (household_id),
    ADD CONSTRAINT fk_appliances_household FOREIGN KEY (household_id) REFERENCES households (id) ON DELETE CASCADE;
ALTER TABLE devices
    ADD UNIQUE KEY uq_devices_household (household_id),
    ADD CONSTRAINT fk_devices_household FOREIGN KEY (household_id) REFERENCES households (id) ON DELETE SET NULL;
