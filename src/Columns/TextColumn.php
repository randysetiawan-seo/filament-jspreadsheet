<?php

namespace RandySetiawan\FilamentJspreadsheet\Columns;

/** A free-text cell. The default column type. */
class TextColumn extends Column
{
    public function getType(): string
    {
        return 'text';
    }
}
