/* @author enoch.nartey */

CREATE TABLE IF NOT EXISTS demo_meter_state (
    user_id INT UNSIGNED NOT NULL,
    starting_kwh DECIMAL(10,2) NOT NULL,
    elapsed_minutes INT UNSIGNED NOT NULL DEFAULT 0,
    watt_minutes BIGINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (user_id),
    CONSTRAINT fk_demo_meter_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
