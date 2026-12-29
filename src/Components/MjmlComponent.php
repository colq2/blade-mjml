<?php

namespace colq2\BladeMjml\Components;

use colq2\BladeMjml\Helpers\HtmlAttributesHelper;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

abstract class MjmlComponent extends Component implements \colq2\BladeMjml\Contracts\MjmlComponent
{
    /**
     * Where renderMjml() puts the rendered children. The output of the components of this
     * package is HTML, not Blade: the marker is replaced by the slot and nothing else is
     * compiled, so attribute values can never run as Blade or PHP.
     */
    public const SLOT = "\0blade-mjml-slot\0";

    /**
     * Turn the output of renderMjml() into what the Blade component renders.
     *
     * Components of this package: the slot is put in place of SLOT and the HTML is returned as
     * it is (through a view that echoes it raw). Components defined elsewhere that still return
     * Blade (`{{ $slot }}`) are compiled like before.
     *
     * @param  array<string, mixed>  $data
     */
    protected function renderOutput(View|string $output, array $data): View|string
    {
        if (! is_string($output)) {
            return $output;
        }

        if (! str_contains($output, self::SLOT) && ! str_starts_with(static::class, __NAMESPACE__.'\\')) {
            return $output;
        }

        /* @phpstan-ignore argument.type */
        return view('blade-mjml::html', [
            '__bladeMjmlHtml' => str_replace(self::SLOT, (string) ($data['slot'] ?? ''), $output),
        ]);
    }

    abstract public function getComponentName(): string;

    abstract public function getStyles(): array;

    /**
     * Format CSS styles.
     *
     * @param  array|string|null  $styles  The styles to format.
     * @return string The formatted CSS styles string.
     */
    public function styles($styles): string
    {
        $stylesObject = null;

        if ($styles) {
            if (is_string($styles)) {
                $stylesObject = HtmlAttributesHelper::get($this->getStyles(), $styles);
            } else {
                $stylesObject = $styles;
            }
        }

        if (! is_array($stylesObject)) {
            return '';
        }

        $output = '';
        foreach ($stylesObject as $name => $value) {
            if (! HtmlAttributesHelper::isNil($value)) {
                $output .= "{$name}:{$value};";
            }
        }

        return $output;
    }

    /**
     * Generate HTML attributes string.
     *
     * @param  array  $attributes  The attributes to format.
     * @return string The formatted HTML attributes string.
     */
    public function htmlAttributes(array $attributes, array $allowedNilAttributes = []): string
    {
        $specialAttributes = [
            'style' => function ($v) {
                return $this->styles($v);
            },
            'default' => [HtmlAttributesHelper::class, 'identity'],
        ];

        $filteredAttributes = HtmlAttributesHelper::omitNil($attributes, $allowedNilAttributes);
        $output = '';

        foreach ($filteredAttributes as $name => $v) {
            $handler = $specialAttributes[$name] ?? $specialAttributes['default'];
            $value = call_user_func($handler, $v);

            $output .= " {$name}=\"{$value}\"";
        }

        return $output;
    }
}
