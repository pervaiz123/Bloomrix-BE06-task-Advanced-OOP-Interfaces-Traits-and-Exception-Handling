<?php

declare(strict_types=1);

namespace BloomRix\BE06\Payments;

use BloomRix\BE06\Abstracts\AbstractPayment;

final class CashPayment extends AbstractPayment
{
    protected function executePayment(float $amount): bool
    {
        // Simulate an approved cash payment.
        return true;
    }

    protected function getPaymentMethodName(): string
    {
        return 'Cash';
    }
}