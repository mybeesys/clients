<?php

namespace App\Services;

final class PasswordResetResult
{
    private function __construct(
        public bool $ok,
        public bool $invalid,
        public ?string $email = null,
        public ?string $companyName = null,
        public ?string $loginCode = null,
    ) {}

    public static function ok(string $email, string $companyName, string $loginCode): self
    {
        return new self(true, false, $email, $companyName, $loginCode);
    }

    public static function invalid(): self
    {
        return new self(false, true);
    }

    public static function failed(): self
    {
        return new self(false, false);
    }
}
