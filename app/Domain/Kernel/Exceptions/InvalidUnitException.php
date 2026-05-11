<?php

namespace App\Domain\Kernel\Exceptions;

/**
 * Thrown when a unit conversion is requested for an unknown or incompatible unit pair.
 */
class InvalidUnitException extends DomainException
{
    public function __construct(
        public readonly string $fromUnit,
        public readonly string $toUnit,
        public readonly string $productSku = '',
        string $message = '',
    ) {
        parent::__construct(
            $message ?: "No conversion path from '{$fromUnit}' to '{$toUnit}'"
                . ($productSku ? " for product '{$productSku}'" : '') . '.'
        );
    }
}
