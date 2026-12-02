<?php

declare(strict_types=1);

namespace BloomRix\BE06\Payments;

use BloomRix\BE06\Abstracts\AbstractPayment;

final class BankTransferPayment extends AbstractPayment
{
    protected function executePayment(float $amount): bool
    {
        // Simulate a confirmed bank transfer.
        return true;
    }

    protected function getPaymentMethodName(): string
    {
        return 'Bank Transfer';
    }
}