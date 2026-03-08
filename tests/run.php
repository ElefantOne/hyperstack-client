<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$files = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__));

foreach ($iterator as $file) {
    if (!$file->isFile()) {
        continue;
    }

    if (!str_ends_with($file->getFilename(), 'Test.php')) {
        continue;
    }

    $files[] = $file->getPathname();
}

sort($files);

$failures = 0;
$testsRun = 0;

foreach ($files as $file) {
    $tests = require $file;

    if (!is_array($tests)) {
        throw new RuntimeException(sprintf('Test file %s must return an array.', $file));
    }

    foreach ($tests as $name => $test) {
        $testsRun++;

        try {
            $test();
            fwrite(STDOUT, sprintf("ok - %s\n", $name));
        } catch (Throwable $throwable) {
            $failures++;

            fwrite(STDERR, sprintf("not ok - %s\n", $name));
            fwrite(STDERR, sprintf("  %s: %s\n", $throwable::class, $throwable->getMessage()));

            $fileLine = $throwable->getFile() . ':' . $throwable->getLine();
            fwrite(STDERR, sprintf("  at %s\n", $fileLine));
        }
    }
}

fwrite(
    $failures === 0 ? STDOUT : STDERR,
    sprintf(
        "\nTests: %d, Passed: %d, Failed: %d\n",
        $testsRun,
        $testsRun - $failures,
        $failures,
    ),
);

exit($failures === 0 ? 0 : 1);
