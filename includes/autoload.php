<?php

/**
 * A PSR-4 autoloader for the plugin's own classes.
 *
 * Sites deploy this plugin from a branch with no build step, so nothing here
 * depends on Composer's `vendor/` directory. A plugin that ships a runtime
 * library commits it and requires its autoloader from here.
 *
 * This file only defines the loader; the main plugin file registers it. The
 * mapping and the loading are named functions so the Unit suite can call them:
 * in tests Composer's autoloader maps the same prefix first, so a registered
 * loader would never run there.
 */

declare(strict_types=1);

// The guard runs once, in the Unit bootstrap, before any test and before coverage starts, so no test can reach it.
// @pest-mutate-ignore: BooleanOrToBooleanAnd
defined('ABSPATH') || exit;

/**
 * The file a plugin class lives in, under $base, or null for a class outside the plugin's namespace.
 */
function uamswp_degrees_programs_class_file(string $class, string $base = __DIR__): ?string
{
    $prefix = 'UAMSWeb\\DegreesPrograms\\';

    if (! str_starts_with($class, $prefix)) {
        return null;
    }

    return $base.'/'.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
}

/**
 * Load a plugin class from under $base. Returns whether a file was loaded.
 */
function uamswp_degrees_programs_load_class(string $class, string $base = __DIR__): bool
{
    $file = uamswp_degrees_programs_class_file($class, $base);

    if ($file === null || ! is_readable($file)) {
        return false;
    }

    require_once $file;

    return true;
}
