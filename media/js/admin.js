/**
 * DB Exporter - admin UI controller.
 *
 * Two main features:
 *   1. Per-table field selector (the main form)
 *   2. Modal "Browse tables" picker (table-browser.php layout)
 *
 * Reads Joomla.getOptions('dbexporter') (built by HtmlView::addAssets) and wires:
 *   - the filter input + "Add" / "Load all tables" / "Browse tables" buttons
 *   - the table-browser modal: filter input, toggle, select-all/none, apply
 *   - per-table "Add field" / "Add all fields" / "Remove all" / remove buttons
 *   - clicking a pool field moves it to "selected"; clicking again removes it
 *
 * The state object is kept as { tableName: { real, fields: [], where, limit } }
 * and serialised into #jform_tables_json on every change.
 */
(function (document) {
    'use strict';

    function ready(fn) {
        if (document.readyState !== 'loading') {
            fn();
        } else {
            document.addEventListener('DOMContentLoaded', fn);
        }
    }

    function escapeHtml(s) {
        if (s === null || s === undefined) return '';
        return String(s)
            .replace(/&/g, '\x26amp;')
            .replace(/</g, '\x26lt;')
            .replace(/>/g, '\x26gt;')
            .replace(/"/g, '\x26quot;')
            .replace(/'/g, '\x26#039;');
    }

    function getCfg() {
        if (typeof Joomla === 'undefined' || !Joomla.getOptions) return {};
        return Joomla.getOptions('dbexporter') || {};
    }

    function formatNumber(n) {
        return new Intl.NumberFormat().format(n);
    }

    ready(function () {
        const cfg = getCfg();
        const allTables    = cfg.tables || [];
        const initialData  = cfg.initialTables || {};
        const token        = cfg.token || '';
        const fieldsUrl    = cfg.fieldsAjaxUrl || '';

        const categoryFilter = document.getElementById('dbexporter-category-filter');
        const addCategoryBtn = document.getElementById('dbexporter-add-category-articles');
        const includeSubcatsChk = document.getElementById('dbexporter-include-subcategories');

        // Build a parent->children map from the category dropdown options
        var categoryTree = {};
        if (categoryFilter) {
            Array.from(categoryFilter.querySelectorAll('option')).filter(function(o) { return o.value !== ''; }).forEach(function (opt) {
                var pid = parseInt(opt.dataset.parentId || '0', 10);
                if (!categoryTree[pid]) categoryTree[pid] = [];
                categoryTree[pid].push(parseInt(opt.value, 10));
            });
        }

        // Recursively collect all descendant category IDs
        function getDescendantCatIds(parentId) {
            var result = [];
            var children = categoryTree[parentId] || [];
            for (var i = 0; i < children.length; i++) {
                result.push(children[i]);
                result = result.concat(getDescendantCatIds(children[i]));
            }
            return result;
        }
        const loadAllBtn  = document.getElementById('dbexporter-load-all');
        const container   = document.getElementById('dbexporter-tables-container');
        const hidden      = document.getElementById('jform_tables_json');
        const template    = document.getElementById('dbexporter-table-template');
        const noTablesMsg = document.getElementById('dbexporter-no-tables');
        const exportBtn   = document.getElementById('dbexporter-quick-export');

        // Summary bar (preset edit view)
        const summaryBar = document.getElementById('dbexporter-preset-summary');

        // Modal elements
        const browseBtn      = document.getElementById('dbexporter-browse-btn');
        const browseModal    = document.getElementById('dbexporter-browse-modal');
        const browseFilter   = document.getElementById('dbexporter-browse-filter');
        const browseAll      = document.getElementById('dbexporter-browse-all');
        const browseNone     = document.getElementById('dbexporter-browse-none');
        const browseApply    = document.getElementById('dbexporter-browse-apply');
        const browseCounter  = document.getElementById('dbexporter-browse-counter');
        const browseTable    = document.getElementById('dbexporter-browse-table');
        const browseSummary  = document.getElementById('dbexporter-browse-summary');

        if (!container || !hidden || !template) {
            return;
        }

        const state = {};

        // Build a lookup: tableName → row count (from allTables config)
        const tableRowCounts = {};
        allTables.forEach(function (t) {
            tableRowCounts[t.text] = t.rows || 0;
        });

        function persist() {
            hidden.value = JSON.stringify(state);
            if (noTablesMsg) {
                noTablesMsg.style.display = Object.keys(state).length ? 'none' : '';
            }
            updatePresetSummary();
        }

        function updatePresetSummary() {
            if (!summaryBar) return;

            var count = Object.keys(state).length;
            var totalRows = 0;
            var totalFields = 0;
            var allFieldsTables = 0;

            Object.keys(state).forEach(function (name) {
                var rows = tableRowCounts[name] || 0;
                totalRows += rows;

                var fieldCount = (state[name].fields || []).length;
                if (fieldCount === 0) {
                    allFieldsTables++;
                } else {
                    totalFields += fieldCount;
                }
            });

            if (count === 0) {
                summaryBar.style.display = 'none';
                return;
            }

            var fieldsLabel = String(totalFields);
            if (allFieldsTables > 0) {
                fieldsLabel += ' + ' + allFieldsTables + ' all';
            }

            summaryBar.style.display = '';
            summaryBar.innerHTML =
                '<span class="dbexporter-summary-item"><span class="label">' +
                (Joomla && Joomla.Text ? Joomla.Text._('COM_DBEXPORTER_SUMMARY_TABLES') : 'Tables') +
                ':</span> <span class="value">' + count + '</span></span>' +
                '<span class="dbexporter-summary-item"><span class="label">' +
                (Joomla && Joomla.Text ? Joomla.Text._('COM_DBEXPORTER_SUMMARY_ROWS') : 'Total rows') +
                ':</span> <span class="value">' + formatNumber(totalRows) + '</span></span>' +
                '<span class="dbexporter-summary-item"><span class="label">' +
                (Joomla && Joomla.Text ? Joomla.Text._('COM_DBEXPORTER_SUMMARY_FIELDS') : 'Fields') +
                ':</span> <span class="value">' + fieldsLabel + '</span></span>';
        }

        function findReal(name) {
            const hit = allTables.find(function (t) { return t.value === name || t.text === name; });
            return hit ? hit.value : name;
        }

        function ensureBlock(name, real) {
            const safe = (window.CSS && CSS.escape) ? CSS.escape(name) : name.replace(/"/g, '\\"');
            let block = container.querySelector('[data-table-name="' + safe + '"]');

            if (!block) {
                block = template.cloneNode(true);
                block.removeAttribute('id');
                block.dataset.tableName = name;
                block.dataset.realName = real || findReal(name);
                block.style.display = '';

                block.querySelector('.dbexporter-table-name').textContent = name;

                // Add row count badge next to the table name
                var rows = tableRowCounts[name] || 0;
                var badge = document.createElement('span');
                badge.className = 'badge bg-secondary ms-2';
                badge.style.fontSize = '11px';
                badge.textContent = formatNumber(rows) + ' rows';
                block.querySelector('.dbexporter-table-name').appendChild(badge);

                container.appendChild(block);

                block.querySelector('.dbexporter-remove-table').addEventListener('click', function () {
                    delete state[name];
                    block.parentNode && block.parentNode.removeChild(block);
                    persist();
                });

                block.querySelector('.dbexporter-add-all').addEventListener('click', function () {
                    const pool = block.querySelectorAll('.dbexporter-fields-pool .dbexporter-field-chip');
                    pool.forEach(function (chip) {
                        moveField(block, chip.dataset.field, chip.dataset.type);
                    });
                });

                block.querySelector('.dbexporter-remove-all').addEventListener('click', function () {
                    if (state[name]) {
                        state[name].fields = [];
                    }
                    const pool = block.querySelector('.dbexporter-fields-selected');
                    pool.innerHTML = '';
                    persist();
                });

                block.querySelector('.dbexporter-add-field').addEventListener('click', function () {
                    promptField(block);
                });

                block.querySelector('.dbexporter-add-bulk').addEventListener('click', function () {
                    promptBulk(block);
                });
            }

            return block;
        }

        function renderPool(block, fields) {
            const pool = block.querySelector('.dbexporter-fields-pool');
            pool.innerHTML = '';
            (fields || []).forEach(function (f) {
                const chip = document.createElement('span');
                chip.className = 'dbexporter-field-chip pool';
                chip.dataset.field = f.name;
                chip.dataset.type = f.type || '';
                chip.innerHTML = '<span class="field-name">' + escapeHtml(f.name) + '</span>' +
                    (f.type ? '<span class="field-type">' + escapeHtml(f.type) + '</span>' : '');
                chip.title = 'Click to add to the export';
                chip.addEventListener('click', function (e) {
                    if (e.target.classList.contains('remove')) return;
                    moveField(block, f.name, f.type);
                });
                pool.appendChild(chip);
            });
        }

        function renderSelected(block, selected) {
            const sel = block.querySelector('.dbexporter-fields-selected');
            sel.innerHTML = '';
            (selected || []).forEach(function (name) {
                const chip = document.createElement('span');
                chip.className = 'dbexporter-field-chip selected';
                chip.dataset.field = name;
                chip.draggable = true;
                chip.innerHTML = '<span class="field-name">' + escapeHtml(name) + '</span>' +
                    '<span class="remove">&times;</span>';
                chip.title = 'Click × to remove · Drag to reorder';

                // Remove button click
                chip.querySelector('.remove').addEventListener('click', function (e) {
                    e.stopPropagation();
                    removeField(block, name);
                });

                // Drag-and-drop reordering
                chip.addEventListener('dragstart', function (e) {
                    chip.classList.add('dragging');
                    e.dataTransfer.effectAllowed = 'move';
                    e.dataTransfer.setData('text/plain', name);
                    block.dataset.dragField = name;
                });

                chip.addEventListener('dragend', function () {
                    chip.classList.remove('dragging');
                    delete block.dataset.dragField;
                });

                chip.addEventListener('dragover', function (e) {
                    e.preventDefault();
                    e.dataTransfer.dropEffect = 'move';
                    const dragging = sel.querySelector('.dragging');
                    if (!dragging || dragging === chip) return;

                    // Insert before or after based on mouse position
                    const rect = chip.getBoundingClientRect();
                    const midpoint = rect.left + rect.width / 2;
                    if (e.clientX < midpoint) {
                        sel.insertBefore(dragging, chip);
                    } else {
                        sel.insertBefore(dragging, chip.nextSibling);
                    }
                });

                chip.addEventListener('drop', function (e) {
                    e.preventDefault();
                    reorderSelected(block);
                });

                sel.appendChild(chip);
            });

            // Also allow dropping into empty space
            sel.addEventListener('dragover', function (e) {
                e.preventDefault();
            });
        }

        function reorderSelected(block) {
            const tname = block.dataset.tableName;
            if (!state[tname]) return;

            const sel = block.querySelector('.dbexporter-fields-selected');
            const chips = sel.querySelectorAll('.dbexporter-field-chip.selected');
            const newOrder = [];
            chips.forEach(function (chip) {
                newOrder.push(chip.dataset.field);
            });

            state[tname].fields = newOrder;
            persist();
        }

        function moveField(block, name, type) {
            const tname = block.dataset.tableName;
            if (!state[tname]) {
                state[tname] = { real: block.dataset.realName, fields: [], where: '', limit: 0 };
            }
            const arr = state[tname].fields;
            if (arr.indexOf(name) === -1) {
                arr.push(name);
                persist();
            }
            renderSelected(block, arr);
        }

        function removeField(block, name) {
            const tname = block.dataset.tableName;
            if (!state[tname]) return;
            const arr = state[tname].fields.filter(function (n) { return n !== name; });
            state[tname].fields = arr;
            persist();
            renderSelected(block, arr);
        }

        function loadFields(block) {
            const realName = block.dataset.realName;
            if (!realName || !fieldsUrl) {
                return Promise.resolve();
            }

            const url = fieldsUrl + '&table=' + encodeURIComponent(realName) + '&' + encodeURIComponent(token) + '=1';

            return fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.text(); })
                .then(function (text) {
                    let fields = [];
                    try { fields = JSON.parse(text); } catch (e) { fields = []; }
                    renderPool(block, fields);
                })
                .catch(function () {
                    renderPool(block, []);
                });
        }

        function promptField(block) {
            const tname = block.dataset.tableName;
            const name = window.prompt('Field name to add to "' + tname + '":');
            if (!name) return;
            moveField(block, name.trim(), '');
        }

        function promptBulk(block) {
            const tname = block.dataset.tableName;
            const input = window.prompt('Field names (comma-separated) to add to "' + tname + '":');
            if (!input) return;
            input.split(',').map(function (n) { return n.trim(); }).filter(Boolean).forEach(function (n) {
                moveField(block, n, '');
            });
        }

        // Fetch the filtered row count for a category-filtered table
        // and update the badge on the block.
        function fetchFilteredRowCount(block, tableName, catIds) {
            // catIds can be a single int or a comma-separated string of IDs
            var catidStr = String(catIds);
            var url = (cfg.ajaxUrl || '').replace('task=ajaxTables', 'task=preset.ajaxRowCount') +
                '&table=' + encodeURIComponent(tableName) +
                '&catid=' + encodeURIComponent(catidStr) +
                '&' + encodeURIComponent(token) + '=1';

            fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.text(); })
                .then(function (text) {
                    var count = 0;
                    try { count = parseInt(JSON.parse(text).count, 10) || 0; } catch (e) { count = 0; }

                    // Update the badge
                    var badge = block.querySelector('.dbexporter-table-name .badge');
                    if (badge) {
                        badge.textContent = formatNumber(count) + ' rows';
                    }

                    // Update the tableRowCounts lookup so summary is correct
                    var stateKey = block.dataset.tableName;
                    tableRowCounts[stateKey] = count;
                    updatePresetSummary();
                })
                .catch(function () {
                    // Leave the badge as-is on error
                });
        }

        function addTable(name, real) {
            name = (name || '').trim();
            if (!name || state[name]) return false;

            real = real || findReal(name);
            state[name] = { real: real, fields: [], where: '', limit: 0 };
            ensureBlock(name, real);
            persist();
            loadFields(ensureBlock(name, real));
            return true;
        }

        // ===== Main form =====

        if (addCategoryBtn) {
            addCategoryBtn.addEventListener('click', function () {
                if (!categoryFilter || !categoryFilter.value) {
                    alert(Joomla && Joomla.Text ? Joomla.Text._('COM_DBEXPORTER_ERROR_NO_CATEGORY') : 'Please select a category first.');
                    return;
                }

                var catId = parseInt(categoryFilter.value, 10);
                var catText = categoryFilter.options[categoryFilter.selectedIndex].text;
                var tableName = '#__content';
                var includeSubs = includeSubcatsChk ? includeSubcatsChk.checked : false;

                // Collect all category IDs to filter on
                var allCatIds = [catId];
                var subCount = 0;
                if (includeSubs) {
                    var descendants = getDescendantCatIds(catId);
                    subCount = descendants.length;
                    allCatIds = allCatIds.concat(descendants);
                }

                // Use a unique key for this category-filtered articles table
                var stateKey = '#__content (cat:' + catId + (includeSubs && subCount > 0 ? '+' + subCount : '') + ')';

                // If already added, skip
                if (state[stateKey]) return;

                // Add the table with a structured filter on catid
                // Use IN operator when multiple categories, = when single
                var filter;
                if (allCatIds.length > 1) {
                    filter = { field: 'catid', operator: 'IN', value: allCatIds };
                } else {
                    filter = { field: 'catid', operator: '=', value: catId };
                }

                state[stateKey] = {
                    real: tableName,
                    fields: [],
                    filters: [filter],
                    where: '',
                    limit: 0
                };

                var block = ensureBlock(stateKey, tableName);
                persist();
                loadFields(block);

                // Fetch the filtered row count and update the badge
                fetchFilteredRowCount(block, tableName, allCatIds.join(','));

                // Show a confirmation message
                if (Joomla && Joomla.Text) {
                    var msg;
                    if (includeSubs && subCount > 0) {
                        msg = (Joomla.Text._('COM_DBEXPORTER_ARTICLES_ADDED_WITH_SUBS') || 'Articles added: %s (+%d subcategories)')
                            .replace('%s', catText).replace('%d', String(subCount));
                    } else {
                        msg = (Joomla.Text._('COM_DBEXPORTER_ARTICLES_ADDED') || 'Articles added: %s')
                            .replace('%s', catText);
                    }
                    if (Joomla.renderMessages) {
                        Joomla.renderMessages({ info: [msg] });
                    }
                }
            });
        }

        if (loadAllBtn) {
            loadAllBtn.addEventListener('click', function () {
                allTables.forEach(function (t) {
                    if (!state[t.text]) {
                        addTable(t.text);
                    }
                });
            });
        }

        if (exportBtn) {
            exportBtn.addEventListener('click', function () {
                persist();

                const format = (document.querySelector('select[name="jform[format]"]') || {}).value || 'csv';
                const filename = (document.querySelector('input[name="jform[filename]"]') || {}).value || 'export';

                if (Object.keys(state).length === 0) {
                    alert(Joomla && Joomla.Text ? Joomla.Text._('COM_DBEXPORTER_ERROR_NO_TABLES') : 'No tables selected.');
                    return;
                }

                const downloadUrl = cfg.downloadUrl || (cfg.ajaxUrl || '').replace('task=ajaxTables', 'task=display.download');

                const form = document.createElement('form');
                form.method = 'POST';
                form.action = downloadUrl;

                function addField(name, value) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = name;
                    input.value = value;
                    form.appendChild(input);
                }

                addField('option', 'com_dbexporter');
                addField('task', 'display.download');
                addField('export_format', format);
                addField('filename', filename);
                addField('tables', JSON.stringify(state));
                addField(token, '1');

                document.body.appendChild(form);
                form.submit();
                document.body.removeChild(form);
            });
        }

        // ===== Browse modal =====

        const browseSelected = new Set();

        function updateBrowseCounter() {
            if (!browseCounter) return;

            var selectedCount = browseSelected.size;
            var selectedRows = 0;

            browseSelected.forEach(function (name) {
                if (browseTable) {
                    var row = browseTable.querySelector('.dbexporter-browse-row[data-table-name="' + name + '"]');
                    if (row) {
                        selectedRows += parseInt(row.dataset.tableRows || '0', 10);
                    }
                }
            });

            // Also count rows from tables already in state (but not in the visible browse list)
            Object.keys(state).forEach(function (name) {
                if (!browseSelected.has(name)) {
                    selectedRows += tableRowCounts[name] || 0;
                }
            });

            browseCounter.textContent = selectedCount + ' selected · ' + formatNumber(selectedRows) + ' rows';

            if (browseSummary) {
                if (selectedCount === 0) {
                    browseSummary.style.display = 'none';
                } else {
                    browseSummary.style.display = '';
                    browseSummary.innerHTML =
                        '<span class="dbexporter-browse-summary-item"><span class="label">Selected:</span> ' +
                        '<span class="value">' + selectedCount + '</span></span>' +
                        '<span class="dbexporter-browse-summary-item"><span class="label">Total rows:</span> ' +
                        '<span class="value">' + formatNumber(selectedRows) + '</span></span>';
                }
            }
        }

        function setRowToggled(row, on) {
            if (!row) return;
            row.classList.toggle('is-on', on);
        }

        function isRowVisible(row) {
            if (!browseFilter || !browseFilter.value) return true;
            const name = (row.dataset.tableName || '').toLowerCase();
            return name.indexOf(browseFilter.value.toLowerCase()) !== -1;
        }

        function applyBrowseFilter() {
            if (!browseTable) return;
            const rows = browseTable.querySelectorAll('.dbexporter-browse-row');
            rows.forEach(function (row) {
                row.style.display = isRowVisible(row) ? '' : 'none';
            });
        }

        function syncBrowseSelectedFromState() {
            browseSelected.clear();
            Object.keys(state).forEach(function (n) { browseSelected.add(n); });
            if (!browseTable) return;
            browseTable.querySelectorAll('.dbexporter-browse-row').forEach(function (row) {
                setRowToggled(row, browseSelected.has(row.dataset.tableName));
            });
            updateBrowseCounter();
        }

        function wireRow(row) {
            if (!row || row.dataset.wired === '1') return;
            row.dataset.wired = '1';
            const name = row.dataset.tableName;
            if (!name) return;

            // Click anywhere on the row toggles selection
            row.addEventListener('click', function () {
                if (browseSelected.has(name)) {
                    browseSelected.delete(name);
                    setRowToggled(row, false);
                } else {
                    browseSelected.add(name);
                    setRowToggled(row, true);
                }
                updateBrowseCounter();
            });
        }

        function wireAllRows() {
            if (!browseTable) return;
            browseTable.querySelectorAll('.dbexporter-browse-row').forEach(wireRow);
        }

        if (browseBtn && browseModal) {
            browseBtn.addEventListener('click', function () {
                wireAllRows();
                syncBrowseSelectedFromState();
            });
        }

        if (browseTable) {
            wireAllRows();
            window.dbexporterDebug = { wireAllRows, state, browseSelected };
        }

        if (browseAll) {
            browseAll.addEventListener('click', function () {
                if (!browseTable) return;
                browseTable.querySelectorAll('.dbexporter-browse-row').forEach(function (row) {
                    if (isRowVisible(row) && row.dataset.tableName) {
                        browseSelected.add(row.dataset.tableName);
                        setRowToggled(row, true);
                    }
                });
                updateBrowseCounter();
            });
        }

        if (browseNone) {
            browseNone.addEventListener('click', function () {
                if (!browseTable) return;
                browseTable.querySelectorAll('.dbexporter-browse-row').forEach(function (row) {
                    if (isRowVisible(row) && row.dataset.tableName) {
                        browseSelected.delete(row.dataset.tableName);
                        setRowToggled(row, false);
                    }
                });
                updateBrowseCounter();
            });
        }

        if (browseFilter) {
            browseFilter.addEventListener('input', applyBrowseFilter);
        }

        if (browseApply) {
            browseApply.addEventListener('click', function () {
                if (!browseTable) return;
                const rows = browseTable.querySelectorAll('.dbexporter-browse-row');
                rows.forEach(function (row) {
                    const name = row.dataset.tableName;
                    const real = row.dataset.tableReal || name;
                    if (browseSelected.has(name)) {
                        if (!state[name]) {
                            addTable(name, real);
                        }
                    } else if (state[name]) {
                        delete state[name];
                        const block = container.querySelector('[data-table-name="' +
                            ((window.CSS && CSS.escape) ? CSS.escape(name) : name) + '"]');
                        if (block && block.parentNode) block.parentNode.removeChild(block);
                    }
                });
                persist();

                if (browseModal && window.bootstrap && bootstrap.Modal) {
                    const inst = bootstrap.Modal.getInstance(browseModal) || new bootstrap.Modal(browseModal);
                    if (inst) inst.hide();
                }
            });
        }

        // Ensure the hidden field is synced before any form submission
        const adminForm = document.getElementById('adminForm');
        if (adminForm) {
            adminForm.addEventListener('submit', function () {
                persist();
            });
        }

        // Render initial tables (from existing preset)
        Object.keys(initialData).forEach(function (name) {
            const init = initialData[name] || {};
            const fields = Array.isArray(init.fields) ? init.fields : [];
            const filters = Array.isArray(init.filters) ? init.filters : [];
            state[name] = {
                real: init.real || findReal(name),
                fields: fields,
                filters: filters,
                where: init.where || '',
                limit: init.limit || 0
            };
            const block = ensureBlock(name, state[name].real);
            renderSelected(block, fields);
            loadFields(block);

            // If this is a category-filtered table, fetch its filtered row count
            var catFilter = filters.find(function (f) { return f.field === 'catid'; });
            if (catFilter && catFilter.value) {
                // value can be a single int or an array (for IN filters)
                var catVal = catFilter.value;
                if (Array.isArray(catVal)) {
                    catVal = catVal.join(',');
                }
                fetchFilteredRowCount(block, state[name].real, catVal);
            }
        });

        persist();
    });
})(document);
