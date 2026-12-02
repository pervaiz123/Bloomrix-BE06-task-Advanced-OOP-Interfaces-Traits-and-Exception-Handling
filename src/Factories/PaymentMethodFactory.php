<?php

declare(strict_types=1);

namespace BloomRix\BE06\Factories;

use BloomRix\BE06\Contracts\PaymentInterface;
use BloomRix\BE06\Exceptions\UnsupportedPaymentMethodException;
use BloomRix\BE06\Payments\BankTransferPayment;
use BloomRix\BE06\Payments\CashPayment;
use BloomRix\BE06\Payments\CreditCardPayment;
use InvalidArgumentException;

final class PaymentMethodFactory
{
    /**
     * @var array<string, array{class: class-string<PaymentInterface>, label: string}>
     */
    private array $methods = [];

    public function __construct()
    {
        $this->register('cash', CashPayment::class, 'Cash');
        $this->register('credit_card', CreditCardPayment::class, 'Credit Card');
        $this->register('bank_transfer', BankTransferPayment::class, 'Bank Transfer');
    }

    /**
     * Register a payment implementation without changing PaymentService.
     *
     * @param class-string<PaymentInterface> $paymentClass
     */
    public function register(
        string $key,
        string $paymentClass,
        string $label
    ): void {
        $key = strtolower(trim($key));
        $label = trim($label);

        if (!preg_match('/^[a-z][a-z0-9_]*$/', $key)) {
            throw new InvalidArgumentException(
                'Payment method key must contain lowercase letters, numbers, or underscores.'
            );
        }

        if ($label === '') {
            throw new InvalidArgumentException(
                'Payment method label is required.'
            );
        }

        if (isset($this->methods[$key])) {
            throw new InvalidArgumentException(
                'This payment method is already registered.'
            );
        }

        if (
            !class_exists($paymentClass)
            || !is_subclass_of($paymentClass, PaymentInterface::class)
        ) {
            throw new InvalidArgumentException(
                'The payment class must implement PaymentInterface.'
            );
        }

        $this->methods[$key] = [
            'class' => $paymentClass,
            'label' => $label,
        ];
    }

    /**
     * Create the selected payment implementation.
     */
    public function create(string $method): PaymentInterface
    {
        $method = strtolower(trim($method));

        if (!isset($this->methods[$method])) {
            throw new UnsupportedPaymentMethodException(
                'The selected payment method is not supported.'
            );
        }

        $paymentClass = $this->methods[$method]['class'];

        return new $paymentClass();
    }

    /**
     * Return the payment methods available to the application.
     *
     * @return array<string, string>
     */
    public function getAvailableMethods(): array
    {
        $availableMethods = [];

        foreach ($this->methods as $key => $method) {
            $availableMethods[$key] = $method['label'];
        }

        return $availableMethods;
    }
}