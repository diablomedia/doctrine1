<?php

// A single cache segment for exercising the XCache driver in CLI tests.
const XC_TYPE_VAR = 1;

function xcache_count(int $type): int
{
    return 1;
}

function xcache_clear_cache(int $type, int $segment): void
{
    $GLOBALS['xcacheEntries'] = array();
}

function xcache_set(string $key, mixed $value, int $ttl = 0): bool
{
    $GLOBALS['xcacheEntries'][$key] = $value;
    return true;
}

function xcache_isset(string $key): bool
{
    return array_key_exists($key, $GLOBALS['xcacheEntries']);
}

function xcache_get(string $key): mixed
{
    return $GLOBALS['xcacheEntries'][$key];
}

function xcache_unset(string $key): bool
{
    unset($GLOBALS['xcacheEntries'][$key]);
    return true;
}

function xcache_list(int $type, int $segment): array
{
    $keys = array_keys($GLOBALS['xcacheEntries']);
    return array('cache_list' => array_map(fn ($key) => array('name' => $key), $keys));
}
