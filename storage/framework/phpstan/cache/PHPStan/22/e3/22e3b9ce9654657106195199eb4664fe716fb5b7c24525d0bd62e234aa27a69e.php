<?php declare(strict_types = 1);

// odsl-C:\Users\BactL\Documents\Projects\Hardware\hardware-starter\app\Domain\Kernel\Contracts\SaleServiceInterface.php-PHPStan\BetterReflection\Reflection\ReflectionClass-App\Domain\Kernel\Contracts\SaleServiceInterface
return \PHPStan\Cache\CacheItem::__set_state(array(
   'variableKey' => 'v2-6.70.0.0-8.2.12-a978d42ca9d8f1127161f5dbbc3192db0b366e2660ec4fd828350ef2f3a196e5',
   'data' => 
  array (
    'locatedSource' => 
    array (
      'class' => 'PHPStan\\BetterReflection\\SourceLocator\\Located\\LocatedSource',
      'data' => 
      array (
        'name' => 'App\\Domain\\Kernel\\Contracts\\SaleServiceInterface',
        'filename' => 'C:/Users/BactL/Documents/Projects/Hardware/hardware-starter/app/Domain/Kernel/Contracts/SaleServiceInterface.php',
      ),
    ),
    'namespace' => 'App\\Domain\\Kernel\\Contracts',
    'name' => 'App\\Domain\\Kernel\\Contracts\\SaleServiceInterface',
    'shortName' => 'SaleServiceInterface',
    'isInterface' => true,
    'isTrait' => false,
    'isEnum' => false,
    'isBackedEnum' => false,
    'modifiers' => 0,
    'docComment' => NULL,
    'attributes' => 
    array (
    ),
    'startLine' => 7,
    'endLine' => 66,
    'startColumn' => 1,
    'endColumn' => 1,
    'parentClassName' => NULL,
    'implementsClassNames' => 
    array (
    ),
    'traitClassNames' => 
    array (
    ),
    'immediateConstants' => 
    array (
    ),
    'immediateProperties' => 
    array (
    ),
    'immediateMethods' => 
    array (
      'createSale' => 
      array (
        'name' => 'createSale',
        'parameters' => 
        array (
          'payload' => 
          array (
            'name' => 'payload',
            'default' => NULL,
            'type' => 
            array (
              'class' => 'PHPStan\\BetterReflection\\Reflection\\ReflectionNamedType',
              'data' => 
              array (
                'name' => 'array',
                'isIdentifier' => true,
              ),
            ),
            'isVariadic' => false,
            'byRef' => false,
            'isPromoted' => false,
            'attributes' => 
            array (
            ),
            'startLine' => 50,
            'endLine' => 50,
            'startColumn' => 32,
            'endColumn' => 45,
            'parameterIndex' => 0,
            'isOptional' => false,
          ),
        ),
        'returnsReference' => false,
        'returnType' => 
        array (
          'class' => 'PHPStan\\BetterReflection\\Reflection\\ReflectionNamedType',
          'data' => 
          array (
            'name' => 'App\\Models\\Sale',
            'isIdentifier' => false,
          ),
        ),
        'attributes' => 
        array (
        ),
        'docComment' => '/**
 * Persist a complete sale in a single DB transaction.
 *
 * Expected $payload shape (mirrors StoreSaleRequest validated output):
 * [
 *   \'reference\'      => string,
 *   \'cashier_id\'     => ?int,
 *   \'customer_name\'  => ?string,
 *   \'total\'          => float,
 *   \'amount_paid\'    => float,
 *   \'payment_method\' => string,   // \'cash\'
 *   \'sold_at\'        => ?string,
 *   \'items\'          => [
 *     [
 *       \'product_id\'          => ?int,
 *       \'bundle_id\'           => ?int,
 *       \'line_type\'           => string,  // \'product\'|\'bundle\'|\'component\'
 *       \'description\'         => string,
 *       \'unit\'                => string,
 *       \'quantity\'            => float,
 *       \'calculated_quantity\' => ?float,
 *       \'unit_price\'          => float,
 *       \'original_unit_price\' => ?float,
 *       \'discount_amount\'     => float,
 *       \'line_total\'          => float,
 *       \'notes\'               => ?string,
 *     ],
 *     ...
 *   ],
 * ]
 *
 * The service will:
 *  1. Validate stock availability for every product/bundle line.
 *  2. Persist the Sale + SaleItem rows.
 *  3. Deduct inventory via InventoryService (one movement per product line).
 *  4. Write an audit log entry.
 *  5. Return the fully-loaded Sale model.
 *
 * @throws \\App\\Domain\\Kernel\\Exceptions\\SaleValidationException
 * @throws \\App\\Domain\\Kernel\\Exceptions\\InsufficientStockException
 */',
        'startLine' => 50,
        'endLine' => 50,
        'startColumn' => 5,
        'endColumn' => 53,
        'couldThrow' => false,
        'isClosure' => false,
        'isGenerator' => false,
        'isVariadic' => false,
        'modifiers' => 1,
        'namespace' => 'App\\Domain\\Kernel\\Contracts',
        'declaringClassName' => 'App\\Domain\\Kernel\\Contracts\\SaleServiceInterface',
        'implementingClassName' => 'App\\Domain\\Kernel\\Contracts\\SaleServiceInterface',
        'currentClassName' => 'App\\Domain\\Kernel\\Contracts\\SaleServiceInterface',
        'aliasName' => NULL,
      ),
      'validateSale' => 
      array (
        'name' => 'validateSale',
        'parameters' => 
        array (
          'payload' => 
          array (
            'name' => 'payload',
            'default' => NULL,
            'type' => 
            array (
              'class' => 'PHPStan\\BetterReflection\\Reflection\\ReflectionNamedType',
              'data' => 
              array (
                'name' => 'array',
                'isIdentifier' => true,
              ),
            ),
            'isVariadic' => false,
            'byRef' => false,
            'isPromoted' => false,
            'attributes' => 
            array (
            ),
            'startLine' => 58,
            'endLine' => 58,
            'startColumn' => 34,
            'endColumn' => 47,
            'parameterIndex' => 0,
            'isOptional' => false,
          ),
          'preflightOnly' => 
          array (
            'name' => 'preflightOnly',
            'default' => 
            array (
              'code' => 'false',
              'attributes' => 
              array (
                'startLine' => 58,
                'endLine' => 58,
                'startTokenPos' => 54,
                'startFilePos' => 2078,
                'endTokenPos' => 54,
                'endFilePos' => 2082,
              ),
            ),
            'type' => 
            array (
              'class' => 'PHPStan\\BetterReflection\\Reflection\\ReflectionNamedType',
              'data' => 
              array (
                'name' => 'bool',
                'isIdentifier' => true,
              ),
            ),
            'isVariadic' => false,
            'byRef' => false,
            'isPromoted' => false,
            'attributes' => 
            array (
            ),
            'startLine' => 58,
            'endLine' => 58,
            'startColumn' => 50,
            'endColumn' => 76,
            'parameterIndex' => 1,
            'isOptional' => true,
          ),
        ),
        'returnsReference' => false,
        'returnType' => 
        array (
          'class' => 'PHPStan\\BetterReflection\\Reflection\\ReflectionNamedType',
          'data' => 
          array (
            'name' => 'array',
            'isIdentifier' => true,
          ),
        ),
        'attributes' => 
        array (
        ),
        'docComment' => '/**
 * Validate a sale payload without persisting anything.
 *
 * @param  bool  $preflightOnly  When true, skips reference/total checks (used for cart pre-flight).
 * @return array<string, string[]>  Empty array = valid; otherwise field-keyed errors.
 */',
        'startLine' => 58,
        'endLine' => 58,
        'startColumn' => 5,
        'endColumn' => 85,
        'couldThrow' => false,
        'isClosure' => false,
        'isGenerator' => false,
        'isVariadic' => false,
        'modifiers' => 1,
        'namespace' => 'App\\Domain\\Kernel\\Contracts',
        'declaringClassName' => 'App\\Domain\\Kernel\\Contracts\\SaleServiceInterface',
        'implementingClassName' => 'App\\Domain\\Kernel\\Contracts\\SaleServiceInterface',
        'currentClassName' => 'App\\Domain\\Kernel\\Contracts\\SaleServiceInterface',
        'aliasName' => NULL,
      ),
      'voidSale' => 
      array (
        'name' => 'voidSale',
        'parameters' => 
        array (
          'saleId' => 
          array (
            'name' => 'saleId',
            'default' => NULL,
            'type' => 
            array (
              'class' => 'PHPStan\\BetterReflection\\Reflection\\ReflectionNamedType',
              'data' => 
              array (
                'name' => 'int',
                'isIdentifier' => true,
              ),
            ),
            'isVariadic' => false,
            'byRef' => false,
            'isPromoted' => false,
            'attributes' => 
            array (
            ),
            'startLine' => 65,
            'endLine' => 65,
            'startColumn' => 30,
            'endColumn' => 40,
            'parameterIndex' => 0,
            'isOptional' => false,
          ),
          'reason' => 
          array (
            'name' => 'reason',
            'default' => NULL,
            'type' => 
            array (
              'class' => 'PHPStan\\BetterReflection\\Reflection\\ReflectionNamedType',
              'data' => 
              array (
                'name' => 'string',
                'isIdentifier' => true,
              ),
            ),
            'isVariadic' => false,
            'byRef' => false,
            'isPromoted' => false,
            'attributes' => 
            array (
            ),
            'startLine' => 65,
            'endLine' => 65,
            'startColumn' => 43,
            'endColumn' => 56,
            'parameterIndex' => 1,
            'isOptional' => false,
          ),
          'actorId' => 
          array (
            'name' => 'actorId',
            'default' => 
            array (
              'code' => 'null',
              'attributes' => 
              array (
                'startLine' => 65,
                'endLine' => 65,
                'startTokenPos' => 86,
                'startFilePos' => 2353,
                'endTokenPos' => 86,
                'endFilePos' => 2356,
              ),
            ),
            'type' => 
            array (
              'class' => 'PHPStan\\BetterReflection\\Reflection\\ReflectionUnionType',
              'data' => 
              array (
                'types' => 
                array (
                  0 => 
                  array (
                    'class' => 'PHPStan\\BetterReflection\\Reflection\\ReflectionNamedType',
                    'data' => 
                    array (
                      'name' => 'int',
                      'isIdentifier' => true,
                    ),
                  ),
                  1 => 
                  array (
                    'class' => 'PHPStan\\BetterReflection\\Reflection\\ReflectionNamedType',
                    'data' => 
                    array (
                      'name' => 'null',
                      'isIdentifier' => true,
                    ),
                  ),
                ),
              ),
            ),
            'isVariadic' => false,
            'byRef' => false,
            'isPromoted' => false,
            'attributes' => 
            array (
            ),
            'startLine' => 65,
            'endLine' => 65,
            'startColumn' => 59,
            'endColumn' => 78,
            'parameterIndex' => 2,
            'isOptional' => true,
          ),
        ),
        'returnsReference' => false,
        'returnType' => 
        array (
          'class' => 'PHPStan\\BetterReflection\\Reflection\\ReflectionNamedType',
          'data' => 
          array (
            'name' => 'App\\Models\\Sale',
            'isIdentifier' => false,
          ),
        ),
        'attributes' => 
        array (
        ),
        'docComment' => '/**
 * Void a posted sale, restore inventory, and write audit logs.
 *
 * @throws \\App\\Domain\\Kernel\\Exceptions\\SaleValidationException  if sale is already void
 */',
        'startLine' => 65,
        'endLine' => 65,
        'startColumn' => 5,
        'endColumn' => 86,
        'couldThrow' => false,
        'isClosure' => false,
        'isGenerator' => false,
        'isVariadic' => false,
        'modifiers' => 1,
        'namespace' => 'App\\Domain\\Kernel\\Contracts',
        'declaringClassName' => 'App\\Domain\\Kernel\\Contracts\\SaleServiceInterface',
        'implementingClassName' => 'App\\Domain\\Kernel\\Contracts\\SaleServiceInterface',
        'currentClassName' => 'App\\Domain\\Kernel\\Contracts\\SaleServiceInterface',
        'aliasName' => NULL,
      ),
    ),
    'traitsData' => 
    array (
      'aliases' => 
      array (
      ),
      'modifiers' => 
      array (
      ),
      'precedences' => 
      array (
      ),
      'hashes' => 
      array (
      ),
    ),
  ),
));