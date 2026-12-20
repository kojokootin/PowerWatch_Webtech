CREATE TABLE IF NOT EXISTS login_attempts (
    login_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    failures TINYINT UNSIGNED NOT NULL DEFAULT 0,
    window_started BIGINT UNSIGNED NOT NULL DEFAULT 0,
    blocked_until BIGINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (login_key),
    KEY idx_login_attempts_window (window_started)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
