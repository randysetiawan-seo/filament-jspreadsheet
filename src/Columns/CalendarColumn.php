<?php

namespace RandySetiawan\FilamentJspreadsheet\Columns;

/** A date (or date-time) cell rendered with the jSuites calendar picker. */
class CalendarColumn extends Column
{
    protected string $format = 'YYYY-MM-DD';

    protected bool $time = false;

    public function getType(): string
    {
        return 'calendar';
    }

    /**
     * A jSuites date format — note this is NOT the PHP date syntax.
     * Common values: 'YYYY-MM-DD', 'DD/MM/YYYY', 'YYYY-MM-DD HH24:MI'.
     */
    public function format(string $format): static
    {
        $this->format = $format;

        return $this;
    }

    /** Include a time picker. Switches the default format to include hours and minutes. */
    public function withTime(bool $condition = true): static
    {
        $this->time = $condition;

        if ($condition && $this->format === 'YYYY-MM-DD') {
            $this->format = 'YYYY-MM-DD HH24:MI';
        }

        return $this;
    }

    protected function typeOptions(): array
    {
        return [
            'options' => array_filter([
                'format' => $this->format,
                'time' => $this->time,
            ], fn ($value) => $value !== false),
        ];
    }
}
