<?php

namespace RandySetiawan\FilamentJspreadsheet\Columns;

/**
 * A column that round-trips a value without showing it.
 *
 * You do not need this for the primary key — the field adds its own hidden key
 * column automatically (see JSpreadsheet::rowIdKey()). Use it for other values
 * that must survive a save, such as a foreign key.
 */
class HiddenColumn extends Column
{
    public function getType(): string
    {
        return 'hidden';
    }
}
