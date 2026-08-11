<?php

namespace RandySetiawan\FilamentJspreadsheet\Support;

use Illuminate\Contracts\Support\Arrayable;

/**
 * One server-pushed cell style.
 *
 * Only a background is required: the text colour is derived from it in the
 * browser (WCAG relative luminance) so the value stays readable on any
 * background, in light and dark mode alike. Pass $color to override that.
 */
final class CellStyle implements Arrayable
{
    public function __construct(
        public readonly int $row,
        public readonly string $column,
        public readonly ?string $background = null,
        public readonly ?string $color = null,
    ) {}

    public static function make(int $row, string $column, ?string $background = null, ?string $color = null): self
    {
        return new self($row, $column, $background, $color);
    }

    /** A cell the server rejected. Uses the configured error colour. */
    public static function error(int $row, string $column): self
    {
        return new self($row, $column, config('filament-jspreadsheet.error_color'));
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return array_filter([
            'row' => $this->row,
            'column' => $this->column,
            'background' => $this->background,
            'color' => $this->color,
        ], fn ($value) => $value !== null);
    }
}
