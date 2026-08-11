<?php

namespace RandySetiawan\FilamentJspreadsheet\RowSync;

use RandySetiawan\FilamentJspreadsheet\Support\CellStyle;
use RuntimeException;

/**
 * Thrown by RowSynchronizer when a submitted row fails validation.
 *
 * Nothing is written when this is thrown — the whole sync runs in one
 * transaction. Each error carries the row's index in the grid as the user sees
 * it, so the cells can be highlighted where they typed them.
 */
class GridValidationException extends RuntimeException
{
    /**
     * @param  array<int, array{row: int, column: string, message: string}>  $cellErrors
     */
    public function __construct(
        public readonly array $cellErrors,
        string $message = 'The grid contains invalid rows.',
    ) {
        parent::__construct($message);
    }

    /**
     * The errors as cell styles, ready to dispatch to the grid.
     *
     * @return array<int, array<string, mixed>>
     */
    public function toStyles(?string $background = null): array
    {
        return array_map(
            fn (array $error): array => CellStyle::make(
                $error['row'],
                $error['column'],
                $background ?? config('filament-jspreadsheet.error_color'),
            )->toArray(),
            $this->cellErrors,
        );
    }

    /**
     * Messages grouped by row index, for showing next to the grid.
     *
     * @return array<int, array<string, string>>
     */
    public function messages(): array
    {
        $messages = [];

        foreach ($this->cellErrors as $error) {
            $messages[$error['row']][$error['column']] = $error['message'];
        }

        return $messages;
    }
}
