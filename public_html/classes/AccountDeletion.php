<?php
/**
 * Account deletion (App Store / Play Store compliance).
 * Anonymizes PII and deactivates the account while preserving transaction history.
 */

defined('APP_RUNNING') or die('Direct access forbidden');

class AccountDeletion {
    /**
     * @return array{success:bool,message:string}
     */
    public static function deleteWithPassword(int $userId, string $password): array {
        if ($userId <= 0 || $password === '') {
            return ['success' => false, 'message' => 'Password is required to delete your account.'];
        }

        $pdo = Database::getInstance()->getConnection();

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? FOR UPDATE');
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                $pdo->rollBack();
                return ['success' => false, 'message' => 'Account not found.'];
            }

            if (($user['status'] ?? '') !== 'active') {
                $pdo->rollBack();
                return ['success' => false, 'message' => 'This account is already inactive or deleted.'];
            }

            if (!password_verify($password, (string) $user['password'])) {
                $pdo->rollBack();
                return ['success' => false, 'message' => 'Incorrect password.'];
            }

            $balance = (float) ($user['balance'] ?? 0);
            $bonus = (float) ($user['bonus_balance'] ?? 0);
            if ($balance > 0.009 || $bonus > 0.009) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'message' => 'Your wallet must be empty (₦0.00) before you can delete your account. Spend or transfer your balance first.',
                ];
            }

            $email = 'deleted_' . $userId . '_' . time() . '@invalid.local';
            $phone = substr('d' . $userId . substr((string) time(), -6), 0, 20);
            $newPassword = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
            $newPin = password_hash((string) random_int(1000, 9999), PASSWORD_DEFAULT);

            $sets = [
                'first_name = ?',
                'last_name = ?',
                'email = ?',
                'phone = ?',
                'password = ?',
                'transaction_pin = ?',
                'status = ?',
            ];
            $params = ['Deleted', 'User', $email, $phone, $newPassword, $newPin, 'inactive'];

            $nullableCols = [
                'email_verified' => 0,
                'reset_token' => null,
                'reset_expires' => null,
                'login_attempts' => 0,
                'login_locked_until' => null,
                'pin_attempts' => 0,
                'pin_locked_until' => null,
                'referral_code' => 'DEL' . $userId,
                'bvn' => null,
                'nin' => null,
                'kyc_submitted_at' => null,
                'virtual_account_number' => null,
                'virtual_account_name' => null,
                'virtual_bank_name' => null,
                'virtual_account_provider' => null,
                'monnify_account_reference' => null,
                'paymentpoint_customer_id' => null,
                'virtual_accounts_json' => null,
            ];

            foreach ($nullableCols as $col => $val) {
                if (!users_has_column($pdo, $col)) {
                    continue;
                }
                if ($val === null) {
                    $sets[] = "{$col} = NULL";
                } else {
                    $sets[] = "{$col} = ?";
                    $params[] = $val;
                }
            }

            $params[] = $userId;
            $pdo->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);

            try {
                $pdo->prepare("UPDATE reseller_api_keys SET status = 'revoked' WHERE user_id = ?")
                    ->execute([$userId]);
            } catch (Throwable $e) {
                // optional table
            }

            $pdo->commit();
            error_log("AccountDeletion: user #{$userId} anonymized and set inactive");
            return [
                'success' => true,
                'message' => 'Your account has been deleted. You can no longer sign in.',
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('AccountDeletion failed: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Could not delete account. Please try again or contact support.'];
        }
    }
}
