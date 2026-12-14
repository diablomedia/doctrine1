<?php

use Rector\CodeQuality\Rector\Equal\UseIdenticalOverEqualWithSameTypeRector;
use Rector\CodeQuality\Rector\Property\FixClassCaseSensitivityVarDocblockRector;
use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/lib',
        __DIR__ . '/tests',
    ])
    ->withSkip([
        __DIR__ . '/tests/coverage',
        __DIR__ . '/tests/DoctrineTest/doctrine_tests',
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
    ->withPhpLevel(25)
    ->withCodeQualityLevel(27);
