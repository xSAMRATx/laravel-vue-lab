<!--
  Level 64 — Validate type and size (both sides)
  Browser check = fast and friendly. Server check = the real protection, because anyone can
  skip the browser (curl, Postman, devtools). You need BOTH, with the same rules.
  Flow: pick image + title + category → Vue checks type/size instantly → FormData POST
        /api/uploads/validated → UploadImageRequest rules (image, mimes, max:2048…)
        → 201 with the stored file, or 422 with errors Vue shows under the fields.
  Try it: pick a .txt file or a photo over 2 MB. Then tick "Skip the browser check" and send
  again — Laravel still refuses, and its 422 message appears instead.
-->
<script setup>
import { ref } from 'vue';
import axios from 'axios';
import BaseAlert from '../components/base/BaseAlert.vue';
import BaseInput from '../components/base/BaseInput.vue';
import { formatBytes } from '../lib/fileSize.js';

const MAX_BYTES = 2 * 1024 * 1024; // keep in sync with max:2048 (KB) in UploadImageRequest
const ALLOWED = ['image/jpeg', 'image/png', 'image/webp']; // same list as mimes:jpg,jpeg,png,webp

const file = ref(null);
const title = ref('');
const category = ref('gallery');
const skipBrowserCheck = ref(false);
const clientError = ref(''); // from Vue's own check, before anything is sent
const serverErrors = ref({}); // from Laravel's 422: { image: ['...'], title: ['...'] }
const result = ref(null);

function onPick(event) {
    file.value = event.target.files[0] ?? null;
    clientError.value = '';
    serverErrors.value = {};
    result.value = null;
}

// The browser side: instant, friendly, and only a courtesy — the server repeats every check.
function checkInBrowser() {
    if (!file.value) return 'Please choose an image first.';
    if (!ALLOWED.includes(file.value.type)) return `That is a ${file.value.type || 'unknown'} file. Only JPG, PNG or WebP images are allowed.`;
    if (file.value.size > MAX_BYTES) return `That image is ${formatBytes(file.value.size)}. The limit is 2 MB.`;
    return '';
}

async function upload() {
    clientError.value = '';
    serverErrors.value = {};
    result.value = null;

    if (!skipBrowserCheck.value) {
        clientError.value = checkInBrowser();
        if (clientError.value) return; // stop here: no request was sent at all
    }

    const form = new FormData();
    if (file.value) form.append('image', file.value);
    form.append('title', title.value);
    form.append('category', category.value);

    try {
        const { data } = await axios.post('/api/uploads/validated', form);
        result.value = data;
    } catch (e) {
        if (e.response?.status === 422) {
            serverErrors.value = e.response.data.errors; // show Laravel's words under each field
        } else {
            clientError.value = 'Upload failed. Is the Laravel server running?';
        }
    }
}

async function remove() {
    await axios.delete('/api/uploads', { data: { paths: [result.value.path] } });
    result.value = null;
}
</script>

<template>
    <div class="space-y-4">
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="level64-file" class="label">Image (JPG, PNG or WebP, max 2 MB)</label>
                <input id="level64-file" type="file" class="input mt-1 w-full" data-test="valid-file" @change="onPick" />
                <p v-if="serverErrors.image" class="mt-1 text-xs text-danger" data-test="valid-image-error">{{ serverErrors.image[0] }}</p>
            </div>
            <BaseInput v-model="title" label="Title" placeholder="Cox's Bazar sunset" :error="serverErrors.title?.[0] ?? ''" data-test="valid-title" />
            <div>
                <label for="level64-category" class="label">Category</label>
                <select id="level64-category" v-model="category" class="input mt-1 w-full" data-test="valid-category">
                    <option value="banner">banner</option>
                    <option value="avatar">avatar</option>
                    <option value="gallery">gallery</option>
                </select>
                <p v-if="serverErrors.category" class="mt-1 text-xs text-danger">{{ serverErrors.category[0] }}</p>
            </div>
            <label class="flex items-center gap-2 self-end pb-2 text-sm">
                <input v-model="skipBrowserCheck" type="checkbox" class="size-4 accent-brand-700" data-test="valid-skip" />
                Skip the browser check (prove the server still refuses)
            </label>
        </div>

        <p v-if="file" class="text-sm text-muted" data-test="valid-picked">{{ file.name }} · {{ formatBytes(file.size) }} · {{ file.type || 'unknown type' }}</p>

        <button type="button" class="btn btn-primary" data-test="valid-upload" @click="upload">Upload</button>

        <BaseAlert v-if="clientError" tone="warning" title="Stopped in the browser — nothing was sent" data-test="valid-client-error">{{ clientError }}</BaseAlert>
        <BaseAlert v-if="Object.keys(serverErrors).length" tone="danger" title="Laravel said no (422)" data-test="valid-server-error">
            The request reached the server and UploadImageRequest refused it. Its messages are under the fields above.
        </BaseAlert>

        <div v-if="result" class="panel space-y-2 text-sm" data-test="valid-result">
            <p><span class="font-medium">{{ result.title }}</span> <span class="text-muted">({{ result.category }}, {{ formatBytes(result.size) }})</span></p>
            <img :src="result.url" :alt="result.title" class="max-h-48 w-auto rounded-lg ring-1 ring-line" data-test="valid-img" />
            <div>
                <button type="button" class="btn btn-secondary btn-sm" data-test="valid-delete" @click="remove">Delete it from the server</button>
            </div>
        </div>
    </div>
</template>
