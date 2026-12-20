-- Apply after households.sql. Existing meter readings are retained.
ALTER TABLE readings
    MODIFY kwh DECIMAL(14,6) NOT NULL,
    MODIFY source ENUM('manual', 'reader', 'simulated_meter') NOT NULL DEFAULT 'manual';

CREATE TABLE IF NOT EXISTS appliance_readers (
    appliance_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (appliance_id),
    CONSTRAINT fk_reader_appliance FOREIGN KEY (appliance_id) REFERENCES appliances (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS simulated_meter_samples (
    reading_id INT UNSIGNED NOT NULL,
    simulated_seconds INT UNSIGNED NOT NULL,
    watt_minutes DECIMAL(18,4) NOT NULL,
    appliance_readings JSON NOT NULL,
    PRIMARY KEY (reading_id),
    CONSTRAINT fk_meter_sample_reading FOREIGN KEY (reading_id) REFERENCES readings (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
