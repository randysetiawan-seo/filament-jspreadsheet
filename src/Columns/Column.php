<?php

namespace RandySetiawan\FilamentJspreadsheet\Columns;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Str;

/**
 * Base class for a grid column.
 *
 * A column is a plain, framework-light value object: it describes one
 * jSpreadsheet column and serialises to the array the Alpine component reads.
 * Subclasses only have to declare their jSpreadsheet `type` and, if they need
 * any, their type-specific options.
 */
abstract class Column implements Arrayable
{
    protected ?string $label = null;

    protected ?int $width = null;

    protected bool $readOnly = false;

    protected ?string $align = null;

    protected bool $wordWrap = false;

    protected bool $highlight = false;

    protected ?string $background = null;

    protected ?string $textColor = null;

    /** @var array<array-key, array{background: string, color: ?string}> */
    protected array $valueColors = [];

    /** @var array<string, mixed> */
    protected array $extra = [];

    final public function __construct(protected string $key) {}

    public static function make(string $key): static
    {
        return new static($key);
    }

    /** The jSpreadsheet column type this class renders as. */
    abstract public function getType(): string;

    public function getKey(): string
    {
        return $this->key;
    }

    public function label(?string $label): static
    {
        $this->label = $label;

        return $this;
    }

    /** Alias of label(), matching jSpreadsheet's own vocabulary. */
    public function title(?string $title): static
    {
        return $this->label($title);
    }

    public function width(int $width): static
    {
        $this->width = $width;

        return $this;
    }

    public function readOnly(bool $condition = true): static
    {
        $this->readOnly = $condition;

        return $this;
    }

    /** @param  'left'|'center'|'right'  $align */
    public function align(string $align): static
    {
        $this->align = $align;

        return $this;
    }

    public function wordWrap(bool $condition = true): static
    {
        $this->wordWrap = $condition;

        return $this;
    }

    /**
     * Shade the whole column with the theme-aware highlight colour, to signal
     * that it is system-managed or read-mostly. Follows light/dark mode because
     * it is applied as a CSS class, not an inline colour.
     */
    public function highlight(bool $condition = true): static
    {
        $this->highlight = $condition;

        return $this;
    }

    /**
     * Paint the whole column with an explicit background. The text colour is
     * derived from it for contrast unless $color is given.
     */
    public function background(string $background, ?string $color = null): static
    {
        $this->background = $background;
        $this->textColor = $color;

        return $this;
    }

    /**
     * Colour cells by their value.
     *
     * @param  array<array-key, string|array{0?: string, background?: string, color?: string}>  $colors
     *         value => '#hex', or value => ['background' => '#hex', 'color' => '#hex']
     */
    public function colors(array $colors): static
    {
        foreach ($colors as $value => $style) {
            $this->valueColors[$value] = is_array($style)
                ? ['background' => $style['background'] ?? '', 'color' => $style['color'] ?? null]
                : ['background' => $style, 'color' => null];
        }

        return $this;
    }

    /**
     * Escape hatch for any jSpreadsheet column option this class does not wrap.
     * Merged into the column definition as-is.
     *
     * @param  array<string, mixed>  $options
     */
    public function extraOptions(array $options): static
    {
        $this->extra = [...$this->extra, ...$options];

        return $this;
    }

    /**
     * Type-specific options merged into the serialised column.
     *
     * @return array<string, mixed>
     */
    protected function typeOptions(): array
    {
        return [];
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $definition = [
            'key' => $this->key,
            'title' => $this->label ?? Str::headline($this->key),
            'type' => $this->getType(),
            'width' => $this->width,
            'readOnly' => $this->readOnly,
            'align' => $this->align,
            'wordWrap' => $this->wordWrap,
            'highlight' => $this->highlight,
            'background' => $this->background,
            'color' => $this->textColor,
            'valueColors' => $this->valueColors ?: null,
            'extra' => $this->extra ?: null,
        ];

        // Type options are merged last so a subclass can extend or replace any
        // of the shared keys above — DropdownColumn, for instance, folds its
        // `multiple`/`autocomplete` flags into `extra`.
        return array_filter(
            [...$definition, ...$this->typeOptions()],
            fn ($value) => $value !== null && $value !== false && $value !== [],
        );
    }
}
