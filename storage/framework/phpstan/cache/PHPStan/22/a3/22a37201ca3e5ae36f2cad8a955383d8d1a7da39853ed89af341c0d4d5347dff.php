<?php declare(strict_types = 1);

// odsl-C:\Users\BactL\Documents\Projects\Hardware\hardware-starter\app\Models\SaleItem.php-PHPStan\BetterReflection\Reflection\ReflectionClass-App\Models\SaleItem
return \PHPStan\Cache\CacheItem::__set_state(array(
   'variableKey' => 'v2-6.70.0.0-8.2.12-5a328e9fc9975b806e53aee4c09896afcb2475749da664bc06b4f4626d9b2127',
   'data' => 
  array (
    'locatedSource' => 
    array (
      'class' => 'PHPStan\\BetterReflection\\SourceLocator\\Located\\LocatedSource',
      'data' => 
      array (
        'name' => 'App\\Models\\SaleItem',
        'filename' => 'C:/Users/BactL/Documents/Projects/Hardware/hardware-starter/app/Models/SaleItem.php',
      ),
    ),
    'namespace' => 'App\\Models',
    'name' => 'App\\Models\\SaleItem',
    'shortName' => 'SaleItem',
    'isInterface' => false,
    'isTrait' => false,
    'isEnum' => false,
    'isBackedEnum' => false,
    'modifiers' => 0,
    'docComment' => NULL,
    'attributes' => 
    array (
    ),
    'startLine' => 9,
    'endLine' => 59,
    'startColumn' => 1,
    'endColumn' => 1,
    'parentClassName' => 'Illuminate\\Database\\Eloquent\\Model',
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
      'fillable' => 
      array (
        'declaringClassName' => 'App\\Models\\SaleItem',
        'implementingClassName' => 'App\\Models\\SaleItem',
        'name' => 'fillable',
        'modifiers' => 2,
        'type' => NULL,
        'default' => 
        array (
          'code' => '[\'sale_id\', \'product_id\', \'bundle_id\', \'line_type\', \'description\', \'unit\', \'calculated_quantity\', \'quantity\', \'unit_price\', \'original_unit_price\', \'discount_amount\', \'tax_amount\', \'line_total\', \'notes\', \'meta\']',
          'attributes' => 
          array (
            'startLine' => 11,
            'endLine' => 27,
            'startTokenPos' => 38,
            'startFilePos' => 234,
            'endTokenPos' => 85,
            'endFilePos' => 570,
          ),
        ),
        'docComment' => NULL,
        'attributes' => 
        array (
        ),
        'startLine' => 11,
        'endLine' => 27,
        'startColumn' => 5,
        'endColumn' => 6,
        'isPromoted' => false,
        'declaredAtCompileTime' => true,
        'immediateVirtual' => false,
        'immediateHooks' => 
        array (
        ),
      ),
      'casts' => 
      array (
        'declaringClassName' => 'App\\Models\\SaleItem',
        'implementingClassName' => 'App\\Models\\SaleItem',
        'name' => 'casts',
        'modifiers' => 2,
        'type' => NULL,
        'default' => 
        array (
          'code' => '[\'calculated_quantity\' => \'decimal:3\', \'quantity\' => \'decimal:3\', \'unit_price\' => \'decimal:2\', \'original_unit_price\' => \'decimal:2\', \'discount_amount\' => \'decimal:2\', \'tax_amount\' => \'decimal:2\', \'line_total\' => \'decimal:2\', \'meta\' => \'array\']',
          'attributes' => 
          array (
            'startLine' => 29,
            'endLine' => 38,
            'startTokenPos' => 94,
            'startFilePos' => 597,
            'endTokenPos' => 152,
            'endFilePos' => 910,
          ),
        ),
        'docComment' => NULL,
        'attributes' => 
        array (
        ),
        'startLine' => 29,
        'endLine' => 38,
        'startColumn' => 5,
        'endColumn' => 6,
        'isPromoted' => false,
        'declaredAtCompileTime' => true,
        'immediateVirtual' => false,
        'immediateHooks' => 
        array (
        ),
      ),
    ),
    'immediateMethods' => 
    array (
      'sale' => 
      array (
        'name' => 'sale',
        'parameters' => 
        array (
        ),
        'returnsReference' => false,
        'returnType' => 
        array (
          'class' => 'PHPStan\\BetterReflection\\Reflection\\ReflectionNamedType',
          'data' => 
          array (
            'name' => 'Illuminate\\Database\\Eloquent\\Relations\\BelongsTo',
            'isIdentifier' => false,
          ),
        ),
        'attributes' => 
        array (
        ),
        'docComment' => NULL,
        'startLine' => 40,
        'endLine' => 43,
        'startColumn' => 5,
        'endColumn' => 5,
        'couldThrow' => false,
        'isClosure' => false,
        'isGenerator' => false,
        'isVariadic' => false,
        'modifiers' => 1,
        'namespace' => 'App\\Models',
        'declaringClassName' => 'App\\Models\\SaleItem',
        'implementingClassName' => 'App\\Models\\SaleItem',
        'currentClassName' => 'App\\Models\\SaleItem',
        'aliasName' => NULL,
      ),
      'product' => 
      array (
        'name' => 'product',
        'parameters' => 
        array (
        ),
        'returnsReference' => false,
        'returnType' => 
        array (
          'class' => 'PHPStan\\BetterReflection\\Reflection\\ReflectionNamedType',
          'data' => 
          array (
            'name' => 'Illuminate\\Database\\Eloquent\\Relations\\BelongsTo',
            'isIdentifier' => false,
          ),
        ),
        'attributes' => 
        array (
        ),
        'docComment' => NULL,
        'startLine' => 45,
        'endLine' => 48,
        'startColumn' => 5,
        'endColumn' => 5,
        'couldThrow' => false,
        'isClosure' => false,
        'isGenerator' => false,
        'isVariadic' => false,
        'modifiers' => 1,
        'namespace' => 'App\\Models',
        'declaringClassName' => 'App\\Models\\SaleItem',
        'implementingClassName' => 'App\\Models\\SaleItem',
        'currentClassName' => 'App\\Models\\SaleItem',
        'aliasName' => NULL,
      ),
      'bundle' => 
      array (
        'name' => 'bundle',
        'parameters' => 
        array (
        ),
        'returnsReference' => false,
        'returnType' => 
        array (
          'class' => 'PHPStan\\BetterReflection\\Reflection\\ReflectionNamedType',
          'data' => 
          array (
            'name' => 'Illuminate\\Database\\Eloquent\\Relations\\BelongsTo',
            'isIdentifier' => false,
          ),
        ),
        'attributes' => 
        array (
        ),
        'docComment' => NULL,
        'startLine' => 50,
        'endLine' => 53,
        'startColumn' => 5,
        'endColumn' => 5,
        'couldThrow' => false,
        'isClosure' => false,
        'isGenerator' => false,
        'isVariadic' => false,
        'modifiers' => 1,
        'namespace' => 'App\\Models',
        'declaringClassName' => 'App\\Models\\SaleItem',
        'implementingClassName' => 'App\\Models\\SaleItem',
        'currentClassName' => 'App\\Models\\SaleItem',
        'aliasName' => NULL,
      ),
      'priceOverrides' => 
      array (
        'name' => 'priceOverrides',
        'parameters' => 
        array (
        ),
        'returnsReference' => false,
        'returnType' => 
        array (
          'class' => 'PHPStan\\BetterReflection\\Reflection\\ReflectionNamedType',
          'data' => 
          array (
            'name' => 'Illuminate\\Database\\Eloquent\\Relations\\HasMany',
            'isIdentifier' => false,
          ),
        ),
        'attributes' => 
        array (
        ),
        'docComment' => NULL,
        'startLine' => 55,
        'endLine' => 58,
        'startColumn' => 5,
        'endColumn' => 5,
        'couldThrow' => false,
        'isClosure' => false,
        'isGenerator' => false,
        'isVariadic' => false,
        'modifiers' => 1,
        'namespace' => 'App\\Models',
        'declaringClassName' => 'App\\Models\\SaleItem',
        'implementingClassName' => 'App\\Models\\SaleItem',
        'currentClassName' => 'App\\Models\\SaleItem',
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