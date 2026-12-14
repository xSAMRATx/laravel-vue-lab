<!--
  Level 87 — Import from Excel/CSV with validation
  Flow: pick a file → FormData POST /api/deals-import (module 8 upload pattern)
  → DealsImport validates EVERY row (same rules as creating a deal) → valid
  rows are saved and tagged "imported", invalid rows are skipped and reported
  with their spreadsheet row number. Limits: .xlsx/.csv, 1 MB, 200 rows.
  Download the sample first: its last row is broken on purpose.
-->
<script setup>
import { ref } from 'vue';
import axios from 'axios';

const file = ref(null);
const result = ref(null);
const error = ref('');
const busy = ref(false);

function pick(event) {
    file.value = event.target.files[0] ?? null;
    result.value = null;
    error.value = '';
}

async function upload() {
    if (!file.value) return;
    busy.value = true;
    error.value = '';
    try {
        const form = new FormData();
        form.append('file', file.value);
        const { data } = await axios.post('/api/deals-import', form);
        result.value = data;
    } catch (e) {
        // 422 = file type/size/row-count problem (row problems come back as data, not errors)
        error.value = e.response?.data?.message || 'Upload failed.';
        const errors = e.response?.data?.errors?.file;
        if (errors?.length) error.value = errors[0];
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <div class="space-y-4">
        <div class="card space-y-3 p-4">
            <div class="flex flex-wrap items-center gap-2">
                <a href="/api/deals-import/sample" class="btn btn-secondary" data-test="import-sample" download>
                    Download sample CSV
                </a>
                <span class="text-sm text-muted">2 good rows + 1 broken row, so you see both outcomes.</span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <input type="file" accept=".xlsx,.csv" class="input" data-test="import-file" @change="pick">
                <button type="button" class="btn btn-primary" data-test="import-upload" :disabled="!file || busy" @click="upload">
                    Import deals
                </button>
            </div>
            <p class="text-sm text-muted">Columns: title, price, active (1/0), airline_id (optional). Max 1 MB / 200 rows. Imported deals are lab deals tagged “imported”.</p>

            <p v-if="error" class="text-sm font-medium" data-test="import-error">{{ error }}</p>

            <div v-if="result" class="space-y-2" data-test="import-result">
                <p class="text-sm font-medium" data-test="import-count">
                    Imported {{ result.imported }} deal(s){{ result.titles.length ? `: ${result.titles.join(', ')}` : '' }}
                </p>
                <ul v-if="result.errors.length" class="space-y-1 text-sm" data-test="import-errors">
                    <li v-for="(rowError, i) in result.errors" :key="i" class="panel" data-test="import-row-error">
                        Row {{ rowError.row }}: {{ rowError.errors.join(' ') }}
                    </li>
                </ul>
                <p v-else class="text-sm text-muted">No row errors — every row was valid.</p>
            </div>
        </div>
    </div>
</template>
