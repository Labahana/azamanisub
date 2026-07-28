-- KYC + payment gateway schema fixes (run on existing production DB)
-- Safe to run statements one-by-one; ignore "Duplicate column" errors.

ALTER TABLE users ADD COLUMN bvn VARCHAR(11) NULL AFTER phone;
ALTER TABLE users ADD COLUMN nin VARCHAR(11) NULL AFTER bvn;
ALTER TABLE users ADD COLUMN kyc_submitted_at DATETIME NULL AFTER nin;
ALTER TABLE users ADD COLUMN monnify_account_reference VARCHAR(64) NULL AFTER virtual_account_provider;
ALTER TABLE users ADD COLUMN paymentpoint_customer_id VARCHAR(64) NULL AFTER monnify_account_reference;
ALTER TABLE users ADD COLUMN virtual_accounts_json JSON NULL AFTER paymentpoint_customer_id;

ALTER TABLE payment_gateways MODIFY COLUMN api_key TEXT NULL;
ALTER TABLE payment_gateways MODIFY COLUMN secret_key TEXT NULL;
