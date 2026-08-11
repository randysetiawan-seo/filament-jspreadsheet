<?php

/**
 * Column serialisation, cell styles and RowSynchronizer row handling.
 * Needs no database and no booted framework.
 *
 *   php verification/verify-units.php
 */

require __DIR__.'/bootstrap.php';

use RandySetiawan\FilamentJspreadsheet\Columns\CalendarColumn;
use RandySetiawan\FilamentJspreadsheet\Columns\CheckboxColumn;
use RandySetiawan\FilamentJspreadsheet\Columns\DropdownColumn;
use RandySetiawan\FilamentJspreadsheet\Columns\NumericColumn;
use RandySetiawan\FilamentJspreadsheet\Columns\TextColumn;
use RandySetiawan\FilamentJspreadsheet\RowSync\GridValidationException;
use RandySetiawan\FilamentJspreadsheet\RowSync\RowSynchronizer;
use RandySetiawan\FilamentJspreadsheet\Support\CellStyle;

echo "Columns\n";

check(
    'text column defaults (title derived from key, no noise keys)',
    TextColumn::make('anchor_url')->toArray(),
    ['key' => 'anchor_url', 'title' => 'Anchor Url', 'type' => 'text'],
);

check(
    'text column with every shared option',
    TextColumn::make('notes')->label('Notes')->width(180)->readOnly()->align('center')->wordWrap()->toArray(),
    ['key' => 'notes', 'title' => 'Notes', 'type' => 'text', 'width' => 180, 'readOnly' => true, 'align' => 'center', 'wordWrap' => true],
);

check(
    'numeric decimals() builds a mask',
    NumericColumn::make('price')->decimals(2)->toArray()['mask'],
    '0.00',
);

check(
    'dropdown list options',
    DropdownColumn::make('status')->options(['pending', 'success'])->toArray()['source'],
    ['pending', 'success'],
);

check(
    'dropdown associative options become id/name pairs',
    DropdownColumn::make('status')->options(['p' => 'Pending', 's' => 'Success'])->toArray()['source'],
    [['id' => 'p', 'name' => 'Pending'], ['id' => 's', 'name' => 'Success']],
);

// Regression: type options must not be clobbered by the shared 'extra' key.
check(
    'dropdown flags survive into extra',
    DropdownColumn::make('tags')->options(['a'])->multiple()->autocomplete()->toArray()['extra'],
    ['multiple' => true, 'autocomplete' => true],
);

check(
    'extraOptions() merges with type flags',
    DropdownColumn::make('tags')->options(['a'])->multiple()->extraOptions(['filter' => true])->toArray()['extra'],
    ['multiple' => true, 'filter' => true],
);

check(
    'calendar default format',
    CalendarColumn::make('schedule_date')->toArray()['options'],
    ['format' => 'YYYY-MM-DD'],
);

check(
    'withTime() upgrades the default format',
    CalendarColumn::make('at')->withTime()->toArray()['options'],
    ['format' => 'YYYY-MM-DD HH24:MI', 'time' => true],
);

check(
    'withTime() respects an explicit format',
    CalendarColumn::make('at')->format('DD/MM/YYYY')->withTime()->toArray()['options']['format'],
    'DD/MM/YYYY',
);

check(
    'highlight is a flag, not a colour (so it can follow the theme)',
    CheckboxColumn::make('done')->highlight()->toArray()['highlight'],
    true,
);

check(
    'colors() accepts a plain hex map',
    DropdownColumn::make('status')->colors(['failed' => '#dc2626'])->toArray()['valueColors'],
    ['failed' => ['background' => '#dc2626', 'color' => null]],
);

check(
    'colors() accepts an explicit text colour',
    DropdownColumn::make('status')->colors(['ok' => ['background' => '#16a34a', 'color' => '#000000']])->toArray()['valueColors'],
    ['ok' => ['background' => '#16a34a', 'color' => '#000000']],
);

check(
    'background() leaves the text colour to the browser',
    TextColumn::make('x')->background('#fef08a')->toArray(),
    ['key' => 'x', 'title' => 'X', 'type' => 'text', 'background' => '#fef08a'],
);

echo "\nCellStyle / GridValidationException\n";

check(
    'cell style drops empty fields',
    CellStyle::make(2, 'domain', '#facc15')->toArray(),
    ['row' => 2, 'column' => 'domain', 'background' => '#facc15'],
);

$exception = new GridValidationException([
    ['row' => 0, 'column' => 'domain', 'message' => 'Required.'],
    ['row' => 3, 'column' => 'domain', 'message' => 'Invalid.'],
    ['row' => 3, 'column' => 'niche', 'message' => 'Invalid.'],
]);

check(
    'errors convert to styles',
    $exception->toStyles('#dc2626'),
    [
        ['row' => 0, 'column' => 'domain', 'background' => '#dc2626'],
        ['row' => 3, 'column' => 'domain', 'background' => '#dc2626'],
        ['row' => 3, 'column' => 'niche', 'background' => '#dc2626'],
    ],
);

check(
    'messages group by row',
    $exception->messages(),
    [0 => ['domain' => 'Required.'], 3 => ['domain' => 'Invalid.', 'niche' => 'Invalid.']],
);

echo "\nRowSynchronizer (row handling; the database write is not covered here)\n";

/** Reach the protected preparation pipeline without needing a relation. */
function prepare(RowSynchronizer $synchronizer, array $rows): array
{
    $method = new ReflectionMethod($synchronizer, 'prepare');
    $method->setAccessible(true);

    return $method->invoke($synchronizer, $rows);
}

$synchronizer = (new ReflectionClass(RowSynchronizer::class))->newInstanceWithoutConstructor();
$synchronizer->fillable(['no', 'domain', 'qty', 'schedule_date', 'active'])
    ->cast(['qty' => 'int', 'schedule_date' => 'date', 'active' => 'bool'])
    ->reindex('no');

$prepared = prepare($synchronizer, [
    ['id' => 7, 'no' => 99, 'domain' => 'a.com', 'qty' => '3', 'schedule_date' => '2026-01-05', 'active' => '1'],
    ['id' => '', 'no' => '', 'domain' => '', 'qty' => '', 'schedule_date' => '', 'active' => ''],   // blank -> skipped
    ['id' => null, 'no' => 1, 'domain' => 'b.com', 'qty' => '', 'schedule_date' => '', 'active' => ''],
    ['secret' => 'nope', 'domain' => 'c.com'],                                                       // unfillable key dropped
]);

check('blank rows are skipped', count($prepared), 3);
check('original grid index is preserved for error mapping', array_column($prepared, 'index'), [0, 2, 3]);
check('existing key is kept', $prepared[0]['key'], 7);
check('empty key becomes null (a new record)', $prepared[1]['key'], null);
check('int cast', $prepared[0]['attributes']['qty'], 3);
check('bool cast', $prepared[0]['attributes']['active'], true);
check('date cast', $prepared[0]['attributes']['schedule_date'], '2026-01-05');
check('empty value casts to null', $prepared[1]['attributes']['qty'], null);
check('empty bool casts to false', $prepared[1]['attributes']['active'], false);
check('reindex overwrites the submitted sequence', array_column(array_column($prepared, 'attributes'), 'no'), [1, 2, 3]);
check('keys outside fillable are dropped', array_key_exists('secret', $prepared[2]['attributes']), false);

$noSkip = (new ReflectionClass(RowSynchronizer::class))->newInstanceWithoutConstructor();
$noSkip->fillable(['domain'])->skipEmptyRows(false);
check('skipEmptyRows(false) keeps blanks', count(prepare($noSkip, [['domain' => ''], ['domain' => 'a']])), 2);

$closureCast = (new ReflectionClass(RowSynchronizer::class))->newInstanceWithoutConstructor();
$closureCast->fillable(['domain'])->cast(['domain' => fn ($v) => strtolower((string) $v)]);
check('closure casts run', prepare($closureCast, [['domain' => 'EXAMPLE.COM']])[0]['attributes']['domain'], 'example.com');

report();
