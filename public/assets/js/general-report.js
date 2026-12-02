/**
 * General report: client side table tools.
 *
 * The data itself is rendered by Blade on the server. This script only adds
 * presentation helpers on top of the already rendered tables:
 *   - hide a column / remove a row
 *   - minimum total filter
 *   - totals row toggle (totals are recalculated from what is visible)
 *   - restore the table
 *   - CSV export of what is currently visible
 */
(function () {
    'use strict';

    function initWidget(widget) {
        var table = widget.querySelector('.gr-table');
        if (!table) {
            return;
        }

        var body = table.tBodies[0];
        var rows = Array.prototype.slice.call(body.rows);
        var totalsRow = table.tFoot ? table.tFoot.rows[0] : null;
        var groupHeaders = Array.prototype.slice.call(table.querySelectorAll('thead th.gr-group'));
        var hiddenColumns = new Set();
        var removedRows = new Set();
        var state = { minTotal: 0, showTotals: true };

        var minTotalInput = widget.querySelector('.gr-min-total');
        var totalsToggle = widget.querySelector('.gr-toggle-totals');
        var counter = widget.querySelector('.gr-counter');

        function visibleColumnHeaders() {
            return Array.prototype.slice.call(
                table.querySelectorAll('thead tr:nth-child(2) th[data-col]:not(.d-none)')
            );
        }

        function render() {
            // Columns.
            Array.prototype.forEach.call(table.querySelectorAll('[data-col]'), function (cell) {
                cell.classList.toggle('d-none', hiddenColumns.has(cell.dataset.col));
            });

            // Group headers follow the number of visible columns inside them.
            groupHeaders.forEach(function (th) {
                var visible = visibleColumnHeaders().filter(function (h) {
                    return h.dataset.group === th.dataset.group;
                }).length;
                th.colSpan = Math.max(visible, 1);
                th.classList.toggle('d-none', visible === 0);
            });

            // Rows and totals.
            var index = 0;
            var grandTotal = 0;
            var columnSums = {};

            rows.forEach(function (row) {
                var hidden = removedRows.has(row) || Number(row.dataset.total) < state.minTotal;
                row.classList.toggle('d-none', hidden);
                if (hidden) {
                    return;
                }

                index += 1;
                row.querySelector('.gr-index').textContent = index;
                grandTotal += Number(row.dataset.total);

                Array.prototype.forEach.call(row.querySelectorAll('td[data-col]'), function (cell) {
                    columnSums[cell.dataset.col] = (columnSums[cell.dataset.col] || 0) + Number(cell.textContent);
                });
            });

            if (totalsRow) {
                totalsRow.classList.toggle('d-none', !state.showTotals || index === 0);
                Array.prototype.forEach.call(totalsRow.querySelectorAll('td[data-col]'), function (cell) {
                    cell.textContent = columnSums[cell.dataset.col] || 0;
                });
                totalsRow.querySelector('.gr-grand').textContent = grandTotal;
            }

            if (counter) {
                counter.textContent = index + ' / ' + rows.length;
            }
        }

        function exportCsv() {
            var columns = visibleColumnHeaders();
            var quote = function (value) {
                return '"' + String(value).replace(/"/g, '""') + '"';
            };
            var lines = [];

            lines.push(
                ['#', table.dataset.rowLabel]
                    .concat(columns.map(function (th) { return th.dataset.groupTitle + ' - ' + th.dataset.name; }))
                    .concat([table.dataset.totalLabel])
                    .map(quote)
                    .join(',')
            );

            rows.forEach(function (row) {
                if (row.classList.contains('d-none')) {
                    return;
                }
                var cells = columns.map(function (th) {
                    return row.querySelector('td[data-col="' + CSS.escape(th.dataset.col) + '"]').textContent.trim();
                });
                lines.push(
                    [row.querySelector('.gr-index').textContent.trim(), row.dataset.name]
                        .concat(cells)
                        .concat([row.dataset.total])
                        .map(quote)
                        .join(',')
                );
            });

            if (totalsRow && !totalsRow.classList.contains('d-none')) {
                var totals = columns.map(function (th) {
                    return totalsRow.querySelector('td[data-col="' + CSS.escape(th.dataset.col) + '"]').textContent.trim();
                });
                lines.push(
                    ['', table.dataset.totalLabel]
                        .concat(totals)
                        .concat([totalsRow.querySelector('.gr-grand').textContent.trim()])
                        .map(quote)
                        .join(',')
                );
            }

            // BOM so Excel opens UTF-8 (Persian text) correctly.
            var blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
            var link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = 'general-report-' + widget.dataset.widget + '.csv';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(link.href);
        }

        table.addEventListener('click', function (event) {
            var hideButton = event.target.closest('.gr-hide-col');
            if (hideButton) {
                hiddenColumns.add(hideButton.closest('th').dataset.col);
                render();
                return;
            }

            var removeButton = event.target.closest('.gr-remove-row');
            if (removeButton) {
                removedRows.add(removeButton.closest('tr'));
                render();
            }
        });

        if (minTotalInput) {
            minTotalInput.addEventListener('input', function () {
                state.minTotal = Math.max(Number(minTotalInput.value) || 0, 0);
                render();
            });
        }

        if (totalsToggle) {
            totalsToggle.addEventListener('change', function () {
                state.showTotals = totalsToggle.checked;
                render();
            });
        }

        var restore = widget.querySelector('.gr-restore');
        if (restore) {
            restore.addEventListener('click', function () {
                hiddenColumns.clear();
                removedRows.clear();
                state.minTotal = 0;
                state.showTotals = true;
                if (minTotalInput) { minTotalInput.value = ''; }
                if (totalsToggle) { totalsToggle.checked = true; }
                render();
            });
        }

        var exportButton = widget.querySelector('.gr-export');
        if (exportButton) {
            exportButton.addEventListener('click', exportCsv);
        }

        render();
    }

    function initFilters() {
        var form = document.getElementById('general-report-form');
        if (!form) {
            return;
        }

        var boxes = function () {
            return Array.prototype.slice.call(form.querySelectorAll('input[name="widgets[]"]'));
        };

        Array.prototype.forEach.call(form.querySelectorAll('[data-gr-select]'), function (button) {
            button.addEventListener('click', function () {
                var checked = button.dataset.grSelect === 'all';
                boxes().forEach(function (box) { box.checked = checked; });
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        Array.prototype.forEach.call(document.querySelectorAll('.gr-widget'), initWidget);
        initFilters();

        var printButton = document.getElementById('general-report-print');
        if (printButton) {
            printButton.addEventListener('click', function () { window.print(); });
        }
    });
})();
