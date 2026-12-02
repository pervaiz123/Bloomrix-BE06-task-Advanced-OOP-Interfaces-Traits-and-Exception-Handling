<?php

declare(strict_types=1);

namespace BloomRix\BE06\Payments;

use BloomRix\BE06\Abstracts\AbstractPayment;

final class CreditCardPayment extends AbstractPayment
{
    protected function executePayment(float $amount): bool
    {
        // Simulate an approved card payment without collecting card details.
        return true;
    }

    protected function getPaymentMethodName(): string
    {
        return 'Credit Card';
    }
}