<?php

namespace colq2\BladeMjml\Tests\Fixtures;

use colq2\BladeMjml\Components\MjRaw;
use Illuminate\Contracts\View\View;

/**
 * A component defined outside the package that returns Blade from renderMjml(), as components
 * did before the output of the package's own components stopped being compiled.
 */
class BladeOutputComponent extends MjRaw
{
    public function renderMjml(array $data): View|string
    {
        return '<b>{{ $slot }}</b>';
    }
}
