<?php

declare(strict_types=1);

final class OracleStatementDouble
{
    public static string $sql;
    public static array $bindings = [];
}

const OCI_COMMIT_ON_SUCCESS = 32;
const OCI_ASSOC = 1;
const OCI_NUM = 2;
const OCI_RETURN_NULLS = 4;
const OCI_RETURN_LOBS = 8;
const SQLT_CHR = 1;

/**
 * @param resource $connection
 * @return resource|false
 */
function oci_parse(mixed $connection, string $sql): mixed
{
    OracleStatementDouble::$sql = $sql;

    // Use a resource so the double agrees with the OCI statement API.
    return fopen('php://memory', 'r+');
}

/** @param resource $statement */
function oci_bind_by_name(mixed $statement, string $name, mixed &$value, int $length, int $type): bool
{
    if ($name === ':missing') {
        return false;
    }
    OracleStatementDouble::$bindings[$name] = &$value;

    return true;
}

/** @param resource $statement */
function oci_fetch_array(mixed $statement, int $mode): array
{
    return $mode & OCI_NUM ? ['first', 'second'] : ['title' => 'row'];
}

/** @param resource $statement */
function oci_field_name(mixed $statement, int|string $column): string
{
    return is_int($column) ? "column$column" : $column;
}

/** @param resource $statement */
function oci_field_type(mixed $statement, int|string $column): string
{
    return 'VARCHAR2';
}

/** @param resource $statement */
function oci_field_size(mixed $statement, int|string $column): int
{
    return 32;
}

/** @param resource $statement */
function oci_field_precision(mixed $statement, int|string $column): int
{
    return 0;
}

function oci_error(mixed $connection = null): array|false
{
    static $first = true;
    if (!$first) {
        return false;
    }
    $first = false;

    return ['code' => 123, 'message' => 'failed', 'sqltext' => 'SELECT'];
}
