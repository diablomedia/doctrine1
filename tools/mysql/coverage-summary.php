<?php

declare(strict_types=1);

$linesOnly = $argc === 3 && $argv[2] === '--lines-only';
if ($argc !== 2 && !$linesOnly) {
    fwrite(STDERR, "Usage: php tools/mysql/coverage-summary.php <clover.xml> [--lines-only]\n");
    exit(1);
}

$coverage = simplexml_load_file($argv[1], SimpleXMLElement::class, LIBXML_NONET);
if ($coverage === false) {
    throw new RuntimeException('Could not read the MySQL Clover report.');
}

if ($linesOnly) {
    echo "\n| MySQL driver file | Lines covered |\n";
    echo "| --- | ---: |\n";
} else {
    echo "\n| MySQL driver file | Lines covered | Branches covered |\n";
    echo "| --- | ---: | ---: |\n";
}

$lines    = 0;
$branches = 0;
foreach ($coverage->xpath('//file') as $file) {
    $path = strstr(str_replace('\\', '/', (string) $file['name']), 'Doctrine/');
    if ($path === false || (!str_ends_with($path, '/Mysql.php') && !str_contains($path, '/Mysql/'))) {
        continue;
    }

    $metrics = $file->metrics;
    $lines += (int) $metrics['coveredstatements'];
    printf('| `%s` | %d/%d |', $path, $metrics['coveredstatements'], $metrics['statements']);
    if (!$linesOnly) {
        $branches += (int) $metrics['conditionals'];
        printf(' %s |', (int) $metrics['conditionals'] ? $metrics['coveredconditionals'] . '/' . $metrics['conditionals'] : '—');
    }
    echo "\n";
}

if ($lines === 0) {
    throw new RuntimeException('No MySQL driver lines were covered.');
}
if (!$linesOnly && $branches === 0) {
    throw new RuntimeException('No MySQL branch data found. Run PHPUnit with Xdebug and --path-coverage.');
}
