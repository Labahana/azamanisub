-- Move legacy bonus_balance into main wallet (run once after deploying wallet changes)
-- Safe to run multiple times: only affects rows where bonus_balance > 0

UPDATE `users`
SET `balance` = `balance` + `bonus_balance`,
    `bonus_balance` = 0
WHERE `bonus_balance` > 0;
