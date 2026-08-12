# Filament jSpreadsheet

A spreadsheet grid field for [Filament v5](https://filamentphp.com), built on
[jSpreadsheet CE](https://bossanova.uk/jspreadsheet/v4/). Paste a hundred rows from Excel, edit
them in a real grid, save them to a relation in one round trip.

```php
JSpreadsheet::make('rows')
    ->columns([
        TextColumn::make('domain')->width(200),
        DropdownColumn::make('status')
            ->options(['pending', 'success', 'failed'])
            ->colors(['pending' => '#f59e0b', 'success' => '#16a34a', 'failed' => '#dc2626']),
        CalendarColumn::make('schedule_date'),
        NumericColumn::make('attempt')->readOnly()->highlight(),
    ])
    ->draft()
```

## Contents

- [Features](#features) · [Requirements](#requirements) · [Installation](#installation)
- [Quick start](#quick-start) · [Columns](#columns) · [Field options](#field-options)
- [Configuration](#configuration) · [Cell coloring](#cell-coloring) · [Draft autosave](#draft-autosave)
- [Saving rows](#saving-rows) · [Outside a form](#outside-a-form) · [Events](#events)
- [Theming](#theming) · [Building from source](#building-from-source)
- [Verification status](#verification-status) · [Troubleshooting](#troubleshooting)

## Features

- **A real grid.** Copy/paste from Excel, fill-drag, undo/redo, right-click insert and delete,
  keyboard navigation — all of jSpreadsheet CE, wired into a Filament field.
- **No round trip per keystroke.** The grid lives inside `wire:ignore` and writes back to the
  Livewire property directly, so typing never hits the server.
- **Contrast-aware cell coloring.** Give a cell a background and the text colour is derived from
  it, so the value stays readable on any colour, in light and dark mode.
- **Row synchronizer.** Diff-persist rows to a `hasMany` relation: create, update-in-place,
  delete-missing, in one transaction, with per-cell validation errors highlighted where the user
  typed them.
- **Draft autosave.** Mirror the grid to `localStorage` on every change, with a redaction list so
  secrets never reach disk.
- **Dark mode included** — for the grid, the in-cell editors, and the dropdown and calendar popups.
- **No npm.** The assets ship pre-built.

## Requirements

| | |
| --- | --- |
| PHP | 8.2+ |
| Laravel | 11, 12 or 13 |
| Filament | v5 |

## Installation

This package is **not on Packagist**, so point Composer at the repository first:

```json
{
    "repositories": [
        { "type": "vcs", "url": "https://github.com/randysetiawan-seo/filament-jspreadsheet" }
    ]
}
```

```bash
composer require randysetiawan/filament-jspreadsheet:^1.0
php artisan filament:assets
```

That is the whole install. The package is auto-discovered — **there is no `->plugin()` call to add
to your panel**, no Vite entry, and no npm dependency. `filament:assets` copies the pre-built
bundle into `public/js/` and `public/css/`.

> Re-run `php artisan filament:assets` after every `composer update`, exactly as you would for
> Filament itself. Adding it to your `post-update-cmd` scripts is the usual way to not forget.

Note that the Composer package name (`randysetiawan/…`) and the GitHub account
(`randysetiawan-seo`) differ. That is fine: Composer reads the name out of the repository's own
`composer.json`, so the `require` line above is correct whatever the URL is.

### Updating

```bash
composer update randysetiawan/filament-jspreadsheet
php artisan filament:assets
```

Releases are tagged `vX.Y.Z`. `^1.0` picks up new 1.x tags and stops before 2.0.

### Installing from a local path

While developing the package, or to vendor it into a single project, point Composer at the
directory instead:

```json
{
    "repositories": [
        { "type": "path", "url": "packages/filament-jspreadsheet", "options": { "symlink": true } }
    ],
    "require": {
        "randysetiawan/filament-jspreadsheet": "*"
    }
}
```

```bash
composer update randysetiawan/filament-jspreadsheet
php artisan filament:assets
```

With `symlink: true`, edits to the package take effect immediately — no reinstall.

### Publishing (all optional)

```bash
php artisan vendor:publish --tag=filament-jspreadsheet-config          # config/filament-jspreadsheet.php
php artisan vendor:publish --tag=filament-jspreadsheet-views           # resources/views/vendor/filament-jspreadsheet
php artisan vendor:publish --tag=filament-jspreadsheet-translations    # lang/vendor/filament-jspreadsheet
```

## Quick start

```php
use Filament\Schemas\Schema;
use RandySetiawan\FilamentJspreadsheet\Columns\CalendarColumn;
use RandySetiawan\FilamentJspreadsheet\Columns\DropdownColumn;
use RandySetiawan\FilamentJspreadsheet\Columns\NumericColumn;
use RandySetiawan\FilamentJspreadsheet\Columns\TextColumn;
use RandySetiawan\FilamentJspreadsheet\Forms\Components\JSpreadsheet;

public static function configure(Schema $schema): Schema
{
    return $schema->components([
        JSpreadsheet::make('rows')
            ->label('Backlinks')
            ->columns([
                TextColumn::make('domain')->width(200),
                TextColumn::make('anchor_url')->label('Anchor URL')->width(240),
                NumericColumn::make('quantity')->width(80),
                CalendarColumn::make('schedule_date'),
                DropdownColumn::make('status')->options(['pending', 'success', 'failed']),
            ])
            ->minRows(10)
            ->columnSpanFull(),
    ]);
}
```

### The state shape

The field's state is a **list of row arrays**, keyed by column key:

```php
[
    ['id' => 3, 'domain' => 'example.com', 'quantity' => 2, 'status' => 'pending'],
    ['domain' => 'new-site.com', 'quantity' => 1, 'status' => 'pending'],   // no id: a new row
]
```

Rows loaded from the database carry their primary key under `id` (see
[`rowIdKey()`](#field-options)). The key travels in a hidden trailing column, so it stays attached
to its row through inserts, deletes and drags — which is what makes update-in-place saving
possible. New rows simply have no key.

Load and save it like any other array property. To persist it to a relation, see
[Saving rows](#saving-rows).

## Columns

All column classes live in `RandySetiawan\FilamentJspreadsheet\Columns`.

| Class | Cell |
| --- | --- |
| `TextColumn` | Free text. The default. |
| `NumericColumn` | Numbers, optionally masked. |
| `DropdownColumn` | A select backed by a fixed option list. |
| `CalendarColumn` | A date (or date-time) picker. |
| `CheckboxColumn` | A boolean checkbox. |
| `HiddenColumn` | Round-trips a value without showing it. |

### Shared methods

Every column supports:

| Method | Effect |
| --- | --- |
| `label(string)` / `title(string)` | Header text. Defaults to the key as a headline (`anchor_url` → "Anchor Url"). |
| `width(int)` | Width in pixels. Falls back to the configured default. |
| `readOnly()` | The user cannot edit the column. |
| `align('left'\|'center'\|'right')` | Cell alignment. |
| `wordWrap()` | Wrap long values instead of clipping them. |
| `highlight()` | Shade the column with the theme-aware highlight colour. |
| `background(string $hex, ?string $color = null)` | Paint the column an explicit colour. |
| `colors(array)` | Colour cells by value — see [Cell coloring](#cell-coloring). |
| `extraOptions(array)` | Merge raw jSpreadsheet column options for anything not wrapped here. |

`highlight()` versus `background()`: `highlight()` applies a CSS class, so it changes with the
theme — use it to mark system-managed or read-mostly columns. `background()` sets an explicit
colour that stays the same in both themes.

### Type-specific methods

```php
NumericColumn::make('price')->decimals(2);        // display mask, value stays numeric
NumericColumn::make('price')->mask('#.##0,00');   // any jSuites mask

DropdownColumn::make('status')->options(['pending', 'success']);          // value == label
DropdownColumn::make('status')->options(['p' => 'Pending', 's' => 'Sent']); // stores the key
DropdownColumn::make('tags')->options([...])->multiple();                  // semicolon-separated
DropdownColumn::make('country')->options([...])->autocomplete();           // search box; worth it past ~15 options

CalendarColumn::make('due')->format('DD/MM/YYYY');   // jSuites format, NOT PHP's
CalendarColumn::make('due_at')->withTime();          // becomes 'YYYY-MM-DD HH24:MI'
```

> `format()` takes a **jSuites** format string (`YYYY-MM-DD`, `DD/MM/YYYY`, `HH24:MI`), not a PHP
> `date()` format. `Y-m-d` will not work.

## Field options

| Method | Default | Effect |
| --- | --- | --- |
| `columns(array\|Closure)` | `[]` | The grid columns, in display order. |
| `gridColumns(array\|Closure)` | — | Explicit alias of `columns()`. |
| `rowIdKey(?string)` | `'id'` | Row key holding the primary key. `null` for grids not backed by records. |
| `minRows(int)` | `5` | Rows rendered at minimum, padded with blanks. |
| `allowInsertRow(bool)` | `true` | Let the user add rows. |
| `allowDeleteRow(bool)` | `true` | Let the user delete rows. |
| `contextMenu(bool)` | `true` | Right-click menu. |
| `columnSorting(bool)` | `false` | Sort by clicking a header. Off because sorting reorders the state. |
| `search(bool)` | `false` | jSpreadsheet's own search box. |
| `pagination(?int)` | `null` | Paginate at N rows per page. |
| `freezeColumns(?int)` | `null` | Keep the first N columns visible while scrolling. |
| `height(?string)` | `null` | Fix the height and scroll inside it, e.g. `'420px'`. |
| `defaultColumnWidth(?int)` | `120` | Width for columns without `width()`. |
| `draft(bool)` | `false` | Autosave to `localStorage` — see [Draft autosave](#draft-autosave). |
| `draftKey(?string)` | derived | Override the storage key. |
| `draftRedact(array)` | `[]` | Column keys stripped before writing a draft. |
| `draftTtlHours(?int)` | `72` | Discard drafts older than this. |

Every option also accepts a closure, evaluated with Filament's usual injections.

Disabling the field (`->disabled()`) makes the whole grid read-only, including insert and delete.

> **`columns()` replaces the inherited layout method.** Every Filament schema component inherits a
> `columns()` that lays *child components* out in a grid. A spreadsheet field has no children, so
> this package reuses the name for the grid's columns. Use `gridColumns()` if you would rather be
> explicit.

## Configuration

`config/filament-jspreadsheet.php` sets the defaults for every grid. Anything set on the field
wins over the config.

```php
return [
    'grid' => [
        'min_rows' => 5,
        'row_id_key' => 'id',
        'allow_insert_row' => true,
        'allow_delete_row' => true,
        'context_menu' => true,
        'default_column_width' => 120,
    ],

    'draft' => [
        'enabled' => false,                       // turn drafts on everywhere
        'key_prefix' => 'filament-jspreadsheet',  // localStorage key prefix
        'ttl_hours' => 72,                        // null keeps drafts forever
        'redact' => [],                           // column keys never written to disk
    ],

    'error_color' => '#dc2626',                   // background for server-rejected cells
];
```

**Precedence**, highest first:

1. The field method (`->minRows(20)`)
2. `config/filament-jspreadsheet.php`
3. The package default

## Cell coloring

Wherever you set a background, **the text colour is computed from it** using the WCAG relative
luminance formula: whichever of white or near-black gives the higher contrast ratio wins. You
never have to think about whether the value will still be readable — including in dark mode, and
including colours you pass in at runtime. Pass an explicit colour to override this.

### By value

```php
DropdownColumn::make('status')
    ->options(['pending', 'success', 'failed'])
    ->colors([
        'pending' => '#f59e0b',
        'success' => '#16a34a',
        'failed'  => ['background' => '#dc2626', 'color' => '#ffffff'],  // explicit override
    ]);
```

Re-applied automatically after every edit, insert, delete and paste.

### By column

```php
NumericColumn::make('attempt')->readOnly()->highlight();   // theme-aware shade
TextColumn::make('reason')->background('#fef08a');         // explicit colour
```

### At runtime, from the server

Add the trait to the Livewire component (a Filament page, resource page, or your own component):

```php
use RandySetiawan\FilamentJspreadsheet\Concerns\InteractsWithJSpreadsheet;
use RandySetiawan\FilamentJspreadsheet\Support\CellStyle;

class EditSheet extends Page
{
    use InteractsWithJSpreadsheet;

    public function flagDuplicates(): void
    {
        $this->dispatchGridStyles([
            CellStyle::make(row: 2, column: 'domain', background: '#facc15'),
            CellStyle::make(row: 5, column: 'domain', background: '#facc15'),
        ]);
    }
}
```

| Method | Effect |
| --- | --- |
| `dispatchGridStyles(array $styles, ?string $grid = null, bool $merge = false)` | Paint cells. `merge: true` adds to what is already showing. |
| `dispatchGridErrors(GridValidationException $e, ?string $grid = null)` | Highlight every rejected cell in the error colour. |
| `clearGridStyles(?string $grid = null)` | Remove all runtime styling. |
| `markGridSaved(?string $grid = null)` | Save succeeded: clears the draft and any error styling. |
| `refreshGrid(?string $grid = null)` | Reload the grid from the Livewire property. |

`$grid` is the grid's id — its state path (`'data.rows'` in a form, `'rows'` for a page property).
Omit it to address every grid on the page. `row` is the 0-based row index as the user sees it.

Runtime styles survive re-renders until cleared, and are layered on top of column colours.

## Draft autosave

```php
JSpreadsheet::make('rows')
    ->draft()
    ->draftRedact(['app_password'])
    ->draftTtlHours(24)
```

Every change is mirrored to `localStorage`. On the next visit, if a draft newer than the TTL
exists, the user is asked whether to restore it. After a successful save, call `markGridSaved()`
to clear it.

**Redaction matters.** A draft outlives the session — it survives logout and expiry. Anything
secret (passwords, tokens, keys) belongs in `draftRedact()`, or set `draft.redact` in the config to
apply it everywhere. Redacted columns come back **empty** when a draft is restored, which is the
point: the user re-enters them.

The default storage key is `{prefix}:{state path}:{record key}`. The record key is included
because the state path is identical for every record on a resource page — without it, editing
record 2 would offer you record 1's draft. Override with `draftKey()` when you need something else.

## Saving rows

`RowSynchronizer` diffs the submitted rows against what is stored:

- a row carrying a primary key **updates** that record, writing only what changed
- a row without one **creates** a record
- a stored record no longer in the grid is **deleted**

Everything runs in one transaction, so a validation failure leaves the database untouched.

```php
use RandySetiawan\FilamentJspreadsheet\Concerns\InteractsWithJSpreadsheet;
use RandySetiawan\FilamentJspreadsheet\RowSync\GridValidationException;
use RandySetiawan\FilamentJspreadsheet\RowSync\RowSynchronizer;

class EditSheet extends Page
{
    use InteractsWithJSpreadsheet;

    public array $rows = [];

    public function save(): void
    {
        try {
            $result = RowSynchronizer::make($this->order->items())
                ->fillable(['no', 'domain', 'anchor_url', 'quantity', 'schedule_date'])
                ->cast(['quantity' => 'int', 'schedule_date' => 'date'])
                ->reindex('no')
                ->validate(fn (array $row) => array_filter([
                    'domain' => filled($row['domain']) ? null : 'Domain is required.',
                    'quantity' => $row['quantity'] > 0 ? null : 'Must be at least 1.',
                ]))
                ->sync($this->rows);
        } catch (GridValidationException $e) {
            $this->dispatchGridErrors($e);          // the bad cells turn red, in place
            Notification::make()->danger()->title('Some rows are invalid')->send();

            return;
        }

        $this->markGridSaved();                     // clears the draft and the error styling
        Notification::make()->success()
            ->title("Saved: {$result->created} added, {$result->updated} updated, {$result->deleted} removed")
            ->send();
    }
}
```

### Methods

| Method | Effect |
| --- | --- |
| `make(HasOneOrMany $relation)` | The relation to sync into — `hasMany`, `morphMany`. |
| `keyedBy(string)` | Row key holding the primary key. Default `'id'`; must match the field's `rowIdKey()`. |
| `fillable(array)` | The only row keys that may be written. Everything else is ignored. |
| `cast(array)` | `'int'`, `'float'`, `'bool'`, `'string'`, `'date'`, `'datetime'`, or a closure. Blank values become `null` (or `false` for `bool`). |
| `reindex(?string)` | Recompute a 1-based sequence column from the row's position. |
| `validate(?Closure)` | `fn (array $attributes, int $rowIndex): array` returning `column => message`. |
| `beforeSave(?Closure)` | `fn (Model $model, array $attributes, int $rowIndex)` — runs for every create and update. |
| `deleteMissing(bool)` | Delete records the grid no longer contains. On by default. |
| `skipEmptyRows(bool)` | Ignore rows where every fillable value is blank. On by default — this is what discards the grid's trailing empty rows. |

Two things worth knowing:

- **`fillable()` is not the model's `$fillable`.** It filters the submitted row; the model's own
  mass-assignment rules still apply afterwards. If a column silently fails to save, check the
  model's `$fillable`/`$guarded`, or write it in `beforeSave()`.
- **Validation error rows are grid indices**, counted before blank rows are dropped, so the
  highlight lands on the row the user actually typed in.

## Outside a form

The grid does not need a form. Build a config and render the Blade component:

```php
use RandySetiawan\FilamentJspreadsheet\Support\GridConfig;

class BacklinkSheet extends Page
{
    use InteractsWithJSpreadsheet;

    public array $rows = [];

    public function getGridConfig(): array
    {
        return GridConfig::make('rows')      // the Livewire property holding the rows
            ->columns([
                TextColumn::make('domain')->width(200),
                DropdownColumn::make('status')->options(['pending', 'success']),
            ])
            ->draft(key: 'backlink-sheet:'.$this->orderId)
            ->height('520px')
            ->toArray();
    }
}
```

```blade
<x-filament-panels::page>
    <x-filament-jspreadsheet::grid :config="$this->getGridConfig()" />
</x-filament-panels::page>
```

`GridConfig` takes the same options as the field (minus the closures) and applies the same config
defaults — the field itself is just a thin wrapper around it.

Two grids on one page work: give each its own state path, and pass that path as `$grid` when
dispatching events so they do not answer each other's messages.

## Events

The grid listens on `window` for these. The trait is the tidy way to send them, but any
`$this->dispatch(...)` works.

| Event | Payload | Effect |
| --- | --- | --- |
| `filament-jspreadsheet-styles` | `styles`, `grid`, `merge` | Paint cells. |
| `filament-jspreadsheet-clear-styles` | `grid` | Remove runtime styles. |
| `filament-jspreadsheet-saved` | `grid` | Clear the draft and the error styling. |
| `filament-jspreadsheet-refresh` | `grid` | Reload rows from the Livewire property. |

The grid also emits a **DOM** event you can listen for — useful for enabling a Save button only
once something has changed:

```blade
<div x-data="{ dirty: false }" @grid-changed="dirty = true">
    <x-filament-jspreadsheet::grid :config="$this->getGridConfig()" />
    <x-filament::button wire:click="save" x-bind:disabled="! dirty">Save</x-filament::button>
</div>
```

`$event.detail` carries `{ id, rows }`.

## Theming

Every colour is a CSS custom property. Override them in your Filament theme's CSS — no fork
needed:

```css
:root {
    --fj-highlight-bg: #eef2ff;
    --fj-header-bg: #e0e7ff;
    --fj-selection-bg: #c7d2fe;
}

.dark {
    --fj-highlight-bg: #1e1b4b;
    --fj-header-bg: #312e81;
}
```

| Variable | Used for |
| --- | --- |
| `--fj-font-size` | Grid font size (default `0.8rem`). |
| `--fj-highlight-bg` | Columns marked `highlight()`. |
| `--fj-header-bg` / `--fj-header-text` | Column headers, row numbers, corner. |
| `--fj-border` | All grid borders. |
| `--fj-cell-bg` / `--fj-cell-text` | Data cells. |
| `--fj-readonly-text` | Read-only cell text. |
| `--fj-selection-bg` | Selected range. |
| `--fj-popup-bg` / `--fj-popup-text` / `--fj-popup-hover-bg` | Dropdown, calendar and context-menu popups. |

Dark mode follows Filament's `.dark` class automatically; there is nothing to enable.

To go further, publish the views:

```bash
php artisan vendor:publish --tag=filament-jspreadsheet-views
```

## Building from source

Only needed if you change the package's own JS or CSS. Consumers never build anything.

```bash
npm install
npm run build      # or: npm run dev  (rebuild on change)
```

This produces, and you should commit:

```
dist/components/grid.js         ~490 KB — jspreadsheet-ce + jsuites + the Alpine component
dist/filament-jspreadsheet.css  ~74 KB  — both vendored stylesheets + the panel integration
```

The JS is an ES module with a default export, which is the shape Filament's `x-load` asset loader
expects from an `AlpineComponent`. It is **lazily loaded**: pages without a grid never download it.
The CSS is registered normally and loads with the panel.

After rebuilding, consuming apps need `php artisan filament:assets` again.

## Verification status

Being straight about what is and is not covered, since this matters when you rely on a package:

The package ships no PHPUnit suite, but it does ship the scripts behind every claim below, so you
can re-run them yourself from the package directory:

```bash
php verification/verify-units.php      # 30 assertions, no framework needed
php verification/verify-config.php     # 45 assertions, boots the host Laravel app
node verification/verify-contrast.mjs  # 22 assertions
```

**Verified by running it** (97 assertions, all passing):

- Column serialisation for all six types, including the option/flag merging.
- `GridConfig` defaults, overrides and draft keys against a booted Laravel container, including
  translation lookup in both shipped locales.
- The field's option resolution and its signature compatibility with Filament's `Component`.
- `RowSynchronizer`'s row preparation: blank-row skipping, casts, reindexing, key detection, and
  the grid-index preservation that error highlighting depends on.
- Contrast selection, including that every colour used in the docs clears **WCAG AA (4.5:1)** —
  worst case `#dc2626` at 4.83:1.
- A real `esbuild` build of the committed bundle.

**Not covered:** the browser behaviour (grid rendering, paste, the draft prompt) and
`RowSynchronizer::persist()` against a live database. Those paths came from a working
implementation, but treat them as reviewed rather than test-covered.

## Troubleshooting

**The grid does not appear, or the console says `jspreadsheetGrid is not defined`.**
Run `php artisan filament:assets`. Re-run it after every `composer update`.

**The grid appears but is unstyled.**
Same cause — `filament:assets` also publishes the CSS. Then hard-refresh; the asset URL is
versioned, but browsers hold onto stylesheets.

**Edits do not reach the server.**
The grid writes with `$wire.$set(path, rows, false)`, which defers the sync to the next Livewire
request. That is the intended behaviour — the value arrives with whatever action you trigger next.
If it never arrives, check that the property is public and that its name matches the field's state
path.

**Dates save as `null`.**
`CalendarColumn::format()` takes a jSuites format (`YYYY-MM-DD`), not PHP's (`Y-m-d`). Pair it with
`->cast(['your_column' => 'date'])` on the synchronizer.

**A column will not save.**
`RowSynchronizer::fillable()` filters the row, but the model's own `$fillable`/`$guarded` applies
afterwards. Check both.

**Two grids on a page react to each other's events.**
Pass `$grid` (the state path) when dispatching, so each event is addressed.

**The draft prompt keeps coming back.**
Call `markGridSaved()` after a successful save.

## Credits

Built on [jSpreadsheet CE](https://github.com/jspreadsheet/ce) and
[jSuites](https://github.com/jsuites/jsuites) by Paul Hodel, both MIT.

## License

MIT — see [LICENSE.md](LICENSE.md).
