<?php

$finder = PhpCsFixer\Finder::create()
    ->exclude('vendor')
    ->exclude('tests/coverage')
    ->exclude('tests/DoctrineTest/doctrine_tests')
    ->files()
    ->in(__DIR__)
;

$config = new PhpCsFixer\Config();
return $config
    ->setParallelConfig(PhpCsFixer\Runner\Parallel\ParallelConfigFactory::detect())
    ->setRiskyAllowed(true)
    ->setUnsupportedPhpVersionAllowed(true)
    ->setRules([
        '@PHP7x0Migration:risky' => true,
        '@PHP8x1Migration' => true,
        '@PER-CS' => true,
        'declare_strict_types' => false,
        // Legacy Doctrine classes and test models need not match their filenames.
        'psr_autoloading' => false,
    ])
    ->setUsingCache(true)
    ->setFinder($finder);
