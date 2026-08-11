<?php

namespace RandySetiawan\FilamentJspreadsheet\Columns;

/** A select cell backed by a fixed list of options. */
class DropdownColumn extends Column
{
    /** @var array<int, string|array{id: string, name: string}> */
    protected array $source = [];

    protected bool $multiple = false;

    protected bool $autocomplete = false;

    public function getType(): string
    {
        return 'dropdown';
    }

    /**
     * A plain list stores and displays the same value:
     *     ->options(['pending', 'success'])
     *
     * An associative array stores the key and displays the label:
     *     ->options(['p' => 'Pending', 's' => 'Success'])
     *
     * @param  array<array-key, string>  $options
     */
    public function options(array $options): static
    {
        $this->source = array_is_list($options)
            ? array_values($options)
            : collect($options)->map(fn ($name, $id) => ['id' => (string) $id, 'name' => (string) $name])->values()->all();

        return $this;
    }

    /** Allow more than one value per cell. The cell value becomes a semicolon-separated list. */
    public function multiple(bool $condition = true): static
    {
        $this->multiple = $condition;

        return $this;
    }

    /** Show a search box in the dropdown — worth enabling past ~15 options. */
    public function autocomplete(bool $condition = true): static
    {
        $this->autocomplete = $condition;

        return $this;
    }

    protected function typeOptions(): array
    {
        return [
            'source' => $this->source ?: null,
            'extra' => array_filter([
                'multiple' => $this->multiple,
                'autocomplete' => $this->autocomplete,
                ...$this->extra,
            ], fn ($value) => $value !== false && $value !== null),
        ];
    }
}
