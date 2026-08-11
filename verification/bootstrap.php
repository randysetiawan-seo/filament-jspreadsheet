<?php

/**
 * Shared bootstrap for the verification scripts.
 *
 * The package has no test suite of its own (and no vendor/ directory), so these
 * scripts borrow the autoloader of whatever application the package sits in and
 * register a PSR-4 loader for the package itself.
 */

$autoloaders = [
    __DIR__.'/../vendor/autoload.php',          // package installed on its own
    __DIR__.'/../../../autoload.php',           // vendor/randysetiawan/filament-jspreadsheet/
    __DIR__.'/../../../vendor/autoload.php',    // packages/filament-jspreadsheet/ inside an app
    __DIR__.'/../../../../vendor/autoload.php',
];

$autoloader = null;

foreach ($autoloaders as $candidate) {
    if (file_exists($candidate)) {
        require $candidate;
        $autoloader = realpath($candidate);

        break;
    }
}

if ($autoloader === null) {
    fwrite(STDERR, "Could not find a Composer autoloader. Run these from inside an application that requires the package.\n");

    exit(1);
}

/** The Laravel application root, if the autoloader belongs to one. */
$appBasePath = dirname($autoloader, 2);

spl_autoload_register(function (string $class): void {
    $prefix = 'RandySetiawan\\FilamentJspreadsheet\\';

    if (! str_starts_with($class, $prefix)) {
        return;
    }

    $path = __DIR__.'/../src/'.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';

    if (file_exists($path)) {
        require $path;
    }
});

$failures = 0;
$assertions = 0;

function check(string $label, mixed $actual, mixed $expected): void
{
    global $failures, $assertions;
    $assertions++;

    if ($actual === $expected) {
        echo "  ok   {$label}\n";

        return;
    }

    $failures++;
    echo "  FAIL {$label}\n";
    echo '       expected: '.json_encode($expected)."\n";
    echo '       actual:   '.json_encode($actual)."\n";
}

function report(): never
{
    global $failures, $assertions;

    echo "\n".($failures === 0
        ? "PASSED {$assertions} assertions\n"
        : "FAILED {$failures} of {$assertions} assertions\n");

    exit($failures === 0 ? 0 : 1);
}
