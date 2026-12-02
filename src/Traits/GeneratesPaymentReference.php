<?php

declare(strict_types=1);

namespace BloomRix\BE06\Traits;

trait GeneratesPaymentReference
{
    protected function generatePaymentReference(): string
    {
        return 'PAY-' . strtoupper(bin2hex(random_bytes(6)));
    }
}