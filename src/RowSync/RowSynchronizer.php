<?php

namespace RandySetiawan\FilamentJspreadsheet\RowSync;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOneOrMany;
use Illuminate\Support\Facades\DB;

/**
 * Persists a grid's rows to a `hasMany`/`morphMany` relation by diffing them
 * against what is already stored:
 *
 *   - a row carrying a primary key updates that record (only changed attributes)
 *   - a row without one creates a record
 *   - a stored record no longer present in the grid is deleted
 *
 * Everything happens in a single transaction, so a validation failure leaves
 * the database untouched.
 *
 *     RowSynchronizer::make($order->items())
 *         ->fillable(['domain', 'anchor_url', 'schedule_date'])
 *         ->cast(['schedule_date' => 'date'])
 *         ->reindex('no')
 *         ->validate(fn (array $row) => filled($row['domain']) ? [] : ['domain' => 'Required.'])
 *         ->sync($rows);
 */
class RowSynchronizer
{
    protected string $keyColumn = 'id';

    /** @var array<int, string> */
    protected array $fillable = [];

    /** @var array<string, string|Closure> */
    protected array $casts = [];

    protected ?string $reindexColumn = null;

    protected ?Closure $validator = null;

    protected ?Closure $beforeSave = null;

    protected bool $deleteMissing = true;

    protected bool $skipEmptyRows = true;

    public function __construct(protected HasOneOrMany $relation) {}

    public static function make(HasOneOrMany $relation): static
    {
        return new static($relation);
    }

    /** The row array key holding each record's primary key. Must match the field's rowIdKey(). */
    public function keyedBy(string $column): static
    {
        $this->keyColumn = $column;

        return $this;
    }

    /**
     * The row keys that may be written. Anything else in the submitted row —
     * including columns the user should not control — is ignored.
     *
     * @param  array<int, string>  $keys
     */
    public function fillable(array $keys): static
    {
        $this->fillable = $keys;

        return $this;
    }

    /**
     * Convert submitted values before they reach the model. Built-in casts:
     * 'int', 'float', 'bool', 'string', 'date', 'datetime'. A closure receives
     * the raw value and returns the converted one.
     *
     * @param  array<string, string|Closure>  $casts
     */
    public function cast(array $casts): static
    {
        $this->casts = [...$this->casts, ...$casts];

        return $this;
    }

    /**
     * Recompute a 1-based sequence column from the row's position, so the
     * numbering stays correct after inserts and deletes. The column does not
     * need to be listed as fillable — its submitted value is always discarded.
     */
    public function reindex(?string $column): static
    {
        $this->reindexColumn = $column;

        return $this;
    }

    /**
     * Validate a row. The closure receives (array $attributes, int $rowIndex)
     * and returns a `column => message` map — empty when the row is valid.
     *
     * $rowIndex is the row's position in the grid, so highlighting lands on the
     * cell the user actually typed in.
     */
    public function validate(?Closure $callback): static
    {
        $this->validator = $callback;

        return $this;
    }

    /** Runs for every created and updated model: fn (Model $model, array $attributes, int $rowIndex). */
    public function beforeSave(?Closure $callback): static
    {
        $this->beforeSave = $callback;

        return $this;
    }

    /** Delete stored records the grid no longer contains. On by default. */
    public function deleteMissing(bool $condition = true): static
    {
        $this->deleteMissing = $condition;

        return $this;
    }

    /** Ignore rows where every fillable value is blank — the grid's trailing empties. */
    public function skipEmptyRows(bool $condition = true): static
    {
        $this->skipEmptyRows = $condition;

        return $this;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     *
     * @throws GridValidationException
     */
    public function sync(array $rows): SyncResult
    {
        $prepared = $this->prepare($rows);

        $this->assertValid($prepared);

        return DB::transaction(fn (): SyncResult => $this->persist($prepared));
    }

    /**
     * Normalise the submitted rows, keeping each row's original grid index so
     * validation errors can point back at the right cell.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array{index: int, key: mixed, attributes: array<string, mixed>}>
     */
    protected function prepare(array $rows): array
    {
        $prepared = [];

        foreach (array_values($rows) as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            $attributes = $this->attributesFrom($row);

            if ($this->skipEmptyRows && $this->isBlank($attributes)) {
                continue;
            }

            $key = $row[$this->keyColumn] ?? null;

            $prepared[] = [
                'index' => $index,
                'key' => ($key === '' || $key === null) ? null : $key,
                'attributes' => $attributes,
            ];
        }

        if ($this->reindexColumn !== null) {
            foreach ($prepared as $position => $item) {
                $prepared[$position]['attributes'][$this->reindexColumn] = $position + 1;
            }
        }

        return $prepared;
    }

    /** @return array<string, mixed> */
    protected function attributesFrom(array $row): array
    {
        $attributes = [];

        foreach ($this->fillable as $key) {
            if (! array_key_exists($key, $row)) {
                continue;
            }

            $attributes[$key] = array_key_exists($key, $this->casts)
                ? $this->castValue($row[$key], $this->casts[$key])
                : $row[$key];
        }

        return $attributes;
    }

    protected function castValue(mixed $value, string | Closure $cast): mixed
    {
        if ($cast instanceof Closure) {
            return $cast($value);
        }

        if ($value === '' || $value === null) {
            return $cast === 'bool' ? false : null;
        }

        return match ($cast) {
            'int', 'integer' => (int) $value,
            'float', 'double' => (float) $value,
            'bool', 'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'string' => (string) $value,
            'date' => date('Y-m-d', strtotime((string) $value)),
            'datetime' => date('Y-m-d H:i:s', strtotime((string) $value)),
            default => $value,
        };
    }

    protected function isBlank(array $attributes): bool
    {
        foreach ($attributes as $value) {
            if ($value !== null && $value !== '' && $value !== false) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, array{index: int, key: mixed, attributes: array<string, mixed>}>  $prepared
     *
     * @throws GridValidationException
     */
    protected function assertValid(array $prepared): void
    {
        if ($this->validator === null) {
            return;
        }

        $errors = [];

        foreach ($prepared as $item) {
            $result = ($this->validator)($item['attributes'], $item['index']);

            foreach ((array) $result as $column => $message) {
                $errors[] = [
                    'row' => $item['index'],
                    'column' => $column,
                    'message' => (string) $message,
                ];
            }
        }

        if ($errors !== []) {
            throw new GridValidationException($errors);
        }
    }

    /**
     * @param  array<int, array{index: int, key: mixed, attributes: array<string, mixed>}>  $prepared
     */
    protected function persist(array $prepared): SyncResult
    {
        $primaryKey = $this->relation->getRelated()->getKeyName();
        $existing = $this->relation->get()->keyBy($primaryKey);

        $created = 0;
        $updated = 0;
        $keys = [];

        foreach ($prepared as $item) {
            $model = $item['key'] !== null ? $existing->get($item['key']) : null;

            if ($model instanceof Model) {
                $model->fill($item['attributes']);

                if ($this->beforeSave !== null) {
                    ($this->beforeSave)($model, $item['attributes'], $item['index']);
                }

                if ($model->isDirty()) {
                    $model->save();
                    $updated++;
                }
            } else {
                $model = $this->relation->make($item['attributes']);

                if ($this->beforeSave !== null) {
                    ($this->beforeSave)($model, $item['attributes'], $item['index']);
                }

                $model->save();
                $created++;
            }

            $keys[] = $model->getKey();
        }

        $deleted = 0;

        if ($this->deleteMissing) {
            foreach ($existing as $key => $model) {
                if (in_array($key, $keys, false)) {
                    continue;
                }

                $model->delete();
                $deleted++;
            }
        }

        return new SyncResult(
            created: $created,
            updated: $updated,
            deleted: $deleted,
            keys: $keys,
        );
    }
}
