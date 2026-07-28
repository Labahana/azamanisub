-- Referral system fixes (run once in phpMyAdmin)
-- Allows multiple purchase commissions; adds first_purchase type

ALTER TABLE `referral_bonuses`
    MODIFY COLUMN `type` ENUM('signup', 'first_purchase', 'purchase') NOT NULL DEFAULT 'signup';

ALTER TABLE `referral_bonuses`
    ADD COLUMN `transaction_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'transactions.id for purchase commissions' AFTER `type`;

ALTER TABLE `referral_bonuses`
    DROP INDEX `unique_referral`;

ALTER TABLE `referral_bonuses`
    ADD UNIQUE KEY `unique_purchase_tx` (`transaction_id`);

INSERT IGNORE INTO `settings` (`name`, `value`, `type`, `description`) VALUES
('referral_credit_wallet', 'bonus_balance', 'string', 'Referrer earnings wallet: bonus_balance or balance');
