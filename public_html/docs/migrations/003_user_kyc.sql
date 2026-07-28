-- User KYC (BVN/NIN) for Monnify reserved accounts + multi-bank virtual account storage
USE vtu_platform;

ALTER TABLE users
    ADD COLUMN bvn VARCHAR(11) NULL AFTER phone,
    ADD COLUMN nin VARCHAR(11) NULL AFTER bvn,
    ADD COLUMN kyc_submitted_at DATETIME NULL AFTER nin,
    ADD COLUMN monnify_account_reference VARCHAR(64) NULL AFTER virtual_account_provider,
    ADD COLUMN virtual_accounts_json JSON NULL AFTER monnify_account_reference;
