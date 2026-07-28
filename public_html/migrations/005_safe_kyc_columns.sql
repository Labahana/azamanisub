-- ============================================================
-- Migration 005 — Add KYC + wallet columns to users table
-- Run each line ONE AT A TIME in phpMyAdmin SQL tab.
-- #1060 "Duplicate column name" = already exists = skip it.
-- ============================================================

ALTER TABLE `users` ADD COLUMN `bvn` VARCHAR(11) NULL AFTER `phone`;

ALTER TABLE `users` ADD COLUMN `nin` VARCHAR(11) NULL AFTER `bvn`;

ALTER TABLE `users` ADD COLUMN `kyc_submitted_at` DATETIME NULL AFTER `nin`;

ALTER TABLE `users` ADD COLUMN `monnify_account_reference` VARCHAR(64) NULL AFTER `virtual_account_provider`;

ALTER TABLE `users` ADD COLUMN `paymentpoint_customer_id` VARCHAR(64) NULL AFTER `monnify_account_reference`;

ALTER TABLE `users` ADD COLUMN `virtual_accounts_json` JSON NULL AFTER `paymentpoint_customer_id`;

ALTER TABLE `payment_gateways` MODIFY COLUMN `api_key` TEXT NULL;

ALTER TABLE `payment_gateways` MODIFY COLUMN `secret_key` TEXT NULL;

-- Verify: should return 6 rows
SHOW COLUMNS FROM `users` WHERE Field IN (
  'bvn','nin','kyc_submitted_at',
  'monnify_account_reference','paymentpoint_customer_id','virtual_accounts_json'
);
