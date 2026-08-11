<?php

namespace RandySetiawan\FilamentJspreadsheet\Forms\Components;

use Closure;
use Filament\Forms\Components\Field;
use Illuminate\Database\Eloquent\Model;
use RandySetiawan\FilamentJspreadsheet\Columns\Column;
use RandySetiawan\FilamentJspreadsheet\Support\GridConfig;

/**
 * A spreadsheet grid field backed by jSpreadsheet CE.
 *
 * The field state is a list of row arrays keyed by column key, e.g.
 *
 *     [['id' => 3, 'domain' => 'example.com', 'status' => 'pending'], …]
 *
 * The grid lives inside `wire:ignore` and writes back to the Livewire property
 * without a re-render, so typing in the grid never costs a round trip.
 */
class JSpreadsheet extends Field
{
    protected string $view = 'filament-jspreadsheet::grid-field';

    /** @var array<int, Column>|Closure */
    protected array | Closure $gridColumns = [];

    protected int | Closure | null $minRows = null;

    protected bool | Closure | null $allowInsertRow = null;

    protected bool | Closure | null $allowDeleteRow = null;

    protected bool | Closure | null $contextMenu = null;

    protected bool | Closure $columnSorting = false;

    protected bool | Closure $search = false;

    protected int | Closure | null $pagination = null;

    protected int | Closure | null $freezeColumns = null;

    protected string | Closure | null $height = null;

    protected int | Closure | null $defaultColumnWidth = null;

    protected string | Closure | null $rowIdKey = null;

    protected bool | Closure $hasDraft = false;

    protected string | Closure | null $draftKey = null;

    /** @var array<int, string>|Closure */
    protected array | Closure $draftRedact = [];

    protected int | Closure | null $draftTtlHours = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->default([]);

        // Guard against a null/scalar state (a fresh record, or a column that
        // was not cast to array) reaching the JavaScript component.
        $this->afterStateHydrated(static function (JSpreadsheet $component, $state): void {
            if (! is_array($state)) {
                $component->state([]);
            }
        });
    }

    /**
     * The grid columns, in display order.
     *
     * This deliberately replaces the layout `columns()` every schema component
     * inherits: a grid is a leaf component with no children to lay out, so the
     * inherited meaning has nothing to act on here. The signature has to stay
     * compatible with the parent's, which is why it accepts int|null and
     * discards them. Use gridColumns() if you prefer the unambiguous name.
     *
     * @param  array<int, Column>|int|Closure|null  $columns
     */
    public function columns(array | int | Closure | null $columns = 2): static
    {
        $this->gridColumns = (is_array($columns) || $columns instanceof Closure) ? $columns : [];

        return $this;
    }

    /**
     * Explicit alias of columns(), for when the distinction from the inherited
     * layout method matters to the reader.
     *
     * @param  array<int, Column>|Closure  $columns
     */
    public function gridColumns(array | Closure $columns): static
    {
        $this->gridColumns = $columns;

        return $this;
    }

    /** Minimum number of rows to render, padding with blanks. */
    public function minRows(int | Closure | null $rows): static
    {
        $this->minRows = $rows;

        return $this;
    }

    public function allowInsertRow(bool | Closure $condition = true): static
    {
        $this->allowInsertRow = $condition;

        return $this;
    }

    public function allowDeleteRow(bool | Closure $condition = true): static
    {
        $this->allowDeleteRow = $condition;

        return $this;
    }

    /** Right-click menu (insert/delete row, copy, paste). */
    public function contextMenu(bool | Closure $condition = true): static
    {
        $this->contextMenu = $condition;

        return $this;
    }

    /** Let the user sort by clicking a column header. Off by default: sorting reorders the state. */
    public function columnSorting(bool | Closure $condition = true): static
    {
        $this->columnSorting = $condition;

        return $this;
    }

    /** Show jSpreadsheet's own search box above the grid. */
    public function search(bool | Closure $condition = true): static
    {
        $this->search = $condition;

        return $this;
    }

    /** Paginate the grid at N rows per page. */
    public function pagination(int | Closure | null $rows): static
    {
        $this->pagination = $rows;

        return $this;
    }

    /** Keep the first N columns visible while scrolling horizontally. */
    public function freezeColumns(int | Closure | null $count): static
    {
        $this->freezeColumns = $count;

        return $this;
    }

    /** Fix the grid height and scroll inside it, e.g. '420px'. */
    public function height(string | Closure | null $height): static
    {
        $this->height = $height;

        return $this;
    }

    public function defaultColumnWidth(int | Closure | null $width): static
    {
        $this->defaultColumnWidth = $width;

        return $this;
    }

    /**
     * The row array key holding each record's primary key. It is carried in a
     * trailing hidden column so it follows the row through inserts and deletes,
     * which is what makes an update-in-place save possible.
     *
     * Pass null for a grid that is not backed by records.
     */
    public function rowIdKey(string | Closure | null $key): static
    {
        $this->rowIdKey = $key;

        return $this;
    }

    /** Autosave every change to localStorage and offer to restore it on the next visit. */
    public function draft(bool | Closure $condition = true): static
    {
        $this->hasDraft = $condition;

        return $this;
    }

    /**
     * Override the localStorage key. The default combines the configured
     * prefix, the field's state path and — when the form is bound to a record —
     * that record's key, so two records never share a draft.
     */
    public function draftKey(string | Closure | null $key): static
    {
        $this->draftKey = $key;

        return $this;
    }

    /**
     * Column keys to strip before a draft is written to disk. A draft outlives
     * the session, so secrets (passwords, tokens) belong here.
     *
     * @param  array<int, string>|Closure  $keys
     */
    public function draftRedact(array | Closure $keys): static
    {
        $this->draftRedact = $keys;

        return $this;
    }

    /** Discard drafts older than this many hours. */
    public function draftTtlHours(int | Closure | null $hours): static
    {
        $this->draftTtlHours = $hours;

        return $this;
    }

    /* ------------------------------------------------------------------ *
     * Resolution
     * ------------------------------------------------------------------ */

    /** @return array<int, Column> */
    public function getGridColumns(): array
    {
        return $this->evaluate($this->gridColumns);
    }

    public function getRowIdKey(): ?string
    {
        return $this->evaluate($this->rowIdKey) ?? config('filament-jspreadsheet.grid.row_id_key');
    }

    public function hasDraft(): bool
    {
        return (bool) ($this->evaluate($this->hasDraft) ?: config('filament-jspreadsheet.draft.enabled'));
    }

    public function getDraftKey(): string
    {
        $key = $this->evaluate($this->draftKey);

        if (filled($key)) {
            return $key;
        }

        $parts = [
            config('filament-jspreadsheet.draft.key_prefix'),
            $this->getStatePath(),
        ];

        // The state path is identical for every record on a resource page, so
        // the record key is what keeps drafts from bleeding between records.
        // getRecord() can also hand back a plain array, which has no key.
        $record = $this->getRecord();
        $recordKey = $record instanceof Model ? $record->getKey() : null;

        if (filled($recordKey)) {
            $parts[] = $recordKey;
        }

        return implode(':', $parts);
    }

    /**
     * Everything the Alpine component needs: the field's closures resolved,
     * then handed to the shared builder that applies the config defaults.
     *
     * @return array<string, mixed>
     */
    public function getGridConfig(): array
    {
        $config = GridConfig::make($this->getStatePath())
            ->columns($this->getGridColumns())
            ->rowIdKey($this->getRowIdKey())
            ->readOnly($this->isDisabled())
            ->minRows($this->evaluate($this->minRows))
            ->allowInsertRow($this->evaluate($this->allowInsertRow))
            ->allowDeleteRow($this->evaluate($this->allowDeleteRow))
            ->contextMenu($this->evaluate($this->contextMenu))
            ->columnSorting((bool) $this->evaluate($this->columnSorting))
            ->search((bool) $this->evaluate($this->search))
            ->pagination($this->evaluate($this->pagination))
            ->freezeColumns($this->evaluate($this->freezeColumns))
            ->height($this->evaluate($this->height))
            ->defaultColumnWidth($this->evaluate($this->defaultColumnWidth));

        if ($this->hasDraft()) {
            $config->draft(
                key: $this->getDraftKey(),
                redact: $this->evaluate($this->draftRedact) ?: null,
                ttlHours: $this->evaluate($this->draftTtlHours),
            );
        }

        return $config->toArray();
    }
}
