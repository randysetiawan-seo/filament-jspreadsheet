import jspreadsheet from 'jspreadsheet-ce'
import { contrastingTextColor } from './contrast.js'

/**
 * Alpine component wrapping jSpreadsheet CE for Filament.
 *
 * Rendered by resources/views/components/grid.blade.php and lazily loaded by
 * Filament's `x-load` asset loader, so the (large) jSpreadsheet bundle is only
 * downloaded on pages that actually contain a grid.
 *
 * The element carries `wire:ignore`: Livewire never re-renders the grid, we push
 * data into the Livewire property ourselves with `$wire.$set(path, rows, false)`.
 *
 * @param {Object}  config                    Built by RandySetiawan\FilamentJspreadsheet\Forms\Components\JSpreadsheet
 * @param {String}  config.id                 Identifier used to target this grid from server-dispatched events.
 * @param {String}  config.statePath          Livewire property holding the rows.
 * @param {Array}   config.columns            Column definitions (key, title, type, …).
 * @param {?String} config.rowIdKey           Row key carried in a trailing hidden column (usually 'id').
 * @param {?Object} config.draft              {key, redact, ttlHours, confirmMessage} or null when disabled.
 */
export default function jspreadsheetGrid(config) {
    return {
        config,
        instance: null,
        worksheet: null,

        /** Styles pushed from the server; re-applied after every re-render until cleared. */
        runtimeStyles: [],

        /** Cells we have inline-styled, so a repaint can reset them first. */
        painted: new Set(),

        paintFrame: null,

        init() {
            this.instance = jspreadsheet(this.$refs.grid, this.spreadsheetOptions())
            this.worksheet = this.instance[0]

            this.restoreDraft()
            this.paint()
        },

        destroy() {
            this.cancelPaint()

            try {
                jspreadsheet.destroy(this.$refs.grid, true)
            } catch (error) {
                // The element may already be detached — nothing left to clean up.
            }
        },

        /* ------------------------------------------------------------------ *
         * Construction
         * ------------------------------------------------------------------ */

        spreadsheetOptions() {
            const columns = this.config.columns.map((column) => this.toColumnDefinition(column))

            // A trailing hidden column carries each row's primary key so the key
            // travels WITH the row when rows are inserted, deleted or reordered.
            // It is kept last so the display-column indices (0..N-1) used by the
            // painter stay aligned with config.columns.
            if (this.config.rowIdKey) {
                columns.push({ type: 'hidden' })
            }

            const rows = this.rowsToMatrix(this.readState())

            const worksheet = {
                data: rows,
                columns,
                minDimensions: [columns.length, Math.max(rows.length, this.config.minRows ?? 1)],
                defaultColWidth: this.config.defaultColumnWidth ?? 120,
                editable: !this.config.readOnly,
                allowInsertRow: this.config.allowInsertRow && ! this.config.readOnly,
                allowManualInsertRow: this.config.allowInsertRow && ! this.config.readOnly,
                allowDeleteRow: this.config.allowDeleteRow && ! this.config.readOnly,
                // The schema is defined server-side, so the user may never change it.
                allowInsertColumn: false,
                allowManualInsertColumn: false,
                allowDeleteColumn: false,
                allowRenameColumn: false,
                columnSorting: !! this.config.columnSorting,
                columnDrag: false,
                search: !! this.config.search,
            }

            if (this.config.pagination) {
                worksheet.pagination = this.config.pagination
            }

            if (this.config.freezeColumns) {
                worksheet.freezeColumns = this.config.freezeColumns
            }

            if (this.config.height) {
                worksheet.tableOverflow = true
                worksheet.tableHeight = this.config.height
            }

            const options = {
                worksheets: [worksheet],
                onafterchanges: () => this.pushState(),
                oninsertrow: () => this.pushState(),
                ondeleterow: () => this.pushState(),
                onmoverow: () => this.pushState(),
                onundo: () => this.pushState(),
                onredo: () => this.pushState(),
                onpaste: () => this.pushState(),
            }

            if (this.config.contextMenu === false) {
                options.contextMenu = () => null
            }

            return options
        },

        toColumnDefinition(column) {
            const definition = {
                type: column.type,
                title: column.title,
                width: column.width ?? this.config.defaultColumnWidth ?? 120,
                readOnly: !! column.readOnly || !! this.config.readOnly,
            }

            if (column.align) definition.align = column.align
            if (column.wordWrap) definition.wordWrap = true
            if (column.mask) definition.mask = column.mask
            if (column.source) definition.source = column.source
            if (column.options) definition.options = column.options

            // Escape hatch: any jSpreadsheet column option not covered above.
            if (column.extra) Object.assign(definition, column.extra)

            return definition
        },

        /* ------------------------------------------------------------------ *
         * State bridge
         * ------------------------------------------------------------------ */

        get columnKeys() {
            return this.config.columns.map((column) => column.key)
        },

        readState() {
            const state = this.$wire?.$get(this.config.statePath)

            return Array.isArray(state) ? state : []
        },

        /** Row objects -> the array-of-arrays jSpreadsheet works with. */
        rowsToMatrix(rows) {
            const keys = this.columnKeys

            return rows.map((row) => {
                const cells = keys.map((key) => row?.[key] ?? '')

                if (this.config.rowIdKey) {
                    cells.push(row?.[this.config.rowIdKey] ?? '')
                }

                return cells
            })
        },

        /** The grid contents as row objects, with the key read back out of the hidden column. */
        matrixToRows() {
            const keys = this.columnKeys

            return this.worksheet.getData(false, false).map((cells) => {
                const row = {}

                keys.forEach((key, index) => {
                    row[key] = cells[index]
                })

                if (this.config.rowIdKey) {
                    const key = cells[keys.length]

                    if (key !== '' && key !== null && key !== undefined) {
                        row[this.config.rowIdKey] = key
                    }
                }

                return row
            })
        },

        /** Write the grid back into the Livewire property without triggering a re-render. */
        pushState() {
            const rows = this.matrixToRows()

            this.$wire?.$set(this.config.statePath, rows, false)
            this.saveDraft(rows)
            this.schedulePaint()

            this.$el.dispatchEvent(new CustomEvent('grid-changed', {
                detail: { id: this.config.id, rows },
                bubbles: true,
            }))
        },

        /** Reload the grid from the Livewire property (e.g. after the server reloaded the records). */
        reloadFromState() {
            this.worksheet.setData(this.rowsToMatrix(this.readState()))
            this.schedulePaint()
        },

        /* ------------------------------------------------------------------ *
         * Painting — column backgrounds, per-value colours, runtime styles
         * ------------------------------------------------------------------ */

        schedulePaint() {
            this.cancelPaint()
            this.paintFrame = requestAnimationFrame(() => {
                this.paintFrame = null
                this.paint()
            })
        },

        cancelPaint() {
            if (this.paintFrame !== null) {
                cancelAnimationFrame(this.paintFrame)
                this.paintFrame = null
            }
        },

        paint() {
            if (! this.worksheet) return

            this.resetPainted()

            const data = this.worksheet.getData(false, false)

            this.config.columns.forEach((column, x) => {
                if (column.highlight) {
                    this.eachCellInColumn(x, data.length, (cell) => cell.classList.add('fj-highlight'))
                }

                if (column.background) {
                    for (let y = 0; y < data.length; y++) {
                        this.styleCell(x, y, column.background, column.color)
                    }
                }

                if (column.valueColors) {
                    for (let y = 0; y < data.length; y++) {
                        const style = column.valueColors[data[y]?.[x]]

                        if (style) {
                            this.styleCell(x, y, style.background, style.color)
                        }
                    }
                }
            })

            // Server-pushed styles paint last so they win over column defaults.
            this.runtimeStyles.forEach((style) => {
                const x = this.columnKeys.indexOf(style.column)

                if (x === -1) return

                this.styleCell(x, style.row, style.background ?? this.config.errorColor, style.color)
            })
        },

        eachCellInColumn(x, rowCount, callback) {
            for (let y = 0; y < rowCount; y++) {
                const cell = this.cell(x, y)

                if (cell) callback(cell)
            }
        },

        cell(x, y) {
            return this.$refs.grid.querySelector(`td[data-x="${x}"][data-y="${y}"]`)
        },

        styleCell(x, y, background, color) {
            const cell = this.cell(x, y)

            if (! cell) return

            cell.style.backgroundColor = background
            // An explicit colour always wins; otherwise derive a readable one.
            cell.style.color = color ?? contrastingTextColor(background) ?? ''
            this.painted.add(`${x}:${y}`)
        },

        resetPainted() {
            this.painted.forEach((key) => {
                const [x, y] = key.split(':')
                const cell = this.cell(x, y)

                if (cell) {
                    cell.style.backgroundColor = ''
                    cell.style.color = ''
                }
            })
            this.painted.clear()

            this.$refs.grid.querySelectorAll('td.fj-highlight')
                .forEach((cell) => cell.classList.remove('fj-highlight'))
        },

        /* ------------------------------------------------------------------ *
         * Draft autosave
         * ------------------------------------------------------------------ */

        saveDraft(rows) {
            if (! this.config.draft) return

            const redact = this.config.draft.redact ?? []

            try {
                localStorage.setItem(this.config.draft.key, JSON.stringify({
                    at: Date.now(),
                    rows: rows.map((row) => {
                        const copy = { ...row }
                        // A draft outlives the session, so secrets must never reach disk.
                        redact.forEach((key) => delete copy[key])

                        return copy
                    }),
                }))
            } catch (error) {
                // Storage full or unavailable (private mode) — the draft is a convenience, not a guarantee.
            }
        },

        restoreDraft() {
            if (! this.config.draft) return

            let payload = null

            try {
                payload = JSON.parse(localStorage.getItem(this.config.draft.key) || 'null')
            } catch (error) {
                payload = null
            }

            if (! payload || ! Array.isArray(payload.rows) || payload.rows.length === 0) return

            const ttlHours = this.config.draft.ttlHours

            if (ttlHours && payload.at && (Date.now() - payload.at) > ttlHours * 3600000) {
                this.clearDraft()

                return
            }

            if (! window.confirm(this.config.draft.confirmMessage)) {
                this.clearDraft()

                return
            }

            this.worksheet.setData(this.rowsToMatrix(payload.rows))
            this.pushState()
        },

        clearDraft() {
            if (! this.config.draft) return

            try {
                localStorage.removeItem(this.config.draft.key)
            } catch (error) {
                // Nothing to clear.
            }
        },

        /* ------------------------------------------------------------------ *
         * Server-dispatched events
         * ------------------------------------------------------------------ */

        /** Ignore events aimed at a different grid on the same page. */
        targeted(detail) {
            return ! detail?.grid || detail.grid === this.config.id
        },

        onSaved(detail) {
            if (! this.targeted(detail)) return

            this.clearDraft()
            this.runtimeStyles = []
            this.schedulePaint()
        },

        onStyles(detail) {
            if (! this.targeted(detail)) return

            const styles = detail?.styles ?? []

            this.runtimeStyles = detail?.merge
                ? [...this.runtimeStyles, ...styles]
                : styles

            this.schedulePaint()
        },

        onClearStyles(detail) {
            if (! this.targeted(detail)) return

            this.runtimeStyles = []
            this.schedulePaint()
        },

        onRefresh(detail) {
            if (! this.targeted(detail)) return

            this.reloadFromState()
        },
    }
}
