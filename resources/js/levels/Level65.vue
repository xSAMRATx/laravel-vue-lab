<!--
  Level 65 — Package: Intervention Image — resize and thumbnails
  Install: composer require intervention/image   (v3; the GD driver is built into XAMPP's PHP —
  check `php -m` shows "gd". No Imagick needed.)
  Why: a 4000px phone photo in a list page is slow and heavy. Store the original once, and
  serve a small thumbnail everywhere a list or card shows it.
  Flow: pick image → FormData POST /api/uploads/thumbnail → UploadController@storeThumbnail stores
        the original, Intervention reads it, scaleDown(width: 300) shrinks a copy, save() writes
        the thumb → JSON with both URLs, dimensions and sizes → Vue shows them side by side.
-->
<script setup>
import { ref } from 'vue';
import axios from 'axios';
import BaseAlert from '../components/base/BaseAlert.vue';
import { formatBytes } from '../lib/fileSize.js';

const file = ref(null);
const busy = ref(false);
const result = ref(null); // { name, original: {url,width,height,size,path}, thumb: {…} }
const error = ref('');

function onPick(event) {
    file.value = event.target.files[0] ?? null;
    result.value = null;
    error.value = '';
}

async function upload() {
    busy.value = true;
    error.value = '';
    const form = new FormData();
    form.append('image', file.value);
    try {
        const { data } = await axios.post('/api/uploads/thumbnail', form);
        result.value = data;
    } catch (e) {
        error.value = e.response?.data?.errors?.image?.[0] ?? 'Upload failed. Is the Laravel server running?';
    } finally {
        busy.value = false;
    }
}

// Both files go: the original AND its thumbnail (paths array, see UploadController@destroy).
async function remove() {
    await axios.delete('/api/uploads', { data: { paths: [result.value.original.path, result.value.thumb.path] } });
    result.value = null;
}
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label for="level65-file" class="label">Pick a photo (JPG, PNG or WebP, max 5 MB)</label>
                <input id="level65-file" type="file" accept="image/*" class="input mt-1 w-full" data-test="thumb-file" @change="onPick" />
            </div>
            <button type="button" class="btn btn-primary" :disabled="!file || busy" data-test="thumb-upload" @click="upload">
                {{ busy ? 'Resizing…' : 'Upload + make thumbnail' }}
            </button>
        </div>
        <p class="text-sm text-muted">Tip: a big photo shows the difference best. A small image stays as it is — <code class="font-mono">scaleDown()</code> never enlarges.</p>

        <BaseAlert v-if="error" tone="danger" title="Not uploaded" data-test="thumb-error">{{ error }}</BaseAlert>

        <div v-if="result" class="space-y-3" data-test="thumb-result">
            <div class="grid gap-3 sm:grid-cols-2">
                <figure class="panel space-y-2">
                    <img :src="result.original.url" :alt="result.name" class="max-h-56 w-auto rounded-lg ring-1 ring-line" data-test="thumb-original-img" />
                    <figcaption class="text-sm" data-test="thumb-original-info">
                        <span class="font-medium">Original</span>
                        <span class="text-muted"> · {{ result.original.width }} × {{ result.original.height }} px · {{ formatBytes(result.original.size) }}</span>
                    </figcaption>
                </figure>
                <figure class="panel space-y-2">
                    <img :src="result.thumb.url" :alt="`${result.name} thumbnail`" class="max-h-56 w-auto rounded-lg ring-1 ring-line" data-test="thumb-img" />
                    <figcaption class="text-sm" data-test="thumb-info">
                        <span class="font-medium">Thumbnail (300 px wide)</span>
                        <span class="text-muted"> · {{ result.thumb.width }} × {{ result.thumb.height }} px · {{ formatBytes(result.thumb.size) }}</span>
                    </figcaption>
                </figure>
            </div>
            <button type="button" class="btn btn-secondary btn-sm" data-test="thumb-delete" @click="remove">Delete both from the server</button>
        </div>
    </div>
</template>
