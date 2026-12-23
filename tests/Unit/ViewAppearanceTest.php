<?php

use Sehsah\FilamentRememberTable\Support\ViewAppearance;
use Sehsah\FilamentRememberTable\Tests\TestCase;

uses(TestCase::class);

it('provides a bounded case-insensitive Heroicon search with SVG previews', function () {
    expect(ViewAppearance::icons())->toHaveKey('heroicon-o-clock');
    $results = ViewAppearance::searchIcons('CLOCK');
    expect($results)->toHaveKey('heroicon-o-clock')->and($results['heroicon-o-clock'])->toContain('<svg', 'Clock')
        ->and(count(ViewAppearance::searchIcons('')))->toBeLessThanOrEqual(30)
        ->and(ViewAppearance::searchIcons('no-icon-can-match-this-query'))->toBe([])
        ->and(ViewAppearance::searchIcons('heroicon-o-clock'))->toHaveKey('heroicon-o-clock');
});

it('escapes unrecognized icon labels instead of rendering supplied markup', function () {
    expect(ViewAppearance::iconLabel('<script>bad</script>'))->toBe('&lt;script&gt;bad&lt;/script&gt;')
        ->and(ViewAppearance::iconLabel(null))->toBeNull();
});

it('offers only Heroicons with genuine installed SVG assets', function () {
    foreach (array_keys(ViewAppearance::icons()) as $icon) {
        expect(svg($icon)->toHtml())->toContain('<svg');
    }
});
