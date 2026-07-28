<?php
/**
 * Alpha Internet Service Class
 *
 * Upstream provider API:
 * POST /api/v1/purchase/alpha
 * Body: { "service_id": "alpha", "plan_id": "8", "number": "08012345678" }
 * Auth: Authorization: Bearer YOUR_API_KEY
 */

defined('APP_RUNNING') or die('Direct access forbidden');

class Alpha {
    private $pdo;
    private $serviceType = 'alpha';
    private $serviceLabel = 'Alpha Internet';

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function getPlans() {
        try {
            $stmt = $this->pdo->query(
                "SELECT id, name, data_amount, validity, price, api_price, api_plan_id
                 FROM alpha_plans WHERE status = 'active' ORDER BY price ASC"
            );
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            ProviderPurchaseHelper::log('alpha.log', 'alpha', 'get_plans_error', $e->getMessage());
            return [];
        }
    }

    public function getPlan(int $planId) {
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM alpha_plans WHERE id = ? AND status = \'active\' LIMIT 1');
            $stmt->execute([$planId]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function purchase(int $userId, int $planId, string $phoneNumber, bool $isApi = false) {
        $numberResult = $this->resolveNumber($phoneNumber);
        if (!$numberResult['success']) {
            return $numberResult;
        }
        $number = $numberResult['number'];

        $plan = $this->getPlan($planId);
        if (!$plan) {
            return ['success' => false, 'message' => 'Invalid user or Alpha plan.'];
        }

        if (empty($plan['api_plan_id'])) {
            return ['success' => false, 'message' => 'This Alpha plan is not configured for API purchase.'];
        }

        return ProviderPurchaseHelper::execute([
            'pdo' => $this->pdo,
            'service_type' => $this->serviceType,
            'service_label' => $this->serviceLabel,
            'transaction_type' => 'alpha',
            'log_file' => 'alpha.log',
            'default_endpoint' => '/api/v1/purchase/alpha',
            'endpoint_strip_suffixes' => [
                '/api/v1/purchase/alpha',
                '/api/alpha/',
                '/api/alpha',
            ],
            'user_id' => $userId,
            'plan' => $plan,
            'number' => $number,
            'is_api' => $isApi,
            'build_payload' => function (array $planRow, string $providerNumber) {
                return [
                    'service_id' => 'alpha',
                    'plan_id' => (string) $planRow['api_plan_id'],
                    'number' => $providerNumber,
                ];
            },
        ]);
    }

    /** @return array{success:bool,number?:string,message?:string} */
    private function resolveNumber(string $identifier): array {
        $number = ProviderPurchaseHelper::normalizeLocalNumber($identifier);
        if (!preg_match('/^0\d{10}$/', $number)) {
            return ['success' => false, 'message' => 'Invalid Alpha account number. Use format 08012345678.'];
        }
        return ['success' => true, 'number' => $number];
    }
}
