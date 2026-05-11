<?php

namespace App\Domain\Kernel\Exceptions;

/**
 * Thrown when a sale payload fails business-rule validation before persistence.
 *
 * @property-read array<string, string[]> $errors  Field-keyed validation errors.
 */
class SaleValidationException extends DomainException
{
    /**
     * @param array<string, string[]> $errors
     */
    public function __construct(
        public readonly array $errors,
        string $message = 'Sale validation failed.',
    ) {
        parent::__construct($message);
    }
}
