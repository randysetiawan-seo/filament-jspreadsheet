<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Grid defaults
    |--------------------------------------------------------------------------
    |
    | Applied to every JSpreadsheet field that does not override them. Each key
    | has a matching fluent method on the field, which always wins.
    |
    */

    'grid' => [

        // Minimum rows rendered, padded with blanks. -> ->minRows()
        'min_rows' => 5,

        // Row array key holding the record's primary key, carried in a hidden
        // column so it follows the row. Set to null for grids not backed by
        // records. -> ->rowIdKey()
        'row_id_key' => 'id',

        // -> ->allowInsertRow() / ->allowDeleteRow()
        'allow_insert_row' => true,
        'allow_delete_row' => true,

        // Right-click menu (insert/delete row, copy, paste). -> ->contextMenu()
        'context_menu' => true,

        // Fallback width, in pixels, for columns without ->width().
        'default_column_width' => 120,
    ],

    /*
    |--------------------------------------------------------------------------
    | Draft autosave
    |--------------------------------------------------------------------------
    |
    | Grid contents can be mirrored to the browser's localStorage on every
    | change, so a reload or an expired session does not lose the work.
    |
    */

    'draft' => [

        // Turn drafts on for every grid. Otherwise enable per field with ->draft().
        'enabled' => false,

        // localStorage keys are "{prefix}:{state path}:{record key}".
        'key_prefix' => 'filament-jspreadsheet',

        // Drafts older than this are discarded without prompting. Null keeps them forever.
        'ttl_hours' => 72,

        // Column keys stripped before a draft is written. A draft outlives the
        // session, so anything secret belongs here. -> ->draftRedact()
        'redact' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Error colour
    |--------------------------------------------------------------------------
    |
    | Background used when highlighting cells rejected by the server. The text
    | colour is derived from it in the browser for contrast.
    |
    */

    'error_color' => '#dc2626',

];
