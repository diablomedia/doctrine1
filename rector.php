<?php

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
    ])
    ->withComposerBased(phpunit: true)
    ->withPhpLevel(20)
    ->withCodeQualityLevel(22);
