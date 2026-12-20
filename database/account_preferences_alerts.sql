-- Apply after households.sql to existing and newly initialized databases.
ALTER TABLE settings
    ADD COLUMN low_credit_days SMALLINT NOT NULL DEFAULT 3,
    ADD COLUMN budget_warn_pct SMALLINT NOT NULL DEFAULT 80,
    ADD COLUMN reading_reminder_days SMALLINT NOT NULL DEFAULT 7,
    ADD CONSTRAINT chk_settings_low_credit CHECK (low_credit_days BETWEEN 1 AND 14),
    ADD CONSTRAINT chk_settings_warn_pct CHECK (budget_warn_pct BETWEEN 50 AND 100),
    ADD CONSTRAINT chk_settings_reminder CHECK (reading_reminder_days BETWEEN 1 AND 30);

CREATE TABLE IF NOT EXISTS alerts (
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
