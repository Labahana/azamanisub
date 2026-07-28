<?php
/**
 * Kirani Internet Service Class
 *
 * Upstream provider API:
 * POST /api/v1/purchase/kirani
 * Body: { "service_id": "kirani", "amount": "100", "number": "08012345678" }
 * Auth: Authorization: Bearer YOUR_API_KEY
 *
 * api_plan_id on each plan should hold the provider amount code (e.g. "100", "1000").
 */

defined('APP_RUNNING') or die('Direct access forbidden');

class Kirani {
    private $pdo;
    private $serviceType = 'kirani';
    private $serviceLabel = 'Kirani';

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function getPlans() {
        try {
            $stmt = $this->pdo->query(
                "SELECT id, name, data_amount, validity, price, api_price, api_plan_id
                 FROM kirani_plans WHERE status = 'active' ORDER BY price ASC"
            );
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            ProviderPurchaseHelper::log('kirani.log', 'kirani', 'get_plans_error', $e->getMessage());
            return [];
        }
    }

    public function getPlan(int $planId) {
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM kirani_plans WHERE id = ? AND status = \'active\' LIMIT 1');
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
            return ['success' => false, 'message' => 'Invalid user or Kirani plan.'];
        }

        $providerAmount = trim((string) ($plan['api_plan_id'] ?? ''));
        if ($providerAmount === '') {
            $providerAmount = (string) (int) $plan['price'];
        }

        return ProviderPurchaseHelper::execute([
            'pdo' => $this->pdo,
            'service_type' => $this->serviceType,
            'service_label' => $this->serviceLabel,
            'transaction_type' => 'kirani',
            'log_file' => 'kirani.log',
            'default_endpoint' => '/api/v1/purchase/kirani',
            'endpoint_strip_suffixes' => [
                '/api/v1/purchase/kirani',
                '/api/kirani/',
                '/api/kirani',
            ],
            'user_id' => $userId,
            'plan' => $plan,
            'number' => $number,
            'is_api' => $isApi,
            'build_payload' => function (array $planRow, string $providerNumber) use ($providerAmount) {
                $amount = trim((string) ($planRow['api_plan_id'] ?? ''));
                if ($amount === '') {
                    $amount = (string) (int) $planRow['price'];
                }

                return [
                    'service_id' => 'kirani',
                    'amount' => $amount,
                    'number' => $providerNumber,
                ];
            },
        ]);
    }

    /** @return array{success:bool,number?:string,message?:string} */
    private function resolveNumber(string $identifier): array {
        $number = ProviderPurchaseHelper::normalizeLocalNumber($identifier);
        if (!preg_match('/^0\d{10}$/', $number)) {
            return ['success' => false, 'message' => 'Invalid Kirani account number. Use format 08012345678.'];
        }
        return ['success' => true, 'number' => $number];
    }
}
