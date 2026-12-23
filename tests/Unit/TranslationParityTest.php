<?php

use Illuminate\Support\Arr;

it('has exactly the English translation keys in every locale', function (string $locale) {
    $directory = dirname(__DIR__, 2).'/resources/lang/';
    $english = array_keys(Arr::dot(require $directory.'en/remember-table.php'));
    $translated = array_keys(Arr::dot(require $directory.$locale.'/remember-table.php'));
    sort($english);
    sort($translated);

    expect($translated)->toBe($english);
})->with(function () {
    foreach (glob(dirname(__DIR__, 2).'/resources/lang/*/remember-table.php') as $file) {
        $locale = basename(dirname($file));
        yield $locale => [$locale];
    }
});
