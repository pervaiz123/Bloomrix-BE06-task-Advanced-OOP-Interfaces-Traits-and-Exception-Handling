<?php

declare(strict_types=1);

namespace BloomRix\BE06\Services;

use BloomRix\BE06\Contracts\PaymentInterface;
use BloomRix\BE06\Models\PaymentResult;

final class PaymentService
{
    public function __construct(
        private readonly PaymentInterface $paymentMethod
    ) {
    }

    /**
     * Process payments through the common interface.
     */
    public function processPayment(float $amount): PaymentResult
    {
        return $this->paymentMethod->processPayment($amount);
    }
}