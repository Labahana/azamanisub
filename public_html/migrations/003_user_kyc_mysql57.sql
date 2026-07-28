-- User KYC columns for older MySQL / MariaDB (no IF NOT EXISTS support)
-- Run each statement separately in phpMyAdmin. Ignore "Duplicate column" errors.

ALTER TABLE users ADD COLUMN bvn VARCHAR(11) NULL AFTER phone;
ALTER TABLE users ADD COLUMN nin VARCHAR(11) NULL AFTER bvn;
ALTER TABLE users ADD COLUMN kyc_submitted_at DATETIME NULL AFTER nin;
ALTER TABLE users ADD COLUMN monnify_account_reference VARCHAR(64) NULL AFTER virtual_account_provider;
ALTER TABLE users ADD COLUMN paymentpoint_customer_id VARCHAR(64) NULL AFTER monnify_account_reference;
ALTER TABLE users ADD COLUMN virtual_accounts_json JSON NULL AFTER paymentpoint_customer_id;
