{{--
    The grid itself.

    Usable on its own, outside any form — see the "Outside a form" section of
    the README:

        <x-filament-jspreadsheet::grid :config="$this->getGridConfig()" />

    `wire:ignore` keeps Livewire out of the grid's DOM: the component writes
    rows back into the Livewire property itself, without a re-render.
    `x-load` defers downloading the jSpreadsheet bundle until a page actually
    renders a grid.
--}}
@props(['config'])

<div
    {{ $attributes->class(['fj-grid']) }}
    wire:ignore
    wire:key="fj-grid-{{ md5($config['id'] ?? 'grid') }}"
    x-load
    x-load-src="{{ \Filament\Support\Facades\FilamentAsset::getAlpineComponentSrc('grid', 'randysetiawan/filament-jspreadsheet') }}"
    x-data="jspreadsheetGrid(@js($config))"
    x-on:filament-jspreadsheet-saved.window="onSaved($event.detail)"
    x-on:filament-jspreadsheet-styles.window="onStyles($event.detail)"
    x-on:filament-jspreadsheet-clear-styles.window="onClearStyles($event.detail)"
    x-on:filament-jspreadsheet-refresh.window="onRefresh($event.detail)"
>
    <div x-ref="grid"></div>
</div>
