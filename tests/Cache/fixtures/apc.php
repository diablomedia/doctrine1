<?php

// Minimal user-cache API for PHP versions without the legacy APC extension.
function apc_clear_cache(string $type): void
{
    $GLOBALS['apcEntries'] = array();
}

function apc_store(string $key, mixed $value, int $ttl): bool
{
    $GLOBALS['apcEntries'][$key] = $value;
    return true;
}

/** @param-out bool $found */
function apc_fetch(string $key, ?bool &$found = null): mixed
{
    $found = array_key_exists($key, $GLOBALS['apcEntries']);
    return $found ? $GLOBALS['apcEntries'][$key] : false;
}

function apc_delete(string $key): bool
{
    unset($GLOBALS['apcEntries'][$key]);
    return true;
}

function apc_cache_info(string $type): array
{
    $keys = array_keys($GLOBALS['apcEntries']);
    return array('cache_list' => array_map(fn ($key) => array('info' => $key), $keys));
}
