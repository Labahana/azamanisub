-- Payment gateway configuration (virtual account funding flow)
USE vtu_platform;

CREATE TABLE IF NOT EXISTS payment_gateways (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    title VARCHAR(100) NOT NULL,
    api_key VARCHAR(255) NULL,
    secret_key VARCHAR(255) NULL,
    contract_code VARCHAR(100) NULL,
    base_url VARCHAR(255) NULL,
    status ENUM('active','inactive') DEFAULT 'inactive',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

ALTER TABLE users
    ADD COLUMN virtual_bank_name VARCHAR(100) NULL AFTER wallet_balance,
    ADD COLUMN virtual_account_number VARCHAR(30) NULL AFTER virtual_bank_name,
    ADD COLUMN virtual_account_name VARCHAR(150) NULL AFTER virtual_account_number,
    ADD COLUMN virtual_account_provider VARCHAR(50) NULL AFTER virtual_account_name;

INSERT INTO payment_gateways (name, title, status, base_url, created_at) VALUES
    ('monnify', 'Monnify', 'inactive', 'https://api.monnify.com', NOW()),
    ('payvessel', 'Payvessel', 'inactive', 'https://api.payvessel.com', NOW()),
    ('paymentpoint', 'PaymentPoint', 'inactive', 'https://api.paymentpoint.co', NOW())
ON DUPLICATE KEY UPDATE title = VALUES(title);
