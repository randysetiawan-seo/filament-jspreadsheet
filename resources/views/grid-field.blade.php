<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
>
    <x-filament-jspreadsheet::grid :config="$getGridConfig()" />
</x-dynamic-component>
