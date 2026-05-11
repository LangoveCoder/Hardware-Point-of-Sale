<?php declare(strict_types = 1);

// odsl-C:\Users\BactL\Documents\Projects\Hardware\hardware-starter\app\Domain\Kernel\Contracts\PurchaseServiceInterface.php-PHPStan\BetterReflection\Reflection\ReflectionClass-App\Domain\Kernel\Contracts\PurchaseServiceInterface
return \PHPStan\Cache\CacheItem::__set_state(array(
   'variableKey' => 'v2-6.70.0.0-8.2.12-dcbc6019b0d8ed27ee6f74beb552869cd7906e994d2723e3a2b14092697dee6f',
   'data' => 
  array (
    'locatedSource' => 
    array (
      'class' => 'PHPStan\\BetterReflection\\SourceLocator\\Located\\LocatedSource',
      'data' => 
      array (
        'name' => 'App\\Domain\\Kernel\\Contracts\\PurchaseServiceInterface',
        'filename' => 'C:/Users/BactL/Documents/Projects/Hardware/hardware-starter/app/Domain/Kernel/Contracts/PurchaseServiceInterface.php',
      ),
    ),
    'namespace' => 'App\\Domain\\Kernel\\Contracts',
    'name' => 'App\\Domain\\Kernel\\Contracts\\PurchaseServiceInterface',
    'shortName' => 'PurchaseServiceInterface',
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
    'endLine' => 49,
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
      'receivePurchase' => 
      array (
        'name' => 'receivePurchase',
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
            'startLine' => 41,
            'endLine' => 41,
            'startColumn' => 37,
            'endColumn' => 50,
            'parameterIndex' => 0,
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
                'startLine' => 41,
                'endLine' => 41,
                'startTokenPos' => 38,
                'startFilePos' => 1350,
                'endTokenPos' => 38,
                'endFilePos' => 1353,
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
            'startLine' => 41,
            'endLine' => 41,
            'startColumn' => 53,
            'endColumn' => 72,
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
            'name' => 'App\\Models\\Purchase',
            'isIdentifier' => false,
          ),
        ),
        'attributes' => 
        array (
        ),
        'docComment' => '/**
 * Persist a purchase header + items and increase stock atomically.
 *
 * Expected $payload shape:
 * [
 *   \'reference\'      => string,
 *   \'supplier_name\'  => string,
 *   \'supplier_phone\' => ?string,
 *   \'invoice_date\'   => ?string,
 *   \'total\'          => float,
 *   \'amount_paid\'    => float,
 *   \'payment_status\' => string,  // \'pending\'|\'paid\'|\'partial\'
 *   \'items\'          => [
 *     [
 *       \'product_id\'    => int,
 *       \'unit\'          => string,
 *       \'quantity\'      => float,   // in the supplied unit
 *       \'base_quantity\' => float,   // in base unit (pre-converted by caller)
 *       \'unit_cost\'     => float,
 *       \'line_total\'    => float,
 *     ],
 *     ...
 *   ],
 * ]
 *
 * On finalize (status = \'received\'):
 *   - Creates purchase + purchase_items rows.
 *   - Calls InventoryService::adjustStock() for each item (positive delta).
 *   - Writes audit log.
 *
 * @throws \\App\\Domain\\Kernel\\Exceptions\\SaleValidationException  on validation failure
 */',
        'startLine' => 41,
        'endLine' => 41,
        'startColumn' => 5,
        'endColumn' => 84,
        'couldThrow' => false,
        'isClosure' => false,
        'isGenerator' => false,
        'isVariadic' => false,
        'modifiers' => 1,
        'namespace' => 'App\\Domain\\Kernel\\Contracts',
        'declaringClassName' => 'App\\Domain\\Kernel\\Contracts\\PurchaseServiceInterface',
        'implementingClassName' => 'App\\Domain\\Kernel\\Contracts\\PurchaseServiceInterface',
        'currentClassName' => 'App\\Domain\\Kernel\\Contracts\\PurchaseServiceInterface',
        'aliasName' => NULL,
      ),
      'finalizePurchase' => 
      array (
        'name' => 'finalizePurchase',
        'parameters' => 
        array (
          'purchaseId' => 
          array (
            'name' => 'purchaseId',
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
            'startLine' => 48,
            'endLine' => 48,
            'startColumn' => 38,
            'endColumn' => 52,
            'parameterIndex' => 0,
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
                'startLine' => 48,
                'endLine' => 48,
                'startTokenPos' => 65,
                'startFilePos' => 1635,
                'endTokenPos' => 65,
                'endFilePos' => 1638,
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
            'startLine' => 48,
            'endLine' => 48,
            'startColumn' => 55,
            'endColumn' => 74,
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
            'name' => 'App\\Models\\Purchase',
            'isIdentifier' => false,
          ),
        ),
        'attributes' => 
        array (
        ),
        'docComment' => '/**
 * Mark a draft purchase as received and post stock movements.
 *
 * @throws \\App\\Domain\\Kernel\\Exceptions\\SaleValidationException  if already received/cancelled
 */',
        'startLine' => 48,
        'endLine' => 48,
        'startColumn' => 5,
        'endColumn' => 86,
        'couldThrow' => false,
        'isClosure' => false,
        'isGenerator' => false,
        'isVariadic' => false,
        'modifiers' => 1,
        'namespace' => 'App\\Domain\\Kernel\\Contracts',
        'declaringClassName' => 'App\\Domain\\Kernel\\Contracts\\PurchaseServiceInterface',
        'implementingClassName' => 'App\\Domain\\Kernel\\Contracts\\PurchaseServiceInterface',
        'currentClassName' => 'App\\Domain\\Kernel\\Contracts\\PurchaseServiceInterface',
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