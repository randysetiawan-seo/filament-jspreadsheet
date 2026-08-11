<?php

namespace RandySetiawan\FilamentJspreadsheet\Concerns;

use Illuminate\Contracts\Support\Arrayable;
use RandySetiawan\FilamentJspreadsheet\RowSync\GridValidationException;

/**
 * Server-to-grid messaging for Livewire components (Filament pages, resource
 * pages, custom components) that render a grid.
 *
 * Every method takes an optional $grid: the grid's `id`, which is its state
 * path (e.g. 'data.rows' in a form, or 'rows' for a page property). Leave it
 * out to address every grid on the page.
 */
trait InteractsWithJSpreadsheet
{
    /**
     * Paint cells from the server.
     *
     * @param  array<int, Arrayable|array<string, mixed>>  $styles  [['row' => 0, 'column' => 'domain', 'background' => '#dc2626'], …]
     * @param  bool  $merge  Add to the styles already showing instead of replacing them.
     */
    public function dispatchGridStyles(array $styles, ?string $grid = null, bool $merge = false): void
    {
        $this->dispatch(
            'filament-jspreadsheet-styles',
            styles: array_map(
                fn ($style): array => $style instanceof Arrayable ? $style->toArray() : $style,
                array_values($styles),
            ),
            grid: $grid,
            merge: $merge,
        );
    }

    /** Highlight every cell a RowSynchronizer rejected. */
    public function dispatchGridErrors(GridValidationException $exception, ?string $grid = null): void
    {
        $this->dispatchGridStyles($exception->toStyles(), $grid);
    }

    public function clearGridStyles(?string $grid = null): void
    {
        $this->dispatch('filament-jspreadsheet-clear-styles', grid: $grid);
    }

    /** Tell the grid the save succeeded: clears its draft and any error styling. */
    public function markGridSaved(?string $grid = null): void
    {
        $this->dispatch('filament-jspreadsheet-saved', grid: $grid);
    }

    /** Reload the grid from the Livewire property after the server changed it. */
    public function refreshGrid(?string $grid = null): void
    {
        $this->dispatch('filament-jspreadsheet-refresh', grid: $grid);
    }
}
