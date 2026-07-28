<?php
/**
 * Smile Internet Service Class
 *
 * Upstream provider API:
 * POST /api/v1/purchase/smile
 * Body (bundle): { "service_id": "smile-bundle", "plan_id": "5", "account_type": "phone_number", "number": "08012345678" }
 * Body (airtime): { "service_id": "smile-airtime", "amount": "100", "account_type": "account_number", "number": "08012345678" }
 * Auth: Authorization: Bearer YOUR_API_KEY
 */

defined('APP_RUNNING') or die('Direct access forbidden');

class Smile {
    private $pdo;
    private $serviceType = 'smile';
    private $transactionType = 'smile';

    public const MIN_AIRTIME = 100;
    public const MAX_AIRTIME = 50000;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function getPlans() {
        try {
            $stmt = $this->pdo->query(
                "SELECT id, name, data_amount, validity, price, api_price, api_plan_id
                 FROM smile_plans WHERE status = 'active' ORDER BY price ASC"
            );
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            ProviderPurchaseHelper::log('smile.log', 'smile', 'get_plans_error', $e->getMessage());
            return [];
        }
    }

    public function getPlan(int $planId) {
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM smile_plans WHERE id = ? AND status = \'active\' LIMIT 1');
            $stmt->execute([$planId]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Purchase a Smile data bundle.
     *
     * @param string $accountType phone_number|account_number
     */
    public function purchase(int $userId, int $planId, string $identifier, bool $isApi = false, string $accountType = 'phone_number') {
        $accountType = ProviderPurchaseHelper::normalizeAccountType($accountType);
        $numberResult = $this->resolveNumber($identifier);
        if (!$numberResult['success']) {
            return $numberResult;
        }

        $plan = $this->getPlan($planId);
        if (!$plan) {
            return ['success' => false, 'message' => 'Invalid user or Smile plan.'];
        }

        if (empty($plan['api_plan_id'])) {
            return ['success' => false, 'message' => 'This Smile plan is not configured for API purchase.'];
        }

        return $this->executePurchase(
            $userId,
            $numberResult['number'],
            $isApi,
            'Smile Bundle',
            $plan,
            function (array $planRow, string $providerNumber) use ($accountType) {
                return [
                    'service_id' => 'smile-bundle',
                    'plan_id' => (string) $planRow['api_plan_id'],
                    'account_type' => $accountType,
                    'number' => $providerNumber,
                ];
            }
        );
    }

    /**
     * Purchase Smile airtime (custom amount).
     *
     * @param string $accountType phone_number|account_number
     */
    public function purchaseAirtime(int $userId, float $amount, string $identifier, bool $isApi = false, string $accountType = 'phone_number') {
        $accountType = ProviderPurchaseHelper::normalizeAccountType($accountType);
        $numberResult = $this->resolveNumber($identifier);
        if (!$numberResult['success']) {
            return $numberResult;
        }

        $amount = round($amount, 2);
        if ($amount < self::MIN_AIRTIME) {
            return ['success' => false, 'message' => 'Minimum Smile airtime amount is ₦' . number_format(self::MIN_AIRTIME) . '.'];
        }
        if ($amount > self::MAX_AIRTIME) {
            return ['success' => false, 'message' => 'Maximum Smile airtime amount is ₦' . number_format(self::MAX_AIRTIME) . '.'];
        }

        $plan = [
            'name' => 'Smile Airtime',
            'data_amount' => '₦' . number_format($amount, 0),
            'price' => $amount,
            'api_price' => $amount,
            'airtime_amount' => (string) (int) $amount,
        ];

        return $this->executePurchase(
            $userId,
            $numberResult['number'],
            $isApi,
            'Smile Airtime',
            $plan,
            function (array $planRow, string $providerNumber) use ($accountType) {
                return [
                    'service_id' => 'smile-airtime',
                    'amount' => (string) $planRow['airtime_amount'],
                    'account_type' => $accountType,
                    'number' => $providerNumber,
                ];
            }
        );
    }

    /** @return array{success:bool,number?:string,message?:string} */
    private function resolveNumber(string $identifier): array {
        $number = ProviderPurchaseHelper::normalizeLocalNumber($identifier);
        if (!preg_match('/^0\d{10}$/', $number)) {
            return ['success' => false, 'message' => 'Invalid Smile number. Use format 08012345678.'];
        }
        return ['success' => true, 'number' => $number];
    }

    private function executePurchase(int $userId, string $number, bool $isApi, string $serviceLabel, array $plan, callable $buildPayload): array {
        try {
            return ProviderPurchaseHelper::execute([
                'pdo' => $this->pdo,
                'service_type' => $this->serviceType,
                'service_label' => $serviceLabel,
                'transaction_type' => $this->transactionType,
                'log_file' => 'smile.log',
                'default_endpoint' => '/api/v1/purchase/smile',
                'endpoint_strip_suffixes' => [
                    '/api/v1/purchase/smile',
                    '/api/smile-data/',
                    '/api/smile-data',
                ],
                'user_id' => $userId,
                'plan' => $plan,
                'number' => $number,
                'is_api' => $isApi,
                'build_payload' => $buildPayload,
            ]);
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
