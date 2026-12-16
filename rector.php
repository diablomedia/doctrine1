<?php

use Rector\CodeQuality\Rector\Catch_\ThrowWithPreviousExceptionRector;
use Rector\CodeQuality\Rector\Equal\UseIdenticalOverEqualWithSameTypeRector;
use Rector\CodeQuality\Rector\FuncCall\IsAWithStringWithThirdArgumentRector;
use Rector\CodeQuality\Rector\Identical\StrlenZeroToIdenticalEmptyStringRector;
use Rector\CodeQuality\Rector\If_\ArrayExplicitBoolCompareRector;
use Rector\CodeQuality\Rector\If_\ExplicitNullableObjectInstanceRector;
use Rector\CodeQuality\Rector\Property\FixClassCaseSensitivityVarDocblockRector;
use Rector\CodeQuality\Rector\Ternary\ArrayKeyExistsTernaryThenValueToCoalescingRector;
use Rector\Config\RectorConfig;
use Rector\Php71\Rector\Assign\AssignArrayToStringRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/lib',
        __DIR__ . '/tests',
    ])
    ->withSkip([
        __DIR__ . '/tests/coverage',
        __DIR__ . '/tests/DoctrineTest/doctrine_tests',
        // Preserve legacy truthiness, string coercion and class checks.
        ArrayExplicitBoolCompareRector::class,
        ExplicitNullableObjectInstanceRector::class,
        StrlenZeroToIdenticalEmptyStringRector::class,
        IsAWithStringWithThirdArgumentRector::class,
        // Keep array_key_exists() argument checks and the original variable types.
        ArrayKeyExistsTernaryThenValueToCoalescingRector::class,
        AssignArrayToStringRector::class,
        // PDO can return a non-integer SQLSTATE. Preserve the existing exception codes.
        ThrowWithPreviousExceptionRector::class,
        // OCI statements are PHP resources. Resource is also a test model.
        FixClassCaseSensitivityVarDocblockRector::class => [
            __DIR__ . '/lib/Doctrine/Adapter/Statement/Oracle.php',
        ],
        // Numeric strings such as '007' and '7' compare by value in these APIs.
        UseIdenticalOverEqualWithSameTypeRector::class => [
            __DIR__ . '/lib/Doctrine/Cli.php',
            __DIR__ . '/lib/Doctrine/Table.php',
            __DIR__ . '/lib/Doctrine/Validator.php',
        ],
    ])
    ->withComposerBased(phpunit: true)
    ->withPhpLevel(35)
    ->withCodeQualityLevel(37);
