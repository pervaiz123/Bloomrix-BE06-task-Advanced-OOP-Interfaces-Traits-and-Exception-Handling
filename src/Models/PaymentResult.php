<?php

declare(strict_types=1);

namespace BloomRix\BE06\Models;

use DateTimeImmutable;

final class PaymentResult
{
    public function __construct(
        private readonly string $reference,
        private readonly string $paymentMethod,
        private readonly float $amount,
        private readonly string $status,
        private readonly DateTimeImmutable $processedAt
    ) {
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getPaymentMethod(): string
    {
        return $this->paymentMethod;
    }

    public function getAmount(): float
    {
        return $this->amount;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getProcessedAt(): DateTimeImmutable
    {
        return $this->processedAt;
    }

    /**
     * Convert the result into a session-friendly array.
     */
    public function toArray(): array
    {
        return [
            'reference' => $this->reference,
            'payment_method' => $this->paymentMethod,
            'amount' => $this->amount,
            'status' => $this->status,
            'processed_at' => $this->processedAt->format('Y-m-d H:i:s'),
        ];
    }
}