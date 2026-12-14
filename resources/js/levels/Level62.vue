<!--
  Level 62 — Upload a file with FormData and a progress bar
  JSON cannot carry a file, so the browser sends multipart/form-data instead: FormData is the
  box you put the file (and any normal fields) into, axios posts the box.
  Flow: pick a file → FormData.append('file', file) → axios.post('/api/uploads', form, { onUploadProgress })
        → UploadController@store → $file->store('uploads', 'public') → JSON { name, path, url, size }.
  On your PC the upload is so fast the bar jumps to 100% — on a real server you see it climb.
  The file lands in storage/app/public/uploads; its URL opens after `php artisan storage:link`.
-->
<script setup>
import { ref } from 'vue';
import axios from 'axios';
import BaseAlert from '../components/base/BaseAlert.vue';
import { formatBytes } from '../lib/fileSize.js';

const file = ref(null); // the File object the browser gives us, or null
const percent = ref(0);
const uploading = ref(false);
const result = ref(null); // Laravel's answer: { name, path, url, size, mime }
const error = ref('');

// <input type="file"> does not work with v-model (browsers won't let JS set its value),
// so read the picked file from the change event: event.target.files[0].
function onPick(event) {
    file.value = event.target.files[0] ?? null;
    result.value = null;
    error.value = '';
    percent.value = 0;
}

async function upload() {
    if (!file.value) return;
    uploading.value = true;
    error.value = '';

    const form = new FormData();
    form.append('file', file.value); // the key 'file' must match $request->file('file') in Laravel

    try {
        const { data } = await axios.post('/api/uploads', form, {
            // axios calls this while the bytes go up: loaded / total = how far we are.
            onUploadProgress: (event) => {
                percent.value = event.total ? Math.round((event.loaded / event.total) * 100) : 0;
            },
        });
        result.value = data;
        percent.value = 100;
    } catch (e) {
        // 422 = Laravel's validation (e.g. bigger than 5 MB); anything else is a server problem.
        error.value = e.response?.data?.errors?.file?.[0] ?? 'Upload failed. Is the Laravel server running?';
    } finally {
        uploading.value = false;
    }
}

// Clean up after the demo: send the path Laravel gave us back to DELETE /api/uploads.
async function remove() {
    await axios.delete('/api/uploads', { data: { paths: [result.value.path] } });
    result.value = null;
    percent.value = 0;
}
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label for="level62-file" class="label">Pick any file (max 5 MB)</label>
                <input id="level62-file" type="file" class="input mt-1 w-full" data-test="upload-file" @change="onPick" />
            </div>
            <button type="button" class="btn btn-primary" :disabled="!file || uploading" data-test="upload-button" @click="upload">
                {{ uploading ? 'Uploading…' : 'Upload' }}
            </button>
        </div>

        <p v-if="file" class="text-sm text-muted" data-test="picked">
            {{ file.name }} · {{ formatBytes(file.size) }} · {{ file.type || 'unknown type' }}
        </p>

        <!-- The progress bar: a track div and a fill div whose width is the percent.
             role="progressbar" + aria values let screen readers announce it too.
             The fill width is a bound :style because it changes with every progress event —
             Tailwind classes are fixed at build time and can't express "37% right now". -->
        <div v-if="uploading || percent > 0" class="space-y-1">
            <div class="h-3 overflow-hidden rounded-full bg-subtle ring-1 ring-inset ring-line" role="progressbar" :aria-valuenow="percent" aria-valuemin="0" aria-valuemax="100">
                <div class="h-full rounded-full bg-brand-600 transition-[width] duration-200" :style="{ width: `${percent}%` }" data-test="progress-fill"></div>
            </div>
            <p class="text-sm text-muted" data-test="progress-text">{{ percent }}% uploaded</p>
        </div>

        <BaseAlert v-if="error" tone="danger" title="Not uploaded" data-test="upload-error">{{ error }}</BaseAlert>

        <div v-if="result" class="panel space-y-2 text-sm" data-test="upload-result">
            <p><span class="text-muted">Saved as</span> <span class="font-mono">{{ result.path }}</span> ({{ formatBytes(result.size) }})</p>
            <p>
                <span class="text-muted">URL:</span>
                <a :href="result.url" target="_blank" rel="noopener" class="link break-all" data-test="upload-url">{{ result.url }}</a>
            </p>
            <p class="text-muted">If that link 404s, run <code class="font-mono">php artisan storage:link</code> once and check APP_URL in .env is http://localhost:8000.</p>
            <button type="button" class="btn btn-secondary btn-sm" data-test="upload-delete" @click="remove">Delete it from the server</button>
        </div>
    </div>
</template>
