<?php

namespace colq2\BladeMjml\Tests\Fixtures;

use colq2\BladeMjml\Components\MjText;
use Illuminate\Contracts\View\View;
use RuntimeException;

class FailingMjText extends MjText
{
    public function renderMjml(array $data): View|string
    {
        throw new RuntimeException('rendering failed');
    }
}
