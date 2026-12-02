<?php

/**
 * The wiki pages in `docs/wiki/`, read as text: every page the plugin needs exists, none
 * names a placeholder left over from the plugin template, the folder stays flat, every
 * relative link lands on a page, and Home, the sidebar and the footer list the same pages.
 */

declare(strict_types=1);

/** The pages this plugin's wiki has, besides the sidebar and footer. */
const WIKI_TEST_PAGES = [
    'Home.md',
    'Regenerating-an-image.md',
    'Project.md',
    'Continuous-integration.md',
    'Cutting-a-release.md',
    'Troubleshooting.md',
];

/**
 * Text that belongs to the plugin template, not to this plugin.
 */
const WIKI_TEST_PLACEHOLDERS = [
    'uams-plugin-template',
    'wordpress-plugin-template',
    'Plugin Name',
    'UAMSWeb\\PluginTemplate',
    'made from this template',
    'Renaming-the-template',
];

function wiki_test_dir(): string
{
    return dirname(__DIR__, 2).'/docs/wiki';
}

/**
 * Every wiki page and the decision log, as path => contents.
 *
 * @return array<string, string>
 */
function wiki_test_sources(): array
{
    $sources = [];
    foreach (array_merge(WIKI_TEST_PAGES, ['_Sidebar.md', '_Footer.md']) as $name) {
        $path = wiki_test_dir().'/'.$name;
        $sources['docs/wiki/'.$name] = is_file($path) ? (string) file_get_contents($path) : '';
    }

    $decisions = dirname(__DIR__, 2).'/docs/DECISIONS.md';
    $sources['docs/DECISIONS.md'] = is_file($decisions) ? (string) file_get_contents($decisions) : '';

    return $sources;
}

/**
 * The relative page links (`Name.md`, with or without an anchor) in a page, as file names.
 *
 * @return list<string>
 */
function wiki_test_page_links(string $markdown): array
{
    preg_match_all('/\]\(([A-Za-z0-9_-]+\.md)(?:#[^)]*)?\)/', $markdown, $matches);

    return array_values(array_unique($matches[1]));
}

it('has every page the wiki needs', function (string $name): void {
    expect(is_file(wiki_test_dir().'/'.$name))->toBeTrue("docs/wiki/{$name} is missing.");
})->with(array_merge(WIKI_TEST_PAGES, ['_Sidebar.md', '_Footer.md']));

it('has the decision log', function (): void {
    expect(is_file(dirname(__DIR__, 2).'/docs/DECISIONS.md'))->toBeTrue('docs/DECISIONS.md is missing.');
});

it('names no plugin template placeholder', function (string $path, string $text): void {
    $found = array_values(array_filter(
        WIKI_TEST_PLACEHOLDERS,
        static fn (string $placeholder): bool => str_contains($text, $placeholder)
    ));

    expect($found)->toBe([], "{$path} names a template placeholder.");
})->with(function (): Generator {
    foreach (wiki_test_sources() as $path => $text) {
        yield $path => [$path, $text];
    }
});

it('keeps the wiki folder flat', function (): void {
    $entries = array_diff(scandir(wiki_test_dir()) ?: [], ['.', '..']);

    foreach ($entries as $entry) {
        expect(is_file(wiki_test_dir().'/'.$entry))->toBeTrue("docs/wiki/{$entry} is a folder; the publish does not rewrite pages in a subfolder.");
    }
});

it('links only to pages that exist', function (string $path, string $text): void {
    $missing = array_values(array_filter(
        wiki_test_page_links($text),
        static fn (string $link): bool => ! is_file(wiki_test_dir().'/'.$link)
    ));

    expect($missing)->toBe([], "{$path} links to a page that does not exist.");
})->with(function (): Generator {
    foreach (wiki_test_sources() as $path => $text) {
        yield $path => [$path, $text];
    }
});

it('lists the same pages in Home and the sidebar', function (): void {
    $sources = wiki_test_sources();
    $home = wiki_test_page_links($sources['docs/wiki/Home.md']);
    $sidebar = array_values(array_diff(wiki_test_page_links($sources['docs/wiki/_Sidebar.md']), ['Home.md']));
    sort($home);
    sort($sidebar);

    expect($sidebar)->toBe($home);
});
