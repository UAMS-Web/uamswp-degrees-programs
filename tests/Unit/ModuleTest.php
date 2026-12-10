<?php

/**
 * UAMSWeb\DegreesPrograms\Module, with WordPress mocked.
 *
 * @see includes/Module.php
 */

declare(strict_types=1);

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use UAMSWeb\DegreesPrograms\Block;
use UAMSWeb\DegreesPrograms\Module;

use function Brain\Monkey\Filters\expectAdded;

require_once __DIR__.'/Doubles/WP_Post.php';

beforeEach(function (): void {
    Functions\when('__')->returnArg();
    Functions\when('esc_url_raw')->alias(static fn (string $url): string => str_starts_with($url, 'https://') ? $url : '');
    Functions\when('get_page_template_slug')->alias(static fn (WP_Post $post): string => $post->page_template);
});

/**
 * An editor context for a post using a page template.
 */
function uamswp_dp_context(string $template): object
{
    $context = new stdClass;
    $context->post = new WP_Post($template);

    return $context;
}

it('offers the theme\'s background classes in its order, Auto first', function (): void {
    expect(Module::backgrounds())->toBe([
        'bg-auto' => 'Auto',
        'bg-white' => 'White',
        'bg-gray' => 'Gray',
        'bg-red' => 'Red',
        'bg-black' => 'Black',
        'bg-blue' => 'Blue',
        'bg-green' => 'Green',
        'bg-teal' => 'Teal',
        'bg-eggplant' => 'Eggplant',
        'bg-orange' => 'Orange',
    ])->and(Module::DEFAULT_BACKGROUND)->toBe('bg-auto')
        // The datasets below spell these out: a class named there loads while Pest collects the tests,
        // before coverage starts, which leaves its guard line uncovered and fails against a base without it.
        ->and(Module::MARKETING_TEMPLATE)->toBe('templates/marketing.php')
        ->and(Block::NAME)->toBe('uamswp/degrees-programs');
});

it('keeps an offered background and falls back to Auto', function (mixed $value, string $expected): void {
    expect(Module::background($value))->toBe($expected);
})->with([
    'offered' => ['bg-eggplant', 'bg-eggplant'],
    'not offered' => ['bg-purple', 'bg-auto'],
    'a label, not a class' => ['Red', 'bg-auto'],
    'not text' => [3, 'bg-auto'],
    'missing' => [null, 'bg-auto'],
]);

it('offers three panel styles, Band color first and by default', function (): void {
    expect(Module::panel_styles())->toBe([
        'band' => 'Band color',
        'shade' => 'Darker shade',
        'white' => 'White panel',
    ])->and(Module::DEFAULT_PANEL_STYLE)->toBe('band');
});

it('keeps an offered panel style and falls back to Band color', function (mixed $value, string $expected): void {
    expect(Module::panel_style($value))->toBe($expected);
})->with([
    'offered' => ['shade', 'shade'],
    'the white panel' => ['white', 'white'],
    'not offered' => ['glass', 'band'],
    'a label, not a value' => ['Darker shade', 'band'],
    'not text' => [2, 'band'],
    'missing' => [null, 'band'],
]);

it('tells the light backgrounds from the vivid ones', function (): void {
    $light = array_filter(array_keys(Module::backgrounds()), Module::is_light(...));

    expect(array_values($light))->toBe(['bg-auto', 'bg-white', 'bg-gray']);
});

it('uses the theme\'s button classes only when the theme\'s blocks are loaded, or a filter says so', function (mixed $filtered, bool $expected): void {
    Filters\expectApplied('uamswp_degrees_programs_theme_buttons')->once()->with(false)->andReturn($filtered);

    expect(Module::theme_buttons())->toBe($expected);
})->with([
    'without the theme' => [false, false],
    'turned on by the filter' => [true, true],
    'a filter returning a truthy value' => ['yes', true],
]);

it('builds the link to more only when it is on and has text and a URL', function (array $attributes, ?array $expected): void {
    expect(Module::more($attributes))->toBe($expected);
})->with([
    'off by default' => [['moreText' => 'Explore all programs', 'moreUrl' => 'https://example.test/'], null],
    'on only when exactly true' => [['showMore' => 'yes', 'moreText' => 'Explore all programs', 'moreUrl' => 'https://example.test/'], null],
    'no button text' => [['showMore' => true, 'moreText' => '   ', 'moreUrl' => 'https://example.test/'], null],
    'no URL' => [['showMore' => true, 'moreText' => 'Explore all programs'], null],
    'a URL that is not safe' => [['showMore' => true, 'moreText' => 'Explore all programs', 'moreUrl' => 'javascript:alert(1)'], null],
    'text and a URL' => [
        ['showMore' => true, 'moreText' => '  Explore all programs ', 'moreUrl' => ' https://example.test/catalog '],
        ['intro' => '', 'text' => 'Explore all programs', 'url' => 'https://example.test/catalog', 'description' => ''],
    ],
    'every field' => [
        ['showMore' => true, 'moreIntro' => ' See every degree. ', 'moreText' => 'Explore all programs', 'moreUrl' => 'https://example.test/', 'moreDescription' => ' Open the full UAMS catalog '],
        ['intro' => 'See every degree.', 'text' => 'Explore all programs', 'url' => 'https://example.test/', 'description' => 'Open the full UAMS catalog'],
    ],
    'fields that are not text' => [
        ['showMore' => true, 'moreIntro' => ['x'], 'moreText' => 'Explore all programs', 'moreUrl' => 'https://example.test/', 'moreDescription' => 5],
        ['intro' => '', 'text' => 'Explore all programs', 'url' => 'https://example.test/', 'description' => ''],
    ],
]);

it('adds the block to the Marketing Landing Page template\'s allowlist', function (): void {
    expect(Module::allow_on_templates(['acf/cta', 'acf/link-list'], uamswp_dp_context(Module::MARKETING_TEMPLATE)))
        ->toBe(['acf/cta', 'acf/link-list', Block::NAME]);
});

it('leaves every other allowlist as it is', function (mixed $allowed, mixed $context): void {
    expect(Module::allow_on_templates($allowed, $context))->toBe($allowed);
})->with([
    'every block allowed' => [true, uamswp_dp_context('templates/marketing.php')],
    'no block allowed' => [false, uamswp_dp_context('templates/marketing.php')],
    'already listed' => [['uamswp/degrees-programs', 'acf/cta'], uamswp_dp_context('templates/marketing.php')],
    'another template' => [['acf/cta'], uamswp_dp_context('templates/page_landing.php')],
    'the default template' => [['acf/cta'], uamswp_dp_context('')],
    'no post' => [['acf/cta'], new stdClass],
    'a post that is not a WP_Post' => [['acf/cta'], (object) ['post' => 12]],
    'no context' => [['acf/cta'], null],
]);

it('lets a filter name more templates, and ignores one that does not return a list', function (mixed $templates, array $expected): void {
    Filters\expectApplied('uamswp_degrees_programs_allowed_templates')->once()->with([Module::MARKETING_TEMPLATE])->andReturn($templates);

    expect(Module::allow_on_templates(['acf/cta'], uamswp_dp_context('templates/intranet.php')))->toBe($expected);
})->with([
    'another template added' => [['templates/marketing.php', 'templates/intranet.php'], ['acf/cta', 'uamswp/degrees-programs']],
    'not a list' => ['templates/intranet.php', ['acf/cta']],
]);

it('reads the post itself on the deprecated filter, which passes it in place of a context', function (): void {
    expect(Module::allow_on_templates(['acf/cta'], new WP_Post(Module::MARKETING_TEMPLATE)))->toBe(['acf/cta', Block::NAME])
        ->and(Module::allow_on_templates(['acf/cta'], new WP_Post('templates/page_landing.php')))->toBe(['acf/cta']);
});

it('hooks the deprecated filter only when a theme already uses it', function (bool $theme_uses_it): void {
    if ($theme_uses_it) {
        add_filter('allowed_block_types', fn (mixed $allowed, mixed $post): mixed => $allowed, 10, 2);
        expectAdded('allowed_block_types')->once()->with([Module::class, 'allow_on_templates'], 120, 2);
    } else {
        expectAdded('allowed_block_types')->never();
    }

    Module::allow_on_legacy_templates();
})->with([
    'a theme on the deprecated filter' => [true],
    'nothing on it' => [false],
]);
