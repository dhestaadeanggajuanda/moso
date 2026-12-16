<?php

use App\Services\PageBuilder\BlockRegistry;

/**
 * Setiap folder tema harus lengkap: satu komponen per tipe blok, halaman
 * non-blok, kerangka, token CSS, dan terdaftar di config/themes.php. Tema yang
 * kurang satu komponen membuat blok itu kosong di situs.
 */
function themesRoot(): string
{
    // Tanpa resource_path(): dataset Pest dievaluasi sebelum aplikasi menyala.
    return dirname(__DIR__, 3).'/resources/js/Themes';
}

function themeFolders(): array
{
    return array_map('basename', glob(themesRoot().'/*', GLOB_ONLYDIR));
}

it('has at least the four bundled themes', function () {
    expect(themeFolders())->toContain('TemaModern', 'TemaSingkawang', 'TemaLangit', 'TemaTidayu');
});

it('provides a component for every block type', function (string $theme) {
    $missing = collect(app(BlockRegistry::class)->types())
        ->reject(fn (string $type) => is_file(themesRoot()."/{$theme}/Components/{$type}.vue"))
        ->values()
        ->all();

    expect($missing)->toBe([]);
})->with(fn () => themeFolders());

it('provides the layout, views, and stylesheet', function (string $theme) {
    foreach ([
        'theme.css',
        'Layouts/SiteLayout.vue',
        'Views/ArticleIndex.vue',
        'Views/ArticleShow.vue',
        'Views/ServiceIndex.vue',
        'Views/ServiceShow.vue',
        'Views/PpidIndex.vue',
        'Views/SakipIndex.vue',
        'Views/SurveyShow.vue',
        'Views/SurveyResults.vue',
        'Views/ErrorPage.vue',
    ] as $file) {
        expect(is_file(themesRoot()."/{$theme}/{$file}"))
            ->toBeTrue("{$theme} tidak punya {$file}");
    }
})->with(fn () => themeFolders());

it('is described in config/themes.php', function (string $theme) {
    expect(config("themes.labels.{$theme}.label"))->toBeString()->not->toBe('')
        ->and(config("themes.labels.{$theme}.description"))->toBeString()->not->toBe('')
        ->and(config("themes.fonts.{$theme}"))->toBeArray()->not->toBeEmpty();
})->with(fn () => themeFolders());

it('uses design tokens instead of raw colours', function (string $theme) {
    $offenders = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(themesRoot()."/{$theme}", FilesystemIterator::SKIP_DOTS)) as $file) {
        if (! in_array($file->getExtension(), ['vue', 'ts'], true)) {
            continue;
        }

        if (preg_match('/#[0-9a-fA-F]{3,8}\b|rgba?\(|hsla?\(/', file_get_contents($file->getPathname())) === 1) {
            $offenders[] = $file->getFilename();
        }
    }

    expect($offenders)->toBe([]);
})->with(fn () => themeFolders());

it('mounts the shared WhatsApp button in the site layout', function (string $theme) {
    $layout = (string) file_get_contents(themesRoot()."/{$theme}/Layouts/SiteLayout.vue");

    expect($layout)->toContain("import WhatsAppFloat from '@/Core/WhatsAppFloat.vue'")
        ->and($layout)->toContain('<WhatsAppFloat :contact="site.contact" />');
})->with(fn () => themeFolders());

it('defines the WhatsApp colour tokens', function (string $theme) {
    $css = (string) file_get_contents(themesRoot()."/{$theme}/theme.css");

    expect($css)->toMatch('/--color-wa:\s*[^;]+;/')
        ->and($css)->toMatch('/--color-wa-ink:\s*[^;]+;/');
})->with(fn () => themeFolders());

it('keeps the components shared by all themes free of raw colours', function () {
    $offenders = [];

    foreach (glob(dirname(themesRoot()).'/Core/*.{vue,ts}', GLOB_BRACE) ?: [] as $file) {
        if (preg_match('/#[0-9a-fA-F]{3,8}\b|rgba?\(|hsla?\(/', (string) file_get_contents($file)) === 1) {
            $offenders[] = basename($file);
        }
    }

    expect($offenders)->toBe([]);
});

it('keeps the WhatsApp button style unscoped so its pulse rule cannot attach to html', function () {
    // Komentar dibuang dulu: komponen menjelaskan alasannya di komentar yang menyebut :global(.
    $source = (string) preg_replace('#/\*.*?\*/#s', '', (string) file_get_contents(dirname(themesRoot()).'/Core/WhatsAppFloat.vue'));

    // Kompiler scoped Vue membuang bagian turunan setelah :global(...) sehingga aturan menempel ke <html>.
    expect($source)->not->toContain('<style scoped')
        ->and($source)->not->toContain(':global(')
        ->and($source)->toContain("html:not([data-a11y-motion='off']) .wa-float::after");
});
