<?php

define('DOCTRINE_DIR', dirname(__DIR__));

// Register the legacy fallbacks after Composer for generated models and extensions.
class_exists(Doctrine_Manager::class);
spl_autoload_register([Doctrine::class, 'autoload']);
spl_autoload_register([Doctrine::class, 'modelsAutoload']);
