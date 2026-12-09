<?php

/**
 * The plugin's own autoloader. In this suite Composer's autoloader maps the same
 * prefix first, so a registered loader would never run; these tests call its
 * functions directly. The main file's registration is checked by the Integration
 * suite, which loads the main file.
 *
 * @see includes/autoload.php
 */

declare(strict_types=1);

use UAMSWeb\DegreesPrograms\Block;
use UAMSWeb\DegreesPrograms\Fixture\AutoloadProbe;

it('maps a plugin class to its file under the base folder', function (string $class, string $file): void {
    expect(uamswp_degrees_programs_class_file($class, '/base'))->toBe($file);
})->with([
    'top-level class' => [Block::class, '/base/Block.php'],
    'nested class' => ['UAMSWeb\DegreesPrograms\Admin\Screen', '/base/Admin/Screen.php'],
]);

it('maps no file for a class outside the plugin namespace', function (string $class): void {
    expect(uamswp_degrees_programs_class_file($class, '/base'))->toBeNull();
})->with([
    'another namespace' => ['Other\Block'],
    'the prefix later in the name' => ['Vendor\UAMSWeb\DegreesPrograms\Block'],
]);

it('maps plugin classes into the includes folder by default', function (): void {
    // realpath() gives the folder with the platform's own separators, as __DIR__ does in the code under test.
    expect(uamswp_degrees_programs_class_file(Block::class))
        ->toBe(realpath(__DIR__.'/../../includes').'/Block.php');
});

it('loads a plugin class from its file', function (): void {
    $class = AutoloadProbe::class;

    expect(class_exists($class, false))->toBeFalse()
        ->and(uamswp_degrees_programs_load_class($class, __DIR__.'/fixtures/autoload'))->toBeTrue()
        ->and(class_exists($class, false))->toBeTrue();
});

it('loads nothing for a class with no file or outside the namespace', function (string $class): void {
    expect(uamswp_degrees_programs_load_class($class, __DIR__.'/fixtures/autoload'))->toBeFalse();
})->with([
    'no file' => ['UAMSWeb\DegreesPrograms\Fixture\Missing'],
    'another namespace' => ['Other\Fixture\AutoloadProbe'],
]);
