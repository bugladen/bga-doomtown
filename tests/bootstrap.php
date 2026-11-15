<?php

declare(strict_types=1);

$root = dirname(__DIR__);

if (!function_exists('mb_substr')) {
    function mb_substr(string $string, int $start, ?int $length = null, ?string $encoding = null): string
    {
        unset($encoding);
        return $length === null ? substr($string, $start) : substr($string, $start, $length);
    }
}

require_once __DIR__ . '/stubs/bga.php';
require_once __DIR__ . '/harness/FakeGlobals.php';
require_once __DIR__ . '/harness/FakeNotify.php';
require_once __DIR__ . '/harness/FakeGamestate.php';
require_once __DIR__ . '/harness/Assert.php';
require_once __DIR__ . '/harness/TestCase.php';
require_once __DIR__ . '/harness/TestRunner.php';
require_once __DIR__ . '/harness/MemoryDeck.php';

spl_autoload_register(function (string $class) use ($root): void {
    if ($class === 'Bga\\Games\\doomtown\\Game') {
        require_once __DIR__ . '/harness/FakeGame.php';
        return;
    }

    $harnessPrefix = 'Bga\\Games\\doomtown\\Tests\\Harness\\';
    if (str_starts_with($class, $harnessPrefix)) {
        $harnessFile = __DIR__ . '/harness/' . substr($class, strlen($harnessPrefix)) . '.php';
        if (is_file($harnessFile)) {
            require_once $harnessFile;
        }
        return;
    }

    $prefix = 'Bga\\Games\\doomtown\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $path = $root . '/modules/php/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});
