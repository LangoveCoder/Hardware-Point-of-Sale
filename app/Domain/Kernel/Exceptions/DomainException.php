<?php

namespace App\Domain\Kernel\Exceptions;

use RuntimeException;

/**
 * Base class for all kernel domain exceptions.
 * Controllers catch these and map them to appropriate HTTP responses.
 */
abstract class DomainException extends RuntimeException {}
