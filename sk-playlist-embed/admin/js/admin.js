(function () {
    'use strict';

    var syep = {
        init: function () {
            this.tabs();
            this.testApi();
            this.addSource();
            this.editSource();
            this.deleteSource();
            this.refreshSource();
            this.clearCache();
            this.timeSlots();
            this.refreshAll();
            this.shortcodeGenerator();
            this.bulkActions();
        },

        tabs: function () {
            var tabs = document.querySelectorAll('.syep-tab');
            var contents = document.querySelectorAll('.syep-tab-content');

            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    var target = this.getAttribute('data-tab');

                    tabs.forEach(function (t) { t.classList.remove('active'); });
                    contents.forEach(function (c) { c.classList.remove('active'); });

                    this.classList.add('active');
                    document.getElementById('syep-tab-' + target).classList.add('active');
                });
            });
        },

        testApi: function () {
            var btn = document.getElementById('syep-test-api-btn');
            if (!btn) return;

            btn.addEventListener('click', function () {
                var result = document.getElementById('syep-api-test-result');
                result.className = '';
                result.textContent = 'Testing...';

                fetch(syepAdmin.ajaxUrl + 'test-api', {
                    headers: {
                        'X-WP-Nonce': syepAdmin.nonce
                    }
                })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        result.textContent = data.message;
                        result.className = data.success ? 'success' : 'error';
                    })
                    ['catch'](function () {
                        result.textContent = 'Request failed.';
                        result.className = 'error';
                    });
            });
        },

        addSource: function () {
            var btn = document.getElementById('syep-add-source');
            if (!btn) return;

            btn.addEventListener('click', function () {
                var type = document.getElementById('syep-source-type').value;
                var id = document.getElementById('syep-source-id').value.trim();
                var name = document.getElementById('syep-source-name').value.trim();

                if (!id || !name) {
                    alert('Please fill in both ID and Name fields.');
                    return;
                }

                var fields = document.getElementById('syep-source-fields');
                var table = document.querySelector('.syep-sources-table');
                var editIndex = this.dataset.editIndex;
                var index;

                if (!fields) {
                    var card = document.querySelector('#syep-tab-sources .syep-card:last-child');
                    fields = document.createElement('div');
                    fields.id = 'syep-source-fields';
                    card.appendChild(fields);
                }

                if (editIndex) {
                    index = editIndex;
                    fields.querySelectorAll('input[name$="[' + index + '][type]"], input[name$="[' + index + '][id]"], input[name$="[' + index + '][name]"]')
                        .forEach(function (input) { input.remove(); });
                    var oldRow = table ? table.querySelector('tr[data-index="' + index + '"]') : null;
                    if (oldRow) oldRow.remove();
                    delete this.dataset.editIndex;
                    this.textContent = 'Add Source';
                } else {
                    index = syep.nextSourceIndex(fields);
                }

                fields.insertAdjacentHTML('beforeend',
                    '<input type="hidden" name="syep_saved_sources[' + index + '][type]" value="' + type.replace(/"/g, '&quot;') + '" />' +
                    '<input type="hidden" name="syep_saved_sources[' + index + '][id]" value="' + id.replace(/"/g, '&quot;') + '" />' +
                    '<input type="hidden" name="syep_saved_sources[' + index + '][name]" value="' + name.replace(/"/g, '&quot;') + '" />'
                );

                if (!table) {
                    var sourcesCard = document.querySelector('#syep-tab-sources .syep-card:last-child');
                    var emptyMsg = sourcesCard.querySelector('p.description');
                    if (emptyMsg) emptyMsg.remove();

                    table = document.createElement('table');
                    table.className = 'widefat syep-sources-table';
                    table.innerHTML =
                        '<thead><tr><th style="width:32px;"><input type="checkbox" class="syep-row-checkbox" disabled style="visibility:hidden;" /></th><th>Type</th><th>Name</th><th>ID</th><th>Actions</th></tr></thead><tbody></tbody>';
                    sourcesCard.insertBefore(table, fields);
                }

                var tbody = table.querySelector('tbody');
                var tr = document.createElement('tr');
                tr.setAttribute('data-index', index);
                tr.innerHTML =
                    '<td><input type="checkbox" class="syep-row-checkbox" value="' + index + '" /></td>' +
                    '<td>' + type.charAt(0).toUpperCase() + type.slice(1) + '</td>' +
                    '<td>' + syep.escHtml(name) + '</td>' +
                    '<td><code>' + syep.escHtml(id) + '</code></td>' +
                    '<td>' +
                    '<button type="button" class="button syep-edit-source" data-index="' + index + '" data-type="' + type.replace(/"/g, '&quot;') + '" data-name="' + name.replace(/"/g, '&quot;') + '" data-id="' + id.replace(/"/g, '&quot;') + '">Edit</button> ' +
                    '<button type="button" class="button syep-refresh-source" data-type="' + type.replace(/"/g, '&quot;') + '" data-id="' + id.replace(/"/g, '&quot;') + '">Refresh</button> ' +
                    '<button type="button" class="button syep-delete-source" data-index="' + index + '">Delete</button>' +
                    '</td>';
                tbody.appendChild(tr);

                document.getElementById('syep-source-id').value = '';
                document.getElementById('syep-source-name').value = '';
            });
        },

        editSource: function () {
            document.addEventListener('click', function (e) {
                var btn = e.target.closest('.syep-edit-source');
                if (!btn) return;

                var addBtn = document.getElementById('syep-add-source');
                var typeEl = document.getElementById('syep-source-type');
                var idEl = document.getElementById('syep-source-id');
                var nameEl = document.getElementById('syep-source-name');

                addBtn.textContent = 'Update Source';
                addBtn.dataset.editIndex = btn.dataset.index;
                typeEl.value = btn.dataset.type;
                idEl.value = btn.dataset.id;
                nameEl.value = btn.dataset.name;

                document.querySelector('.syep-tab[data-tab="sources"]').click();
            });
        },

        nextSourceIndex: function (fields) {
            var max = -1;
            var inputs = fields.querySelectorAll('input');
            for (var i = 0; i < inputs.length; i++) {
                var match = inputs[i].name.match(/\[(\d+)\]\[type\]$/);
                if (match) {
                    var idx = parseInt(match[1], 10);
                    if (idx > max) max = idx;
                }
            }
            return max + 1;
        },

        deleteSource: function () {
            document.addEventListener('click', function (e) {
                var btn = e.target.closest('.syep-delete-source');
                if (!btn) return;

                if (!confirm('Delete this source?')) return;

                var index = btn.getAttribute('data-index');
                var fields = document.getElementById('syep-source-fields');
                var table = document.querySelector('.syep-sources-table');

                if (fields) {
                    fields.querySelectorAll('input[name$="[' + index + '][type]"], input[name$="[' + index + '][id]"], input[name$="[' + index + '][name]"]')
                        .forEach(function (input) { input.remove(); });
                }

                var row = btn.closest('tr');
                if (row) row.remove();

                if (table && table.querySelector('tbody').children.length === 0) {
                    table.remove();
                    var sourcesCard = document.querySelector('#syep-tab-sources .syep-card:last-child');
                    if (sourcesCard) {
                        var emptyMsg = document.createElement('p');
                        emptyMsg.className = 'description';
                        emptyMsg.textContent = 'No sources added yet.';
                        var fieldsDiv = document.getElementById('syep-source-fields');
                        if (fieldsDiv) {
                            sourcesCard.insertBefore(emptyMsg, fieldsDiv);
                        }
                    }
                }
            });
        },

        bulkActions: function () {
            var selectAll = document.getElementById('syep-select-all');
            var bulkDelete = document.getElementById('syep-bulk-delete');
            var bulkRefresh = document.getElementById('syep-bulk-refresh');

            function updateBulkButtons() {
                var checked = document.querySelectorAll('.syep-row-checkbox:checked');
                var any = checked.length > 0;
                if (bulkDelete) bulkDelete.disabled = !any;
                if (bulkRefresh) bulkRefresh.disabled = !any;
            }

            if (selectAll) {
                selectAll.addEventListener('change', function () {
                    var checkboxes = document.querySelectorAll('.syep-row-checkbox');
                    checkboxes.forEach(function (cb) { cb.checked = selectAll.checked; });
                    updateBulkButtons();
                });
            }

            document.addEventListener('change', function (e) {
                if (e.target.classList.contains('syep-row-checkbox')) {
                    updateBulkButtons();
                }
            });

            if (bulkDelete) {
                bulkDelete.addEventListener('click', function () {
                    var checked = document.querySelectorAll('.syep-row-checkbox:checked');
                    if (checked.length === 0) return;
                    if (!confirm('Delete ' + checked.length + ' selected source(s)?')) return;

                    var fields = document.getElementById('syep-source-fields');
                    var table = document.querySelector('.syep-sources-table');

                    checked.forEach(function (cb) {
                        var index = cb.value;
                        if (fields) {
                            fields.querySelectorAll('input[name$="[' + index + '][type]"], input[name$="[' + index + '][id]"], input[name$="[' + index + '][name]"]')
                                .forEach(function (input) { input.remove(); });
                        }
                        var row = cb.closest('tr');
                        if (row) row.remove();
                    });

                    if (table && table.querySelector('tbody').children.length === 0) {
                        table.remove();
                        var sourcesCard = document.querySelector('#syep-tab-sources .syep-card:last-child');
                        if (sourcesCard) {
                            var emptyMsg = document.createElement('p');
                            emptyMsg.className = 'description';
                            emptyMsg.textContent = 'No sources added yet.';
                            var fieldsDiv = document.getElementById('syep-source-fields');
                            if (fieldsDiv) sourcesCard.insertBefore(emptyMsg, fieldsDiv);
                        }
                    }
                });
            }

            if (bulkRefresh) {
                bulkRefresh.addEventListener('click', function () {
                    var checked = document.querySelectorAll('.syep-row-checkbox:checked');
                    if (checked.length === 0) return;

                    checked.forEach(function (cb) {
                        var row = cb.closest('tr');
                        if (!row) return;
                        var refreshBtn = row.querySelector('.syep-refresh-source');
                        if (refreshBtn) refreshBtn.click();
                    });
                });
            }
        },

        escHtml: function (str) {
            var div = document.createElement('div');
            div.appendChild(document.createTextNode(str));
            return div.innerHTML;
        },

        refreshSource: function () {
            document.addEventListener('click', function (e) {
                var btn = e.target.closest('.syep-refresh-source');
                if (!btn) return;

                var type = btn.getAttribute('data-type');
                var id = btn.getAttribute('data-id');
                var original = btn.textContent;
                btn.textContent = 'Refreshing...';
                btn.disabled = true;

                fetch(syepAdmin.ajaxUrl + 'refresh', {
                    method: 'POST',
                    headers: {
                        'X-WP-Nonce': syepAdmin.nonce,
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ type: type, id: id })
                })
                    .then(function (r) { return r.json(); })
                    .then(function () {
                        btn.textContent = original;
                        btn.disabled = false;
                    })
                    ['catch'](function () {
                        btn.textContent = original;
                        btn.disabled = false;
                    });
            });
        },

        clearCache: function () {
            var btn = document.getElementById('syep-clear-all-cache');
            if (!btn) return;

            btn.addEventListener('click', function () {
                if (!confirm('Clear all cached data?')) return;

                var result = document.getElementById('syep-cache-result');
                result.textContent = 'Clearing...';

                fetch(syepAdmin.ajaxUrl + 'refresh', {
                    method: 'POST',
                    headers: {
                        'X-WP-Nonce': syepAdmin.nonce,
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ type: 'all', id: '' })
                })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        result.textContent = data.message || 'Cache cleared.';
                        var count = document.getElementById('syep-cache-count');
                        if (count) count.textContent = '0';
                    })
                    ['catch'](function () {
                        result.textContent = 'Failed to clear cache.';
                    });
            });
        },

        timeSlots: function () {
            var addBtn = document.getElementById('syep-add-time');
            if (!addBtn) return;

            addBtn.addEventListener('click', function () {
                var container = document.getElementById('syep-daily-times');
                var slot = document.createElement('div');
                slot.className = 'syep-time-slot';
                slot.innerHTML =
                    '<input type="time" name="syep_daily_refresh_times[]" value="08:00" />' +
                    '<button type="button" class="button syep-remove-time">&times;</button>';
                container.appendChild(slot);
                syep.removeTime(slot.querySelector('.syep-remove-time'));
            });

            document.querySelectorAll('.syep-remove-time').forEach(function (btn) {
                syep.removeTime(btn);
            });
        },

        removeTime: function (btn) {
            btn.addEventListener('click', function () {
                this.closest('.syep-time-slot').remove();
            });
        },

        refreshAll: function () {
            var btn = document.getElementById('syep-refresh-all');
            if (!btn) return;

            btn.addEventListener('click', function () {
                var result = document.getElementById('syep-refresh-all-result');
                result.textContent = 'Refreshing all sources...';
                result.className = '';
                this.disabled = true;

                fetch(syepAdmin.ajaxUrl + 'refresh', {
                    method: 'POST',
                    headers: {
                        'X-WP-Nonce': syepAdmin.nonce,
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ type: 'all', id: '' })
                })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        result.textContent = data.message || 'All sources refreshed.';
                        result.className = 'success';
                        this.disabled = false;
                    }.bind(this))
                    ['catch'](function () {
                        result.textContent = 'Refresh failed.';
                        result.className = 'error';
                        this.disabled = false;
                    }.bind(this));
            });
        },

        shortcodeGenerator: function () {
            var btn = document.getElementById('syep-generate-shortcode');
            if (!btn) return;

            var currentParams = null;

            var loadPreview = function (page) {
                var preview = document.getElementById('syep-sc-preview');
                if (!currentParams) return;

                var params = new URLSearchParams(currentParams);
                if (page) params.set('page', page);

                preview.innerHTML = '<p style="text-align:center;">Loading preview...</p>';

                fetch(syepAdmin.ajaxUrl + 'preview?' + params.toString(), {
                    headers: { 'X-WP-Nonce': syepAdmin.nonce }
                })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        preview.innerHTML = data.data || '<p>No preview available.</p>';
                        if (data.data) {
                            preview.style.display = 'block';
                            syep.attachPreviewNav();
                        }
                    })
                    ['catch'](function () {
                        preview.innerHTML = '<p>Failed to load preview.</p>';
                    });
            };

            var generate = function () {
                var source = document.getElementById('syep_sc_source');
                var layout = document.getElementById('syep_sc_layout');
                var columns = document.getElementById('syep_sc_columns');
                var max = document.getElementById('syep_sc_max');
                var output = document.getElementById('syep-sc-output');
                var code = document.getElementById('syep-sc-code');
                var result = document.getElementById('syep-sc-result');
                var preview = document.getElementById('syep-sc-preview');

                if (!source || !source.value) {
                    result.textContent = 'Please select a source.';
                    output.style.display = 'none';
                    preview.style.display = 'none';
                    return;
                }

                var parts = source.value.split('|');
                var name = source.options[source.selectedIndex].getAttribute('data-name');
                var sc = '[sk_youtube source="' + name.replace(/"/g, '&quot;') + '"';

                if (layout && layout.value !== 'grid') {
                    sc += ' layout="' + layout.value + '"';
                }
                if (columns && columns.value !== '5') {
                    sc += ' columns="' + columns.value + '"';
                }
                if (max && max.value !== '12') {
                    sc += ' max="' + max.value + '"';
                }

                var showCount = document.getElementById('syep_sc_show_count');
                if (showCount && !showCount.checked) {
                    sc += ' show_count="no"';
                }

                var paginate = document.getElementById('syep_sc_paginate');
                if (paginate && paginate.checked) {
                    sc += ' paginate="yes"';
                    var perPage = document.getElementById('syep_sc_per_page');
                    if (perPage && perPage.value !== '12') {
                        sc += ' per_page="' + perPage.value + '"';
                    }
                }

                sc += ']';

                code.textContent = sc;
                output.style.display = 'block';
                result.textContent = 'Shortcode generated!';

                var showCount = document.getElementById('syep_sc_show_count');
                var paginate = document.getElementById('syep_sc_paginate');

                currentParams = {
                    type: parts[0],
                    id: parts[1],
                    layout: layout ? layout.value : 'grid',
                    columns: columns ? columns.value : '5',
                    thumbnail: 'medium',
                    max: max ? max.value : '12',
                    show_count: showCount && showCount.checked ? 'yes' : 'no',
                    paginate: paginate && paginate.checked ? 'yes' : 'no'
                };

                loadPreview(1);
            };

            btn.addEventListener('click', generate);

            document.getElementById('syep-sc-copy').addEventListener('click', function () {
                var code = document.getElementById('syep-sc-code');
                var range = document.createRange();
                range.selectNodeContents(code);
                var sel = window.getSelection();
                sel.removeAllRanges();
                sel.addRange(range);
                try {
                    document.execCommand('copy');
                    this.textContent = 'Copied!';
                    var self = this;
                    setTimeout(function () { self.textContent = 'Copy to Clipboard'; }, 2000);
                } catch (e) {
                    this.textContent = 'Copy failed';
                }
                sel.removeAllRanges();
            });

            document.querySelectorAll('#syep_sc_source, #syep_sc_layout, #syep_sc_max, #syep_sc_show_count, #syep_sc_paginate').forEach(function (el) {
                el.addEventListener('change', generate);
            });
        },

        attachPreviewNav: function () {
            document.querySelectorAll('.syep-prev-page, .syep-next-page').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var page = this.getAttribute('data-page');
                    syep.shortcodeGenerator_loadPreview(page);
                });
            });
        },

        shortcodeGenerator_loadPreview: function (page) {
            var preview = document.getElementById('syep-sc-preview');
            if (!preview) return;

            var source = document.getElementById('syep_sc_source');
            var layout = document.getElementById('syep_sc_layout');
            var columns = document.getElementById('syep_sc_columns');
            var max = document.getElementById('syep_sc_max');
            var showCount = document.getElementById('syep_sc_show_count');
            var paginate = document.getElementById('syep_sc_paginate');
            if (!source || !source.value) return;

            var parts = source.value.split('|');

            var params = new URLSearchParams();
            params.set('type', parts[0]);
            params.set('id', parts[1]);
            params.set('layout', layout ? layout.value : 'grid');
            params.set('columns', columns ? columns.value : '5');
            params.set('thumbnail', 'medium');
            params.set('max', max ? max.value : '12');
            params.set('show_count', showCount && showCount.checked ? 'yes' : 'no');
            params.set('paginate', paginate && paginate.checked ? 'yes' : 'no');
            params.set('page', page || 1);

            preview.innerHTML = '<p style="text-align:center;">Loading preview...</p>';

            fetch(syepAdmin.ajaxUrl + 'preview?' + params.toString(), {
                headers: { 'X-WP-Nonce': syepAdmin.nonce }
            })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    preview.innerHTML = data.data || '<p>No preview available.</p>';
                    if (data.data) {
                        syep.attachPreviewNav();
                    }
                })
                ['catch'](function () {
                    preview.innerHTML = '<p>Failed to load preview.</p>';
                });
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        syep.init();
    });
})();
