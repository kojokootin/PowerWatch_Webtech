/* @author enoch.nartey */

CREATE TABLE IF NOT EXISTS devices (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    device_code VARCHAR(12) NOT NULL,
    api_key_hash VARCHAR(255) NOT NULL,
    last_seen_at DATETIME NULL,
    battery_pct TINYINT UNSIGNED NULL,
    `signal` ENUM('good', 'fair', 'poor') NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_devices_code (device_code),
    UNIQUE KEY uq_devices_user (user_id),
    CONSTRAINT fk_devices_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT chk_devices_battery CHECK (battery_pct <= 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE readings
    MODIFY COLUMN kwh DECIMAL(11,3) NOT NULL,
    ADD COLUMN source ENUM('manual', 'reader') NOT NULL DEFAULT 'manual',
    ADD COLUMN reading_at DATETIME(6) NULL,
    ADD COLUMN reader_device_id INT UNSIGNED NULL,
    ADD COLUMN reader_pulses INT UNSIGNED NULL,
    ADD UNIQUE KEY uq_reader_report (reader_device_id, reading_at),
    ADD CONSTRAINT fk_readings_device FOREIGN KEY (reader_device_id) REFERENCES devices (id) ON DELETE SET NULL;
