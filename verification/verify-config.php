<?php

/**
 * GridConfig and the JSpreadsheet field, against a real booted Laravel
 * container so the config defaults and translation lookups run for real.
 *
 * Run from inside a Laravel application that has Filament installed:
 *
 *   php verification/verify-config.php
 */

require __DIR__.'/bootstrap.php';

use Illuminate\Database\Eloquent\Model;
use RandySetiawan\FilamentJspreadsheet\Columns\DropdownColumn;
use RandySetiawan\FilamentJspreadsheet\Columns\TextColumn;
use RandySetiawan\FilamentJspreadsheet\Forms\Components\JSpreadsheet;
use RandySetiawan\FilamentJspreadsheet\Support\GridConfig;

/** @var string $appBasePath set by bootstrap.php */
if (! file_exists($appBasePath.'/bootstrap/app.php')) {
    fwrite(STDERR, "No Laravel application found at {$appBasePath}. Run this from inside an app that requires the package.\n");

    exit(1);
}

$app = require $appBasePath.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Stand in for the service provider, so the scripts work whether or not the
// package is actually registered in the host application.
config()->set('filament-jspreadsheet', require __DIR__.'/../config/filament-jspreadsheet.php');
app('translator')->addNamespace('filament-jspreadsheet', __DIR__.'/../resources/lang');

echo "GridConfig defaults (from config/filament-jspreadsheet.php)\n";

$config = GridConfig::make('rows')->columns([TextColumn::make('domain')])->toArray();

check('id defaults to the state path', $config['id'], 'rows');
check('state path', $config['statePath'], 'rows');
check('row id key default', $config['rowIdKey'], 'id');
check('min rows default', $config['minRows'], 5);
check('insert row default', $config['allowInsertRow'], true);
check('delete row default', $config['allowDeleteRow'], true);
check('context menu default', $config['contextMenu'], true);
check('default column width', $config['defaultColumnWidth'], 120);
check('error colour', $config['errorColor'], '#dc2626');
check('draft off unless asked for', $config['draft'], null);
check('columns are serialised', $config['columns'], [['key' => 'domain', 'title' => 'Domain', 'type' => 'text']]);

echo "\nGridConfig overrides\n";

$config = GridConfig::make('data.items', 'items-grid')
    ->columns([TextColumn::make('a'), DropdownColumn::make('b')->options(['x'])])
    ->rowIdKey(null)
    ->minRows(20)
    ->allowInsertRow(false)
    ->contextMenu(false)
    ->columnSorting()
    ->search()
    ->pagination(50)
    ->freezeColumns(2)
    ->height('420px')
    ->defaultColumnWidth(90)
    ->readOnly()
    ->toArray();

check('explicit id wins', $config['id'], 'items-grid');
check('rowIdKey(null) is honoured, not overwritten by the default', $config['rowIdKey'], null);
check('minRows override', $config['minRows'], 20);
check('allowInsertRow(false) override', $config['allowInsertRow'], false);
check('contextMenu(false) override', $config['contextMenu'], false);
check('columnSorting', $config['columnSorting'], true);
check('search', $config['search'], true);
check('pagination', $config['pagination'], 50);
check('freezeColumns', $config['freezeColumns'], 2);
check('height', $config['height'], '420px');
check('defaultColumnWidth override', $config['defaultColumnWidth'], 90);
check('readOnly', $config['readOnly'], true);
check('column count', count($config['columns']), 2);

echo "\nDraft\n";

$draft = GridConfig::make('rows')->draft()->toArray()['draft'];

check('default key combines prefix and state path', $draft['key'], 'filament-jspreadsheet:rows');
check('ttl default', $draft['ttlHours'], 72);
check('redact defaults to empty', $draft['redact'], []);
check('confirm message resolves from the en lang file', $draft['confirmMessage'], 'An unsaved draft of this sheet was found. Restore it?');

$draft = GridConfig::make('rows')->draft(key: 'sheet:9', redact: ['app_password'], ttlHours: 1)->toArray()['draft'];

check('custom key', $draft['key'], 'sheet:9');
check('redact list', $draft['redact'], ['app_password']);
check('custom ttl', $draft['ttlHours'], 1);

app()->setLocale('id');
check(
    'confirm message follows the app locale',
    GridConfig::make('rows')->draft()->toArray()['draft']['confirmMessage'],
    'Ditemukan draft yang belum tersimpan. Pulihkan?',
);
app()->setLocale('en');

check('withoutDraft() clears it', GridConfig::make('rows')->draft()->withoutDraft()->toArray()['draft'], null);

echo "\nJSpreadsheet field\n";

// Filament\Schemas\Components\Component declares columns(array|int|Closure|null $columns = 2)
// through the HasColumns trait. A narrower override in this subclass would be a
// fatal error at class-declaration time, so loading the class IS the assertion.
check('class loads without a signature clash', class_exists(JSpreadsheet::class), true);

$reflection = new ReflectionMethod(JSpreadsheet::class, 'columns');
check('columns() keeps the inherited signature', (string) $reflection->getParameters()[0]->getType(), 'Closure|array|int|null');

$field = JSpreadsheet::make('rows')
    ->columns([TextColumn::make('domain')->width(160), DropdownColumn::make('status')->options(['a', 'b'])]);

check('columns() stores grid columns', count($field->getGridColumns()), 2);
check('gridColumns() alias works', count($field->gridColumns([TextColumn::make('x')])->getGridColumns()), 1);
check('columns(int) is discarded, not stored as a column', $field->columns(4)->getGridColumns(), []);

/**
 * A field only learns its state path from its schema container, so stand in for
 * the container rather than booting a whole Livewire page.
 */
class VerificationGrid extends JSpreadsheet
{
    public function getStatePath(bool $isAbsolute = true): ?string
    {
        return 'data.rows';
    }

    public function getRecord(bool $withContainerRecord = true): Model | array | null
    {
        return null;
    }

    public function isDisabled(): bool
    {
        return false;
    }
}

$fieldConfig = VerificationGrid::make('rows')
    ->columns([TextColumn::make('domain')])
    ->minRows(3)
    ->freezeColumns(1)
    ->draft()
    ->draftRedact(['app_password'])
    ->draftKey('sheet:1')
    ->getGridConfig();

check('field config carries the state path', $fieldConfig['statePath'], 'data.rows');
check('field options reach the config', $fieldConfig['minRows'], 3);
check('field freezeColumns', $fieldConfig['freezeColumns'], 1);
check('field draft key override', $fieldConfig['draft']['key'], 'sheet:1');
check('field draft redaction', $fieldConfig['draft']['redact'], ['app_password']);
check('field columns serialised', $fieldConfig['columns'][0]['key'], 'domain');
check('field is not read-only by default', $fieldConfig['readOnly'], false);

report();
