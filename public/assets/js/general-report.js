/**
 * General report: client side table tools.
 *
 * The data itself is rendered by Blade on the server. This script only adds
 * presentation helpers on top of the already rendered tables:
 *   - hide a column / remove a row
 *   - minimum total filter (totals are recalculated from what is visible)
 *   - restore the table
 *   - PDF / Excel download of what is currently visible: the server builds the
 *     file from the same filters, plus the trimming done here (hidden columns,
 *     removed rows, minimum total).
 */
(function () {
    'use strict';

    // widget key => function returning what the user trimmed in that table.
    var trimmers = {};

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
        var state = { minTotal: 0 };

        var minTotalInput = widget.querySelector('.gr-min-total');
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
                totalsRow.classList.toggle('d-none', index === 0);
                Array.prototype.forEach.call(totalsRow.querySelectorAll('td[data-col]'), function (cell) {
                    cell.textContent = columnSums[cell.dataset.col] || 0;
                });
                totalsRow.querySelector('.gr-grand').textContent = grandTotal;
            }

            if (counter) {
                counter.textContent = index + ' / ' + rows.length;
            }
        }

        trimmers[widget.dataset.widget] = function () {
            return {
                hide: Array.from(hiddenColumns),
                remove: Array.from(removedRows).map(function (row) { return row.dataset.rowId; }),
                min: state.minTotal
            };
        };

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

        var restore = widget.querySelector('.gr-restore');
        if (restore) {
            restore.addEventListener('click', function () {
                hiddenColumns.clear();
                removedRows.clear();
                state.minTotal = 0;
                if (minTotalInput) { minTotalInput.value = ''; }
                render();
            });
        }

        render();
    }

    /**
     * Download the report as PDF / Excel. A button inside a table exports only
     * that table; the buttons at the top export every table.
     */
    function download(button) {
        var params = new URLSearchParams(window.location.search);
        params.delete('refresh');

        var scope = button.closest('.gr-widget');
        var keys = Object.keys(trimmers);

        if (scope) {
            params.set('widget', scope.dataset.widget);
            keys = [scope.dataset.widget];
        }

        keys.forEach(function (key) {
            if (!trimmers[key]) {
                return;
            }

            var trim = trimmers[key]();
            var prefix = 'trim[' + key + ']';

            trim.hide.forEach(function (id) { params.append(prefix + '[hide][]', id); });
            trim.remove.forEach(function (id) { params.append(prefix + '[remove][]', id); });
            if (trim.min > 0) {
                params.set(prefix + '[min]', trim.min);
            }
        });

        window.location.href = button.dataset.url + '?' + params.toString();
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

        Array.prototype.forEach.call(document.querySelectorAll('[data-gr-export]'), function (button) {
            button.addEventListener('click', function () { download(button); });
        });
    });
})();
