/* @author enoch.nartey */

CREATE TABLE IF NOT EXISTS appliances (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    category ENUM('cooling', 'cooking', 'lighting', 'entertainment', 'charging', 'other')
        NOT NULL DEFAULT 'other',
    wattage DECIMAL(8,2) NOT NULL,
    hours_per_day DECIMAL(4,2) NOT NULL,
    quantity SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_appliances_user (user_id),
    CONSTRAINT fk_appliances_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT chk_appliances_name CHECK (CHAR_LENGTH(TRIM(name)) > 0),
    CONSTRAINT chk_appliances_wattage CHECK (wattage > 0),
    CONSTRAINT chk_appliances_hours CHECK (hours_per_day BETWEEN 0 AND 24),
    CONSTRAINT chk_appliances_quantity CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
