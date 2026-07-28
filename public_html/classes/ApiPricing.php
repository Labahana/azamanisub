<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * Resolves purchase prices by auth channel.
 * JWT (app) = retail (price + user discounts). API key = wholesale (api_price).
 */
final class ApiPricing
{
    public const CHANNEL_RETAIL   = 'retail';
    public const CHANNEL_RESELLER = 'reseller';

    public static function channelFromAuth(ResellerAPI $api): string
    {
        return $api->isApiKeyAuth() ? self::CHANNEL_RESELLER : self::CHANNEL_RETAIL;
    }

    /** @param array<string, mixed> $plan */
    public static function planUnit(array $plan, string $channel): float
    {
        $retail = (float) ($plan['price'] ?? 0);
        if ($channel === self::CHANNEL_RESELLER) {
            $apiPrice = (float) ($plan['api_price'] ?? 0);
            return $apiPrice > 0 ? round($apiPrice, 2) : round($retail, 2);
        }
        return round($retail, 2);
    }

    public static function dataPlan(PDO $db, int $userId, array $plan, string $channel): float
    {
        $base = self::planUnit($plan, $channel);
        if ($channel === self::CHANNEL_RESELLER) {
            return $base;
        }
        $stmt = $db->prepare('SELECT discount_data FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $discount = (float) ($stmt->fetchColumn() ?: setting('default_discount_data', 0));
        return round($base - ($base * $discount / 100), 2);
    }

    /** @param array<string, mixed> $plan */
    public static function cablePlan(array $plan, string $channel): float
    {
        return self::planUnit($plan, $channel);
    }

    /** @param array<string, mixed> $plan */
    public static function examPlan(array $plan, int $quantity, string $channel): float
    {
        return round(self::planUnit($plan, $channel) * max(1, $quantity), 2);
    }

    public static function airtime(PDO $db, int $userId, float $faceAmount, string $channel): float
    {
        if ($faceAmount <= 0) {
            return 0.0;
        }
        if ($channel === self::CHANNEL_RESELLER) {
            $apiSettings = setting('api', []);
            $discount = (float) ($apiSettings['airtime_discount'] ?? setting('default_discount_airtime', 0));
            return round($faceAmount - ($faceAmount * $discount / 100), 2);
        }
        $stmt = $db->prepare('SELECT discount_airtime FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $discount = (float) ($stmt->fetchColumn() ?: setting('default_discount_airtime', 0));
        return round($faceAmount - ($faceAmount * $discount / 100), 2);
    }

    /**
     * Format a plan row for API listing with the resolved customer price.
     *
     * @param array<string, mixed> $plan
     * @return array<string, mixed>
     */
    public static function formatPlanForList(array $plan, string $channel, bool $includeApiPrice = true): array
    {
        $resolved = self::planUnit($plan, $channel);
        $out = $plan;
        $out['price'] = $resolved;
        if ($includeApiPrice && $channel === self::CHANNEL_RESELLER) {
            unset($out['api_price']);
        } elseif ($includeApiPrice && isset($plan['api_price'])) {
            $out['retail_price'] = (float) $plan['price'];
            $out['api_price'] = (float) $plan['api_price'];
        }
        return $out;
    }
}
