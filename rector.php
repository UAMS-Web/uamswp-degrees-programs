<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\If_\UnwrapFutureCompatibleIfPhpVersionRector;
use Rector\Php81\Rector\Array_\ArrayToFirstClassCallableRector;
use Rector\ValueObject\PhpVersion;

// Rector loads a plugin class when it needs one of its constants (ProgramParser
// reads Column's role constants), and every plugin file starts with
// `defined('ABSPATH') || exit;`. Without ABSPATH that guard ends the process
// mid-run with status 0, so each parallel worker dies and no file is checked.
defined('ABSPATH') || define('ABSPATH', __DIR__.'/');

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/blocks',
        __DIR__.'/includes',
        __DIR__.'/templates',
        __DIR__.'/tests',
        __DIR__.'/scripts',
        __DIR__.'/uamswp-degrees-programs.php',
        __DIR__.'/uninstall.php',
    ])
    ->withSkip([
        __DIR__.'/tests/Integration/vendor',
        // A stub of a third-party API for static analysis, kept in that API's shape.
        __DIR__.'/tests/stubs',
        // Test doubles of third-party classes, kept in those classes' shape.
        __DIR__.'/tests/Unit/Doubles',
        // The floor guard in the main file is deliberate: it protects a site
        // downgraded underneath an active plugin.
        UnwrapFutureCompatibleIfPhpVersionRector::class => [__DIR__.'/uamswp-degrees-programs.php'],
        // WordPress hooks take `[Class::class, 'method']` callables: remove_action()
        // finds a hook by the callable it was added with, and a first-class
        // callable is a new Closure on every call, so it could never be removed.
        ArrayToFirstClassCallableRector::class,
    ])
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        typeDeclarations: true,
        earlyReturn: true,
    )
    // The supported floor, not the development PHP.
    ->withPhpVersion(PhpVersion::PHP_82)
    ->withPhpSets(php82: true);
