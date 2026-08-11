<?php

namespace RandySetiawan\FilamentJspreadsheet\Columns;

/** A numeric cell, optionally formatted with a jSuites mask. */
class NumericColumn extends Column
{
    protected ?string $mask = null;

    public function getType(): string
    {
        return 'numeric';
    }

    /**
     * A jSuites number mask, e.g. '#.##0,00' or '0.00'.
     * Masks control display only — the stored value stays numeric.
     */
    public function mask(string $mask): static
    {
        $this->mask = $mask;

        return $this;
    }

    /** Shorthand for a fixed number of decimal places. */
    public function decimals(int $places): static
    {
        return $this->mask($places > 0 ? '0.'.str_repeat('0', $places) : '0');
    }

    protected function typeOptions(): array
    {
        return ['mask' => $this->mask];
    }
}
