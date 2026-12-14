<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

final class AccountRecoveryToken
{
    private const TTL_MINUTES = 60;

    /**
     * @return array{email: string, company_id: int}|null
     */
    public function get(string $plain): ?array
    {
        $payload = Cache::get($this->tokenKey($this->hash($plain)));

        if (! is_array($payload) || ! isset($payload['email'], $payload['company_id'])) {
            return null;
        }

        return [
            'email' => strtolower((string) $payload['email']),
            'company_id' => (int) $payload['company_id'],
        ];
    }

    public function issue(string $email, int $companyId): string
    {
        $email = strtolower(trim($email));
        $index = $this->indexKey($email, $companyId);
        $previous = Cache::get($index);

        if (is_string($previous) && $previous !== '') {
            Cache::forget($this->tokenKey($previous));
        }

        $plain = Str::random(64);
        $hash = $this->hash($plain);

        $payload = [
            'email' => $email,
            'company_id' => $companyId,
        ];

        Cache::put($this->tokenKey($hash), $payload, now()->addMinutes(self::TTL_MINUTES));
        Cache::put($index, $hash, now()->addMinutes(self::TTL_MINUTES));

        return $plain;
    }

    public function forget(string $plain): void
    {
        $hash = $this->hash($plain);
        $payload = Cache::pull($this->tokenKey($hash));

        if (is_array($payload) && isset($payload['email'], $payload['company_id'])) {
            Cache::forget($this->indexKey((string) $payload['email'], (int) $payload['company_id']));
        }
    }

    private function hash(string $plain): string
    {
        return hash('sha256', $plain);
    }

    private function tokenKey(string $hash): string
    {
        return 'account-recovery:token:'.$hash;
    }

    private function indexKey(string $email, int $companyId): string
    {
        return 'account-recovery:index:'.sha1($email.'|'.$companyId);
    }
}
