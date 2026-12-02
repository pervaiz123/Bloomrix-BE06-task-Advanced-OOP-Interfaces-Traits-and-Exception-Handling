<?php

declare(strict_types=1);

namespace BloomRix\BE06\Contracts;

use BloomRix\BE06\Models\PaymentResult;

interface PaymentInterface
{
    public function processPayment(float $amount): PaymentResult;
}