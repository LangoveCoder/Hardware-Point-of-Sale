<?php

namespace App\Domain\Kernel\Exceptions;

/**
 * Thrown when a sale or adjustment would push stock below zero.
 */
class InsufficientStockException extends DomainException
{
    public function __construct(
        public readonly int $productId,
        public readonly float $requested,
        public readonly float $available,
        string $message = '',
    ) {
        parent::__construct(
            $message ?: "Insufficient stock for product #{$productId}: requested {$requested}, available {$available}."
        );
    }
}
