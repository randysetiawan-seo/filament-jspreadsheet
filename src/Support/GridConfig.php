<?php

namespace RandySetiawan\FilamentJspreadsheet\Support;

use Illuminate\Contracts\Support\Arrayable;
use RandySetiawan\FilamentJspreadsheet\Columns\Column;

/**
 * Builds the payload handed to the Alpine component.
 *
 * This is the single place where a grid's options are resolved and where the
 * package's config defaults are applied. Two things use it:
 *
 *   - the JSpreadsheet form field, which evaluates its closures first
 *   - your own Livewire/Filament pages, which build one directly:
 *
 *         GridConfig::make('rows')->columns([...])->toArray()
 *
 * Values are plain (no closures) — resolve them before they get here.
 */
final class GridConfig implements Arrayable
{
    /** @var array<int, Column> */
    private array $columns = [];

    private ?string $rowIdKey = null;

    private bool $rowIdKeyWasSet = false;

    private bool $readOnly = false;

    private ?int $minRows = null;

    private ?bool $allowInsertRow = null;

    private ?bool $allowDeleteRow = null;

    private ?bool $contextMenu = null;

    private bool $columnSorting = false;

    private bool $search = false;

    private ?int $pagination = null;

    private ?int $freezeColumns = null;

    private ?string $height = null;

    private ?int $defaultColumnWidth = null;

    private ?array $draft = null;

    private function __construct(private readonly string $statePath, private readonly ?string $id = null) {}

    /**
     * @param  string  $statePath  The Livewire property holding the rows, e.g. 'rows' or 'data.items'.
     * @param  string|null  $id     Identifier for targeting this grid from server events. Defaults to the state path.
     */
    public static function make(string $statePath, ?string $id = null): self
    {
        return new self($statePath, $id);
    }

    /** @param  array<int, Column>  $columns */
    public function columns(array $columns): self
    {
        $this->columns = array_values($columns);

        return $this;
    }

    /** Pass null for a grid whose rows are not backed by records. */
    public function rowIdKey(?string $key): self
    {
        $this->rowIdKey = $key;
        $this->rowIdKeyWasSet = true;

        return $this;
    }

    public function readOnly(bool $condition = true): self
    {
        $this->readOnly = $condition;

        return $this;
    }

    public function minRows(?int $rows): self
    {
        $this->minRows = $rows;

        return $this;
    }

    public function allowInsertRow(?bool $condition = true): self
    {
        $this->allowInsertRow = $condition;

        return $this;
    }

    public function allowDeleteRow(?bool $condition = true): self
    {
        $this->allowDeleteRow = $condition;

        return $this;
    }

    public function contextMenu(?bool $condition = true): self
    {
        $this->contextMenu = $condition;

        return $this;
    }

    public function columnSorting(bool $condition = true): self
    {
        $this->columnSorting = $condition;

        return $this;
    }

    public function search(bool $condition = true): self
    {
        $this->search = $condition;

        return $this;
    }

    public function pagination(?int $rows): self
    {
        $this->pagination = $rows;

        return $this;
    }

    public function freezeColumns(?int $count): self
    {
        $this->freezeColumns = $count;

        return $this;
    }

    public function height(?string $height): self
    {
        $this->height = $height;

        return $this;
    }

    public function defaultColumnWidth(?int $width): self
    {
        $this->defaultColumnWidth = $width;

        return $this;
    }

    /**
     * Mirror the grid to localStorage on every change.
     *
     * @param  string|null  $key           Defaults to "{config prefix}:{state path}".
     * @param  array<int, string>|null  $redact   Column keys stripped before writing to disk.
     */
    public function draft(?string $key = null, ?array $redact = null, ?int $ttlHours = null, ?string $confirmMessage = null): self
    {
        $this->draft = [
            'key' => $key ?? config('filament-jspreadsheet.draft.key_prefix').':'.$this->statePath,
            'redact' => array_values($redact ?? config('filament-jspreadsheet.draft.redact', [])),
            'ttlHours' => $ttlHours ?? config('filament-jspreadsheet.draft.ttl_hours'),
            'confirmMessage' => $confirmMessage ?? __('filament-jspreadsheet::grid.draft.restore_confirm'),
        ];

        return $this;
    }

    public function withoutDraft(): self
    {
        $this->draft = null;

        return $this;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id ?? $this->statePath,
            'statePath' => $this->statePath,
            'columns' => array_map(fn (Column $column): array => $column->toArray(), $this->columns),
            // rowIdKey(null) is meaningful, so only fall back when it was never called.
            'rowIdKey' => $this->rowIdKeyWasSet ? $this->rowIdKey : config('filament-jspreadsheet.grid.row_id_key'),
            'readOnly' => $this->readOnly,
            'minRows' => $this->minRows ?? config('filament-jspreadsheet.grid.min_rows'),
            'allowInsertRow' => $this->allowInsertRow ?? config('filament-jspreadsheet.grid.allow_insert_row'),
            'allowDeleteRow' => $this->allowDeleteRow ?? config('filament-jspreadsheet.grid.allow_delete_row'),
            'contextMenu' => $this->contextMenu ?? config('filament-jspreadsheet.grid.context_menu'),
            'columnSorting' => $this->columnSorting,
            'search' => $this->search,
            'pagination' => $this->pagination,
            'freezeColumns' => $this->freezeColumns,
            'height' => $this->height,
            'defaultColumnWidth' => $this->defaultColumnWidth ?? config('filament-jspreadsheet.grid.default_column_width'),
            'errorColor' => config('filament-jspreadsheet.error_color'),
            'draft' => $this->draft,
        ];
    }
}
