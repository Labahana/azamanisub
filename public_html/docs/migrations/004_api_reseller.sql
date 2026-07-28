-- Reseller API: request logging and per-key rate limits

ALTER TABLE api_keys
    ADD COLUMN rate_limit INT UNSIGNED NOT NULL DEFAULT 100 AFTER is_active,
    ADD COLUMN request_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER rate_limit;

CREATE TABLE IF NOT EXISTS api_request_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL DEFAULT 0,
    api_key_id INT UNSIGNED NOT NULL DEFAULT 0,
    endpoint VARCHAR(100) NOT NULL DEFAULT '',
    method VARCHAR(10) NOT NULL DEFAULT 'GET',
    request_data TEXT NULL,
    status_code SMALLINT UNSIGNED NOT NULL DEFAULT 200,
    response_data TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_key_time (api_key_id, created_at),
    INDEX idx_created (created_at)
) ENGINE=InnoDB;
