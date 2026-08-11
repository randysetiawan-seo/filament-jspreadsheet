<?php

namespace RandySetiawan\FilamentJspreadsheet\RowSync;

/** What a RowSynchronizer::sync() call changed. */
final class SyncResult
{
    /**
     * @param  array<int, mixed>  $keys  Primary keys of the surviving rows, in grid order.
     */
    public function __construct(
        public readonly int $created = 0,
        public readonly int $updated = 0,
        public readonly int $deleted = 0,
        public readonly array $keys = [],
    ) {}

    public function changed(): bool
    {
        return ($this->created + $this->updated + $this->deleted) > 0;
    }
}
