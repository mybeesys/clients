<?php

namespace App\Services;

final class RecoveryDispatch
{
    private function __construct(
        public bool $matched,
        public bool $delivered,
    ) {}

    public static function unmatched(): self
    {
        return new self(false, false);
    }

    public static function sent(): self
    {
        return new self(true, true);
    }

    public static function failed(): self
    {
        return new self(true, false);
    }
}
