-- User KYC (BVN/NIN) for virtual account funding + multi-bank storage
-- Run once on existing databases.

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS bvn VARCHAR(11) NULL AFTER phone,
    ADD COLUMN IF NOT EXISTS nin VARCHAR(11) NULL AFTER bvn,
    ADD COLUMN IF NOT EXISTS kyc_submitted_at DATETIME NULL AFTER nin,
    ADD COLUMN IF NOT EXISTS monnify_account_reference VARCHAR(64) NULL AFTER virtual_account_provider,
    ADD COLUMN IF NOT EXISTS paymentpoint_customer_id VARCHAR(64) NULL AFTER monnify_account_reference,
    ADD COLUMN IF NOT EXISTS virtual_accounts_json JSON NULL AFTER paymentpoint_customer_id;
