<?php

define('DOCTRINE_DIR', dirname(__DIR__));

require_once __DIR__ . '/Support/DoctrineTestBase.php';
require_once __DIR__ . '/Support/CacheTestBase.php';

require_once __DIR__ . '/Support/ProfilerTests.php';

foreach (glob(__DIR__ . '/models/*.php') as $model) {
    require_once $model;
}

// Load the model and manager hierarchies through Composer before registering
// the legacy fallback for generated classes and extensions.
class_exists(Doctrine_Manager::class);
spl_autoload_register(array(Doctrine::class, 'autoload'));
spl_autoload_register(array(Doctrine::class, 'modelsAutoload'));
