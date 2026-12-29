<?php

use colq2\BladeMjml\Components\MjText;
use colq2\BladeMjml\Tests\Fixtures\FailingMjText;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;

function temporaryBladeFiles(): array
{
    return glob(sys_get_temp_dir().'/laravel-blade*') ?: [];
}

function compiledViewsOfTemporaryFiles(): array
{
    return array_values(array_filter(
        File::glob(config('view.compiled').'/*.php'),
        fn (string $file) => str_contains(File::get($file), sys_get_temp_dir().'/laravel-blade'),
    ));
}

it('leaves no temporary or compiled file behind', function () {
    $before = temporaryBladeFiles();

    $html = (string) view('test1');

    expect($html)->toContain('Hello World!')
        ->and(array_diff(temporaryBladeFiles(), $before))->toBe([])
        ->and(compiledViewsOfTemporaryFiles())->toBe([]);
});

it('does not add the temp directory to the view paths', function () {
    $paths = View::getFinder()->getPaths();

    (string) view('test1');

    expect(View::getFinder()->getPaths())->toBe($paths);
});

it('leaves no temporary or compiled file behind when rendering fails', function () {
    Blade::component(FailingMjText::class, 'mj-text');
    $before = temporaryBladeFiles();

    try {
        (string) view('test1');
        $this->fail('The view rendered.');
    } catch (Throwable $exception) {
        expect($exception->getMessage())->toContain('rendering failed');
    }

    expect(array_diff(temporaryBladeFiles(), $before))->toBe([])
        ->and(compiledViewsOfTemporaryFiles())->toBe([]);

    // the next render works again
    Blade::component(MjText::class, 'mj-text');

    expect((string) view('test1'))->toContain('Hello World!');
});
