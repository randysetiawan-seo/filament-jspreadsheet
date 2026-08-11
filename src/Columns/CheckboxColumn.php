<?php

namespace RandySetiawan\FilamentJspreadsheet\Columns;

/** A boolean cell rendered as a checkbox. Values arrive as true/false. */
class CheckboxColumn extends Column
{
    public function getType(): string
    {
        return 'checkbox';
    }
}
