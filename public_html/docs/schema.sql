-- VTU Platform — MySQL 8+ / MariaDB schema (XAMPP)
-- Fresh install: import this file to create the full database.
-- Existing installs: apply docs/migrations/*.sql in order instead.
--
-- Migration history:
--   002_payment_gateways.sql — payment_gateways table, user virtual account columns
--   003_user_kyc.sql         — bvn, nin, kyc_submitted_at, monnify_account_reference, virtual_accounts_json
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS vtu_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vtu_platform;

-- Users
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(191) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NULL,
    bvn VARCHAR(11) NULL,
    nin VARCHAR(11) NULL,
    kyc_submitted_at DATETIME NULL,
    role ENUM('user','reseller','agent') DEFAULT 'user',
    status ENUM('pending','active','suspended','banned') DEFAULT 'pending',
    wallet_balance DECIMAL(14,2) DEFAULT 0.00,
    virtual_bank_name VARCHAR(100) NULL,
    virtual_account_number VARCHAR(30) NULL,
    virtual_account_name VARCHAR(150) NULL,
    virtual_account_provider VARCHAR(50) NULL,
    monnify_account_reference VARCHAR(64) NULL,
    virtual_accounts_json JSON NULL,
    transaction_pin VARCHAR(255) NULL,
    transaction_pin_set TINYINT(1) DEFAULT 0,
    pin_attempts TINYINT UNSIGNED DEFAULT 0,
    pin_locked_until DATETIME NULL,
    referral_code VARCHAR(20) NULL UNIQUE,
    referred_by INT UNSIGNED NULL,
    email_verified_at DATETIME NULL,
    email_verify_token VARCHAR(64) NULL,
    password_reset_token VARCHAR(64) NULL,
    password_reset_expires DATETIME NULL,
    discount_airtime DECIMAL(5,2) DEFAULT 0,
    discount_data DECIMAL(5,2) DEFAULT 0,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    INDEX idx_users_status (status),
    INDEX idx_users_phone (phone)
) ENGINE=InnoDB;

-- Admins
CREATE TABLE admins (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(191) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(150) NOT NULL,
    role ENUM('super_admin','admin','support') DEFAULT 'admin',
    status ENUM('active','inactive') DEFAULT 'active',
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL
) ENGINE=InnoDB;

-- Wallet ledger
CREATE TABLE wallet_transactions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    type ENUM('credit','debit') NOT NULL,
    source VARCHAR(50) NOT NULL,
    amount DECIMAL(14,2) NOT NULL,
    balance_before DECIMAL(14,2) NOT NULL,
    balance_after DECIMAL(14,2) NOT NULL,
    reference VARCHAR(64) NOT NULL,
    description VARCHAR(255) NULL,
    meta JSON NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_wallet_user (user_id),
    INDEX idx_wallet_ref (reference),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Service transactions
CREATE TABLE transactions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    service_type VARCHAR(30) NOT NULL,
    network VARCHAR(30) NULL,
    amount DECIMAL(14,2) NOT NULL,
    phone VARCHAR(30) NULL,
    plan_id INT UNSIGNED NULL,
    reference VARCHAR(64) NOT NULL UNIQUE,
    provider_reference VARCHAR(100) NULL,
    status ENUM('pending','processing','success','failed','refunded') DEFAULT 'pending',
    provider_response JSON NULL,
    meta JSON NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    INDEX idx_tx_user (user_id),
    INDEX idx_tx_status (status),
    INDEX idx_tx_created (created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Payment gateway configuration (admin-managed)
CREATE TABLE payment_gateways (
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

-- Payment gateway records
CREATE TABLE payment_transactions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    gateway VARCHAR(30) NOT NULL,
    amount DECIMAL(14,2) NOT NULL,
    reference VARCHAR(64) NOT NULL UNIQUE,
    status ENUM('pending','success','failed') DEFAULT 'pending',
    meta JSON NULL,
    paid_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_pay_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Data plans
CREATE TABLE data_plans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    network VARCHAR(30) NOT NULL,
    api_provider_id INT UNSIGNED NULL,
    size VARCHAR(50) NOT NULL,
    validity VARCHAR(50) NULL,
    price DECIMAL(12,2) NOT NULL,
    api_price DECIMAL(12,2) NULL,
    category VARCHAR(30) DEFAULT 'direct',
    variation_code VARCHAR(80) NOT NULL,
    service_id VARCHAR(50) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    INDEX idx_dp_network (network, is_active)
) ENGINE=InnoDB;

-- Cable plans
CREATE TABLE cable_plans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    provider VARCHAR(50) NOT NULL,
    api_provider_id INT UNSIGNED NULL,
    name VARCHAR(150) NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    api_price DECIMAL(12,2) NULL,
    variation_code VARCHAR(80) NOT NULL,
    service_id VARCHAR(50) NOT NULL,
    is_active TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

-- Electricity discos
CREATE TABLE electricity_plans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    service_id VARCHAR(80) NOT NULL,
    api_provider_id INT UNSIGNED NULL,
    min_amount DECIMAL(12,2) DEFAULT 500.00,
    is_active TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

-- Exam PIN plans
CREATE TABLE exam_plans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    exam_type VARCHAR(50) NOT NULL,
    service_id VARCHAR(80) NOT NULL,
    api_provider_id INT UNSIGNED NULL,
    variation_code VARCHAR(80) NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    api_price DECIMAL(12,2) NULL,
    is_active TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

-- Networks
CREATE TABLE networks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    slug VARCHAR(30) NOT NULL UNIQUE,
    logo VARCHAR(255) NULL,
    is_active TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

-- API providers
CREATE TABLE api_providers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(50) NOT NULL UNIQUE,
    service_type VARCHAR(30) NOT NULL,
    priority TINYINT UNSIGNED DEFAULT 1,
    is_active TINYINT(1) DEFAULT 1,
    config JSON NULL,
    INDEX idx_provider_service (service_type, is_active)
) ENGINE=InnoDB;

-- API keys (resellers)
CREATE TABLE api_keys (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    label VARCHAR(100) NOT NULL,
    public_key VARCHAR(64) NOT NULL UNIQUE,
    secret_hash VARCHAR(255) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    rate_limit INT UNSIGNED NOT NULL DEFAULT 100,
    request_count INT UNSIGNED NOT NULL DEFAULT 0,
    last_used_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE api_request_logs (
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

-- Referrals
CREATE TABLE referrals (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    referrer_id INT UNSIGNED NOT NULL,
    referred_id INT UNSIGNED NOT NULL UNIQUE,
    status ENUM('pending','paid','void') DEFAULT 'pending',
    bonus_amount DECIMAL(12,2) NULL,
    paid_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (referrer_id) REFERENCES users(id),
    FOREIGN KEY (referred_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- Settings (key-value)
CREATE TABLE settings (
    `key` VARCHAR(100) PRIMARY KEY,
    value JSON NOT NULL,
    updated_at DATETIME NULL
) ENGINE=InnoDB;

-- Activity logs
CREATE TABLE activity_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    admin_id INT UNSIGNED NULL,
    action VARCHAR(80) NOT NULL,
    description TEXT NULL,
    meta JSON NULL,
    ip_address VARCHAR(45) NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_log_created (created_at)
) ENGINE=InnoDB;

-- Rate limits
CREATE TABLE rate_limits (
    rate_key VARCHAR(191) PRIMARY KEY,
    hits INT UNSIGNED DEFAULT 0,
    reset_at INT UNSIGNED NOT NULL
) ENGINE=InnoDB;

-- Login attempts
CREATE TABLE login_attempts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    identifier VARCHAR(191) NOT NULL,
    type VARCHAR(20) NOT NULL,
    ip_address VARCHAR(45) NULL,
    attempted_at DATETIME NOT NULL,
    INDEX idx_login_id (identifier, type)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- Seed default admin (password: Admin@12345)
INSERT INTO admins (email, password, name, role, status, created_at) VALUES
('admin@vtuplatform.test', '$2y$12$n0knHPv4NacT/Amy/soH8.D8BxtVCdA2RLuqCBoC0cUl/pZR/9SoC', 'Super Admin', 'super_admin', 'active', NOW());

INSERT INTO settings (`key`, value, updated_at) VALUES
('app', '{"name":"VTU Platform","currency":"NGN"}', NOW()),
('dashboard_notification', '{"enabled":false,"subject":"Notifications","body":"","revision":0}', NOW());

INSERT INTO networks (name, slug, is_active) VALUES
('MTN', 'mtn', 1), ('Airtel', 'airtel', 1), ('Glo', 'glo', 1), ('9mobile', '9mobile', 1);

INSERT INTO payment_gateways (name, title, status, base_url, created_at) VALUES
('monnify', 'Monnify', 'inactive', 'https://api.monnify.com', NOW()),
('payvessel', 'Payvessel', 'inactive', 'https://api.payvessel.com', NOW()),
('paymentpoint', 'PaymentPoint', 'inactive', 'https://api.paymentpoint.co', NOW());

-- API providers are registered via Admin → API Providers (full service URLs + API key in config JSON).
