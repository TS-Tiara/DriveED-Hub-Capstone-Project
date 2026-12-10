<style>
    .batch-selection-toolbar {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin: 0 0 12px;
        padding: 10px 14px;
        border: 1px solid #bfdbfe;
        border-radius: 8px;
        background: #eff6ff;
        color: #1e3a8a;
        font-size: 0.9rem;
    }

    .batch-selection-toolbar[hidden] {
        display: none;
    }

    .batch-selection-toolbar button {
        border: 0;
        background: transparent;
        color: #1d4ed8;
        cursor: pointer;
        font: inherit;
        font-weight: 600;
        text-decoration: underline;
    }

    .batch-selection-controls {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-left: auto;
    }

    .batch-selection-controls select {
        min-height: 34px;
        padding: 5px 9px;
        border: 1px solid #93c5fd;
        border-radius: 6px;
        background: #fff;
        color: #1e3a8a;
        font: inherit;
    }

    .batch-selection-controls button {
        padding: 7px 12px;
        border-radius: 6px;
        background: #2563eb;
        color: #fff;
        text-decoration: none;
    }

    .batch-selection-controls button:disabled {
        cursor: not-allowed;
        opacity: 0.55;
    }

    [data-batch-select],
    [data-batch-select-all] {
        width: 16px;
        height: 16px;
        accent-color: #2563eb;
        cursor: pointer;
    }
</style>

<div class="batch-selection-toolbar" data-batch-selection-toolbar role="status" aria-live="polite" hidden>
    <span><strong data-batch-selected-count>0</strong> selected</span>
    <button type="button" data-batch-selection-clear>Clear selection</button>
    <form class="batch-selection-controls" method="POST" action="{{ $batchEndpoint }}" data-batch-selection-form data-no-ajax data-no-submit-guard>
        @csrf
        <select name="action" data-batch-action required aria-label="Bulk action">
            <option value="">Choose an action</option>
            @foreach($batchActions as $action)
                <option value="{{ $action['value'] }}"
                    @if(!empty($action['requiresType'])) data-requires-type="{{ $action['requiresType'] }}" @endif
                    @if(!empty($action['confirmation'])) data-confirmation="{{ $action['confirmation'] }}" @endif>
                    {{ $action['label'] }}
                </option>
            @endforeach
        </select>
        <button type="submit" data-batch-apply disabled>Apply</button>
    </form>
</div>

<script>
    (function () {
        if (window.batchSelectionControlsInitialized) return;
        window.batchSelectionControlsInitialized = true;

        function updateBatchSelection() {
            const checkboxes = Array.from(document.querySelectorAll('[data-batch-select]'))
                .filter(function (checkbox) { return !checkbox.disabled; });
            const selected = checkboxes.filter(function (checkbox) { return checkbox.checked; });
            const selectedCount = selected.length;

            document.querySelectorAll('[data-batch-selection-toolbar]').forEach(function (toolbar) {
                toolbar.hidden = selectedCount === 0;
                const count = toolbar.querySelector('[data-batch-selected-count]');
                if (count) count.textContent = String(selectedCount);

                const action = toolbar.querySelector('[data-batch-action]');
                const apply = toolbar.querySelector('[data-batch-apply]');
                if (action) {
                    Array.from(action.options).forEach(function (option) {
                        const requiredType = option.dataset.requiresType;
                        option.disabled = Boolean(requiredType)
                            && (selectedCount === 0 || selected.some(function (checkbox) {
                                return checkbox.dataset.batchType !== requiredType;
                            }));
                    });
                    if (action.selectedOptions[0]?.disabled) action.value = '';
                }
                if (apply) apply.disabled = selectedCount === 0 || !action || !action.value;
            });

            document.querySelectorAll('[data-batch-select-all]').forEach(function (master) {
                const table = master.closest('table');
                const rows = table
                    ? Array.from(table.querySelectorAll('[data-batch-select]')).filter(function (checkbox) {
                        return !checkbox.disabled;
                    })
                    : [];
                const checkedCount = rows.filter(function (checkbox) { return checkbox.checked; }).length;
                master.checked = rows.length > 0 && checkedCount === rows.length;
                master.indeterminate = checkedCount > 0 && checkedCount < rows.length;
                master.disabled = rows.length === 0;
            });
        }

        document.addEventListener('change', function (event) {
            if (event.target.matches('[data-batch-select-all]')) {
                const table = event.target.closest('table');
                if (table) {
                    table.querySelectorAll('[data-batch-select]:not(:disabled)').forEach(function (checkbox) {
                        checkbox.checked = event.target.checked;
                    });
                }
                updateBatchSelection();
            } else if (event.target.matches('[data-batch-select]')) {
                updateBatchSelection();
            }
        });

        document.addEventListener('click', function (event) {
            if (!event.target.closest('[data-batch-selection-clear]')) return;
            document.querySelectorAll('[data-batch-select]:not(:disabled), [data-batch-select-all]').forEach(function (checkbox) {
                checkbox.checked = false;
                checkbox.indeterminate = false;
            });
            updateBatchSelection();
        });

        document.addEventListener('change', function (event) {
            if (event.target.matches('[data-batch-action]')) updateBatchSelection();
        });

        document.addEventListener('submit', async function (event) {
            const form = event.target.closest('[data-batch-selection-form]');
            if (!form) return;

            event.preventDefault();
            const selected = Array.from(document.querySelectorAll('[data-batch-select]:checked'))
                .filter(function (checkbox) { return !checkbox.disabled; });
            const action = form.querySelector('[data-batch-action]');
            const option = action && action.selectedOptions[0];
            if (selected.length === 0 || !option || !option.value) return;

            const confirmation = option.dataset.confirmation;
            if (confirmation && !window.confirm(confirmation.replace('{count}', String(selected.length)))) return;

            if (selected.some(function (checkbox) { return !checkbox.dataset.batchSelectId; })) {
                window.alert('A selected row is missing its record ID. Refresh the page and try again.');
                return;
            }

            const payload = new FormData(form);
            selected.forEach(function (checkbox, index) {
                const id = checkbox.dataset.batchSelectId;

                if (checkbox.dataset.batchType) {
                    payload.append('records[' + index + '][id]', id);
                    payload.append('records[' + index + '][type]', checkbox.dataset.batchType);
                } else {
                    payload.append('ids[]', id);
                }
            });

            const apply = form.querySelector('[data-batch-apply]');
            if (apply) apply.disabled = true;

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: payload,
                });
                const contentType = response.headers.get('content-type') || '';
                const result = contentType.includes('application/json') ? await response.json() : null;

                if (!response.ok || !result || result.success !== true) {
                    const validationMessage = result && result.errors
                        ? Object.keys(result.errors).map(function (key) {
                            return result.errors[key][0];
                        }).find(Boolean)
                        : null;
                    throw new Error(validationMessage || (result && result.message) || 'The bulk action could not be completed.');
                }

                window.alert(result.message || 'Bulk action completed.');
                if (typeof window.loadContent === 'function') {
                    window.loadContent(window.location.pathname + window.location.search);
                } else {
                    window.location.reload();
                }
            } catch (error) {
                window.alert(error.message || 'The bulk action could not be completed.');
                updateBatchSelection();
            }
        });

        updateBatchSelection();
    })();
</script>
