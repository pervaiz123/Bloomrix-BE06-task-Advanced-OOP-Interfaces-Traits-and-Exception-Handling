<?php

declare(strict_types=1);

namespace BloomRix\BE06\Abstracts;

use BloomRix\BE06\Contracts\PaymentInterface;
use BloomRix\BE06\Exceptions\InvalidPaymentAmountException;
use BloomRix\BE06\Exceptions\PaymentFailedException;
use BloomRix\BE06\Models\PaymentResult;
use BloomRix\BE06\Traits\GeneratesPaymentReference;
use DateTimeImmutable;
use Throwable;

abstract class AbstractPayment implements PaymentInterface
{
    use GeneratesPaymentReference;

    /**
     * Process a payment using the implementation supplied by a child class.
     */
    final public function processPayment(float $amount): PaymentResult
    {
        $this->validateAmount($amount);

        try {
            $paymentSucceeded = $this->executePayment($amount);
        } catch (PaymentFailedException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new PaymentFailedException(
                'The payment could not be processed. Please try again.',
                0,
                $exception
            );
        }

        if (!$paymentSucceeded) {
            throw new PaymentFailedException(
                'The payment provider declined the transaction.'
            );
        }

        return new PaymentResult(
            $this->generatePaymentReference(),
            $this->getPaymentMethodName(),
            round($amount, 2),
            'Successful',
            new DateTimeImmutable()
        );
    }

    /**
     * Validate the amount before attempting payment.
     */
    final protected function validateAmount(float $amount): void
    {
        if (
            !is_finite($amount)
            || $amount <= 0
            || round($amount, 2) <= 0
        ) {
            throw new InvalidPaymentAmountException(
                'Payment amount must be a valid amount greater than zero.'
            );
        }
    }

    /**
     * Each payment implementation supplies its own processing behavior.
     */
    abstract protected function executePayment(float $amount): bool;

    abstract protected function getPaymentMethodName(): string;
}