<?php

declare(strict_types=1);

namespace App;

use App\Exceptions\ApiException;

/**
 * HTTP client for admin-configured external API providers.
 */
final class ProviderApi
{
    public function __construct(
        private readonly array $config,
        private readonly ApiHandler $http = new ApiHandler(),
    ) {
    }

    /** @param array<string, mixed> $config */
    public static function fromConfig(array $config): self
    {
        return new self($config);
    }

    /** @param array<string, mixed> $plan */
    public function purchaseData(array $plan, string $networkSlug, string $phone): array
    {
        $networkId = provider_network_id($this->config, $networkSlug);
        if ($networkId === null) {
            throw new ApiException(
                'Network ID mapping is not configured for this provider.',
                422
            );
        }

        $planId = provider_plan_id_value($plan);
        if (is_string($planId) && ctype_digit($planId)) {
            $planId = (int) $planId;
        }

        return $this->http->post($this->url('data'), [
            'network'        => $networkId,
            'mobile_number'  => $phone,
            'plan'           => $planId,
            'Ported_number'  => (bool) ($this->config['ported_number_default'] ?? false),
        ], provider_auth_headers($this->config));
    }

    public function purchaseAirtime(string $networkSlug, string $phone, float $amount): array
    {
        return $this->http->post($this->url('airtime'), [
            'amount'          => (int) round($amount),
            'network'         => provider_network_name($this->config, $networkSlug),
            'mobile_number'   => $phone,
            'Ported_number'   => (bool) ($this->config['ported_number_default'] ?? false),
            'airtime_type'    => PROVIDER_AIRTIME_TYPE,
        ], provider_auth_headers($this->config));
    }

    /** @param array<string, mixed> $plan */
    public function purchaseCable(array $plan, string $smartcard, ?string $phone = null): array
    {
        $body = [
            'plan_id'          => provider_plan_id_value($plan),
            'smartcard_number' => $smartcard,
        ];
        if ($phone !== null && $phone !== '') {
            $body['phone'] = $phone;
        }

        return $this->http->post($this->url('cable'), $body, provider_auth_headers($this->config));
    }

    public function verifyCable(string $providerLabel, string $smartcard): array
    {
        return $this->http->post($this->url('cable_verify'), [
            'smartcard' => $smartcard,
            'provider'  => cable_network_label($providerLabel),
        ], provider_auth_headers($this->config));
    }

    /** @param array<string, mixed> $discoPlan */
    public function purchaseElectricity(
        array $discoPlan,
        string $meterNumber,
        string $meterType,
        float $amount,
        ?string $phone = null
    ): array {
        $body = [
            'provider_code' => (string) ($discoPlan['service_id'] ?? $discoPlan['provider_code'] ?? ''),
            'meter_number'  => $meterNumber,
            'meter_type'    => strtolower($meterType),
            'amount'        => (float) $amount,
        ];
        if ($phone !== null && $phone !== '') {
            $body['phone'] = $phone;
        }

        return $this->http->post($this->url('electricity'), $body, provider_auth_headers($this->config));
    }

    /** @param array<string, mixed> $discoPlan */
    public function verifyElectricity(
        array $discoPlan,
        string $meterNumber,
        string $meterType
    ): array {
        return $this->http->post($this->url('electricity_verify'), [
            'provider_code' => (string) ($discoPlan['service_id'] ?? $discoPlan['provider_code'] ?? ''),
            'meter_number'  => $meterNumber,
            'meter_type'    => strtolower($meterType),
        ], provider_auth_headers($this->config));
    }

    /** @param array<string, mixed> $plan */
    public function purchaseExam(array $plan, int $quantity): array
    {
        return $this->http->post($this->url('exam'), [
            'exam_name' => provider_exam_api_name($plan),
            'quantity'  => $quantity,
        ], provider_auth_headers($this->config));
    }

    private function url(string $endpointKey): string
    {
        return provider_api_url($this->config, $endpointKey);
    }
}
