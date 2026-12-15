<?php

use Infection\Console\Application;
use Infection\Container\Container;
use Infection\Event\EventDispatcher\EventCollectingEventDispatcher;
use Infection\Event\EventDispatcher\EventDispatcher;
use Infection\Event\EventDispatcher\SyncEventDispatcher;

if (!is_file(__DIR__ . '/vendor/bin/infection')) {
    fwrite(STDERR, "Run composer install --working-dir=tools/infection first.\n");
    exit(1);
}

// Infection loads both autoloaders. Load the project first so Infection's
// dependencies take precedence over PHP CS Fixer's older agent-detector.
require dirname(__DIR__, 2) . '/vendor/autoload.php';
require __DIR__ . '/vendor/autoload.php';

// PHP's default ini directory is needed only when the variable is unset.
// An empty value after Infection restarts means extensions are already loaded.
$scanDir = getenv('PHP_INI_SCAN_DIR');
Composer\XdebugHandler\Process::setEnv(
    'PHP_INI_SCAN_DIR',
    ($scanDir === '' ? '' : $scanDir . PATH_SEPARATOR) . __DIR__,
);

require __DIR__ . '/EscapeReport.php';

// Use Infection's CLI with a streaming subscriber. Its built-in detailed
// reporters keep every mutant (including both source versions) until the end.
$container = Container::create()->cloneWithService(EventDispatcher::class, static function (Container $container): EventDispatcher {
    $config  = $container->getConfiguration();
    $focused = $config->sourceFilter->filtersFiles() || $config->sourceFilter->symbolSelectors
        || $config->mutantIds || $config->testFrameworkExtraOptions !== '';

    $dispatcher = new SyncEventDispatcher();
    $dispatcher->addSubscriber(new EscapeReport(dirname(__DIR__, 2), $focused, $container->getOutput()));

    return $config->logs->debugEventsLogFilePath === null
        ? $dispatcher
        : new EventCollectingEventDispatcher($dispatcher);
});
exit((new Application($container))->run());
