<?php

declare(strict_types=1);

namespace App;

use App\Config\TransactionStatus;
use App\Config\WalletSource;
use App\Exceptions\ApiException;
use App\Exceptions\WalletException;
use PDO;

/**
 * Shared VTU purchase flow: debit wallet → call external provider API → record transaction.
 */
abstract class BaseVtuService
{
    protected PDO $db;
    protected ApiHandler $http;
    protected ApiProvider $providers;
    protected Wallet $wallet;
    protected string $providerSlug;
    /** @var array<string, mixed>|null */
    protected ?array $providerRow = null;

    public function __construct(string $providerSlug = '', ?PDO $db = null, ?array $providerRow = null)
    {
        $this->providerSlug  = $providerSlug;
        $this->providerRow   = $providerRow;
        $this->db            = $db ?? \Database::getInstance();
        $this->http          = new ApiHandler();
        $this->providers     = new ApiProvider($this->db);
        $this->wallet        = new Wallet($this->db);
    }

    abstract protected function serviceType(): string;
    abstract protected function walletSource(): string;

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    abstract protected function callProvider(array $payload): array;

    /**
     * Execute purchase with PIN already verified by caller.
     * @param array<string, mixed> $data
     */
    public function purchase(int $userId, float $amount, array $data): array
    {
        if ($amount <= 0) {
            throw new WalletException('Invalid purchase amount.', 400);
        }

        $reference = generate_reference(strtoupper(substr($this->serviceType(), 0, 3)));
        $txId = $this->createTransaction($userId, $amount, $reference, $data);

        $this->db->beginTransaction();
        try {
            $this->wallet->debit(
                $userId,
                $amount,
                $this->walletSource(),
                $reference,
                ucfirst($this->serviceType()) . ' purchase',
                ['transaction_id' => $txId]
            );

            $this->updateTransaction($txId, TransactionStatus::PROCESSING);

            $providerResponse = $this->callProvider(array_merge($data, [
                'amount'    => $amount,
                'reference' => $reference,
            ]));

            $status = $this->mapProviderStatus($providerResponse);
            $this->updateTransaction(
                $txId,
                $status,
                $providerResponse,
                $providerResponse['request_id'] ?? $providerResponse['transactionId'] ?? null
            );

            if ($status === TransactionStatus::FAILED) {
                $this->wallet->credit(
                    $userId,
                    $amount,
                    WalletSource::REFUND,
                    $reference . '-REF',
                    'Refund for failed ' . $this->serviceType(),
                    ['transaction_id' => $txId]
                );
            }

            $this->db->commit();

            return [
                'success'        => $status === TransactionStatus::SUCCESS,
                'pending'        => $status === TransactionStatus::PROCESSING,
                'reference'      => $reference,
                'status'         => $status,
                'transaction_id' => $txId,
                'provider'       => $providerResponse,
                'wallet_balance' => $this->fetchWalletBalance($userId),
            ];
        } catch (WalletException $e) {
            $this->db->rollBack();
            $this->updateTransaction($txId, TransactionStatus::FAILED, ['error' => $e->getMessage()]);
            throw $e;
        } catch (ApiException $e) {
            $this->db->rollBack();
            $this->updateTransaction($txId, TransactionStatus::FAILED, [
                'error'    => $e->getMessage(),
                'provider' => $e->providerResponse(),
            ]);
            throw $e;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            app_log($this->serviceType() . ' purchase error', 'error', $e);
            throw new ApiException('Purchase could not be completed.', 500, null, $e);
        }
    }

    protected function fetchWalletBalance(int $userId): float
    {
        $stmt = $this->db->prepare('SELECT wallet_balance FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();

        return $row ? (float) $row['wallet_balance'] : 0.0;
    }

    /** @param array<string, mixed> $data */
    protected function createTransaction(int $userId, float $amount, string $reference, array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO transactions
             (user_id, service_type, network, amount, phone, plan_id, reference, status, meta, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            $userId,
            $this->serviceType(),
            $data['network'] ?? null,
            $amount,
            $data['phone'] ?? $data['meter_number'] ?? $data['smartcard'] ?? null,
            $data['plan_id'] ?? null,
            $reference,
            TransactionStatus::PENDING,
            json_encode($data),
        ]);
        return (int) $this->db->lastInsertId();
    }

    protected function updateTransaction(
        int $id,
        string $status,
        ?array $providerResponse = null,
        ?string $providerReference = null
    ): void {
        $stmt = $this->db->prepare(
            'UPDATE transactions SET status = ?, provider_reference = ?,
             provider_response = ?, updated_at = NOW() WHERE id = ?'
        );
        $stmt->execute([
            $status,
            $providerReference,
            $providerResponse ? json_encode($providerResponse) : null,
            $id,
        ]);
    }

    protected function refundIfDebited(int $userId, float $amount, string $reference, int $txId): void
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM wallet_transactions
             WHERE user_id = ? AND reference = ? AND type = ? LIMIT 1'
        );
        $stmt->execute([$userId, $reference, \App\Config\WalletType::DEBIT]);
        if (!$stmt->fetch()) {
            return;
        }

        $refStmt = $this->db->prepare(
            'SELECT id FROM wallet_transactions
             WHERE user_id = ? AND reference = ? AND type = ? LIMIT 1'
        );
        $refStmt->execute([$userId, $reference . '-REF', \App\Config\WalletType::CREDIT]);
        if ($refStmt->fetch()) {
            return;
        }

        try {
            $this->db->beginTransaction();
            $this->wallet->credit(
                $userId,
                $amount,
                WalletSource::REFUND,
                $reference . '-REF',
                'Auto refund',
                ['transaction_id' => $txId]
            );
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            app_log('Refund failed for tx ' . $txId, 'error', $e);
        }
    }

    /** @param array<string, mixed> $response */
    protected function mapProviderStatus(array $response): string
    {
        $status = provider_nested_transaction_status($response)
            ?? provider_envelope_status($response);

        if ($status !== null && provider_status_is_pending($status)) {
            return TransactionStatus::PROCESSING;
        }

        return provider_response_is_success($response)
            ? TransactionStatus::SUCCESS
            : TransactionStatus::FAILED;
    }

    /** @return array<string, mixed> */
    protected function providerConfig(): array
    {
        if ($this->providerRow) {
            return api_provider_config($this->providerRow);
        }
        $row = $this->providers->getBySlug($this->providerSlug);
        if ($row) {
            return api_provider_config($row);
        }
        return $this->providers->credentials($this->providerSlug);
    }

    /** @return array<string, string> */
    protected function providerHeaders(): array
    {
        return provider_auth_headers($this->providerConfig());
    }

    protected function providerApi(): ProviderApi
    {
        return ProviderApi::fromConfig($this->providerConfig());
    }

    protected function ensureProviderReady(): void
    {
        $row = $this->providerRow;
        if (!$row && $this->providerSlug !== '') {
            $row = $this->providers->getBySlug($this->providerSlug);
        }

        if (!api_provider_is_ready_for_service($row, $this->serviceType())) {
            throw new ApiException(
                'No API provider is configured for this service. Add one in Admin → API Providers.',
                500
            );
        }
    }
}
