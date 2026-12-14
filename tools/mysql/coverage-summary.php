<?php

declare(strict_types=1);

if ($argc !== 2) {
    fwrite(STDERR, "Usage: php tools/mysql/coverage-summary.php <clover.xml>\n");
    exit(1);
}

$coverage = simplexml_load_file($argv[1], SimpleXMLElement::class, LIBXML_NONET);
if ($coverage === false) {
    throw new RuntimeException('Could not read the MySQL Clover report.');
}

echo "\n| MySQL driver file | Lines covered | Branches covered |\n";
echo "| --- | ---: | ---: |\n";

$branches = 0;
foreach ($coverage->xpath('//file') as $file) {
    $path = strstr(str_replace('\\', '/', (string) $file['name']), 'Doctrine/');
    if ($path === false || (!str_ends_with($path, '/Mysql.php') && !str_contains($path, '/Mysql/'))) {
        continue;
    }

    $metrics = $file->metrics;
    $branches += (int) $metrics['conditionals'];
    printf(
        "| `%s` | %d/%d | %s |\n",
        $path,
        $metrics['coveredstatements'],
        $metrics['statements'],
        (int) $metrics['conditionals'] ? $metrics['coveredconditionals'] . '/' . $metrics['conditionals'] : '—'
    );
}

if ($branches === 0) {
    throw new RuntimeException('No MySQL branch data found. Run PHPUnit with Xdebug and --path-coverage.');
}
