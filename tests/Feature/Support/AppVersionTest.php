<?php

use App\Support\AppVersion;

it('reads a semantic version without the v prefix', function () {
    expect(AppVersion::current())->toMatch('/^\d+\.\d+\.\d+(-[0-9A-Za-z.-]+)?$/')
        ->and(AppVersion::current())->not->toStartWith('v');
});
