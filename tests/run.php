<?php

declare(strict_types=1);

/**
 * Run all PHP regression tests.
 *
 * Usage (from repo root):
 *   php tests/run.php
 *
 * Or a single suite file:
 *   php tests/run.php tests/regression/framework/DeckTrait_Test.php
 */

require_once __DIR__ . '/bootstrap.php';

use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\Tests\Harness\TestRunner;

$runner = new TestRunner();
$files = [];

if ($argc > 1) {
    for ($i = 1; $i < $argc; $i++) {
        $files[] = $argv[$i];
    }
} else {
    $files = glob(__DIR__ . '/regression/*_Test.php') ?: [];
    foreach (['framework', 'dt2'] as $folder) {
        $files = array_merge($files, glob(__DIR__ . "/regression/{$folder}/*_Test.php") ?: []);
    }
    sort($files);
}

if ($files === []) {
    fwrite(STDERR, "No test files found.\n");
    exit(1);
}

echo 'Running ' . count($files) . " regression suite(s)...\n\n";

foreach ($files as $file) {
    // WHY: On Windows, forward-slash paths like tests/regression/... do not contain
    // DIRECTORY_SEPARATOR (`\`), so treating "has a separator" as absolute wrongly
    // prefixed __DIR__ and produced tests/tests/.... Resolve by existence instead.
    $normalized = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $file);
    $candidates = [$file, $normalized, __DIR__ . DIRECTORY_SEPARATOR . $normalized];
    if (!str_starts_with($normalized, 'tests' . DIRECTORY_SEPARATOR)) {
        $candidates[] = dirname(__DIR__) . DIRECTORY_SEPARATOR . $normalized;
    }
    $absolute = null;
    foreach ($candidates as $candidate) {
        if (is_file($candidate)) {
            $absolute = $candidate;
            break;
        }
    }

    if ($absolute === null) {
        fwrite(STDERR, "Missing test file: {$file}\n");
        exit(1);
    }

    $declaredBefore = get_declared_classes();
    require_once $absolute;
    $declaredAfter = get_declared_classes();
    $newClasses = array_diff($declaredAfter, $declaredBefore);

    $found = false;
    foreach ($newClasses as $class) {
        if (!is_subclass_of($class, TestCase::class)) {
            continue;
        }
        /** @var TestCase $suite */
        $suite = new $class();
        $runner->runSuite($suite);
        $found = true;
    }

    if (!$found) {
        fwrite(STDERR, "No TestCase subclass found in {$absolute}\n");
        exit(1);
    }
}

exit($runner->summary());
