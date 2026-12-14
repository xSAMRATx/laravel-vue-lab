<!--
  Level 63 — Image preview before upload
  The user should SEE the photo before it goes to the server. URL.createObjectURL(file) makes a
  temporary local URL (blob:…) that points at the file in the browser's memory — no upload yet,
  no server involved. When you replace or clear it, URL.revokeObjectURL() frees that memory.
  Flow: pick image → createObjectURL → <img :src="preview"> shows it instantly → Upload sends the
        same File with FormData to /api/uploads (level 62) → Laravel answers the real URL.
-->
<script setup>
import { onBeforeUnmount, ref } from 'vue';
import axios from 'axios';
import BaseAlert from '../components/base/BaseAlert.vue';
import { formatBytes } from '../lib/fileSize.js';

const file = ref(null);
const preview = ref(''); // the blob: URL, only alive in this tab
const dimensions = ref(''); // "1200 × 800" once the preview image has loaded
const result = ref(null);
const error = ref('');

function onPick(event) {
    const picked = event.target.files[0] ?? null;

    // Always free the old preview first, or every pick leaks a copy of the image in memory.
    if (preview.value) URL.revokeObjectURL(preview.value);
    preview.value = '';
    dimensions.value = '';
    result.value = null;
    error.value = '';
    file.value = picked;

    if (picked) preview.value = URL.createObjectURL(picked); // instant, still 100% local
}

// The <img> tells us the real pixel size when it loads: naturalWidth/naturalHeight.
function onPreviewLoad(event) {
    dimensions.value = `${event.target.naturalWidth} × ${event.target.naturalHeight} px`;
}

async function upload() {
    const form = new FormData();
    form.append('file', file.value);
    try {
        const { data } = await axios.post('/api/uploads', form);
        result.value = data;
    } catch (e) {
        error.value = e.response?.data?.errors?.file?.[0] ?? 'Upload failed. Is the Laravel server running?';
    }
}

async function remove() {
    await axios.delete('/api/uploads', { data: { paths: [result.value.path] } });
    result.value = null;
}

// Leaving the level: free the blob URL too (the component is about to be destroyed).
onBeforeUnmount(() => {
    if (preview.value) URL.revokeObjectURL(preview.value);
});
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label for="level63-file" class="label">Pick an image</label>
                <!-- accept= only filters the file picker dialog; it is NOT validation (level 64) -->
                <input id="level63-file" type="file" accept="image/*" class="input mt-1 w-full" data-test="preview-file" @change="onPick" />
            </div>
            <button type="button" class="btn btn-primary" :disabled="!file" data-test="preview-upload" @click="upload">Upload this image</button>
        </div>

        <figure v-if="preview" class="panel space-y-2">
            <img :src="preview" :alt="file?.name" class="max-h-64 w-auto rounded-lg ring-1 ring-line" data-test="preview-img" @load="onPreviewLoad" />
            <figcaption class="text-sm text-muted" data-test="preview-info">
                {{ file.name }} · {{ formatBytes(file.size) }}<span v-if="dimensions"> · {{ dimensions }}</span>
                — this preview is local only, nothing was sent yet.
            </figcaption>
        </figure>
        <p v-else class="text-sm text-muted">No image picked yet. The preview appears here the moment you choose one.</p>

        <BaseAlert v-if="error" tone="danger" title="Not uploaded" data-test="preview-error">{{ error }}</BaseAlert>

        <div v-if="result" class="panel space-y-2 text-sm" data-test="preview-result">
            <p>Now it is on the server: <a :href="result.url" target="_blank" rel="noopener" class="link break-all" data-test="preview-url">{{ result.url }}</a></p>
            <button type="button" class="btn btn-secondary btn-sm" data-test="preview-delete" @click="remove">Delete it from the server</button>
        </div>
    </div>
</template>
