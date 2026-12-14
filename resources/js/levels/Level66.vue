<!--
  Level 66 — Package: spatie/laravel-medialibrary — files attached to models
  Install: composer require spatie/laravel-medialibrary
           php artisan vendor:publish --provider="Spatie\MediaLibrary\MediaLibraryServiceProvider" --tag="medialibrary-migrations" --tag="medialibrary-config"
           php artisan migrate   +   php artisan storage:link
  Levels 62–65 stored loose files and YOU remembered their paths. Here each photo belongs to a
  Deal: the package keeps a row in the media table, makes the "thumb" conversion declared in
  Deal::registerMediaConversions(), and deleting removes row + file + thumbnails together.
  Flow: pick a deal → GET /api/deals/{id}/media lists its "photos" collection → upload POSTs
        FormData to the same URL → $deal->addMedia(...)->toMediaCollection('photos') → JSON.
-->
<script setup>
import { onMounted, ref, watch } from 'vue';
import axios from 'axios';
import BaseAlert from '../components/base/BaseAlert.vue';
import { formatBytes } from '../lib/fileSize.js';

const deals = ref([]);
const dealId = ref(null);
const media = ref([]);
const file = ref(null);
const busy = ref(false);
const error = ref('');

async function loadDeals() {
    const { data } = await axios.get('/api/deals'); // the lab deals from module 2 (a plain array: JsonResource::withoutWrapping())
    deals.value = data;
    dealId.value = deals.value[0]?.id ?? null;
}

async function loadMedia() {
    if (!dealId.value) return;
    const { data } = await axios.get(`/api/deals/${dealId.value}/media`);
    media.value = data.media;
}

function onPick(event) {
    file.value = event.target.files[0] ?? null;
    error.value = '';
}

async function upload() {
    busy.value = true;
    error.value = '';
    const form = new FormData();
    form.append('image', file.value);
    try {
        await axios.post(`/api/deals/${dealId.value}/media`, form);
        file.value = null;
        await loadMedia(); // reload the collection: original + thumb are ready (nonQueued conversion)
    } catch (e) {
        error.value = e.response?.data?.errors?.image?.[0] ?? e.response?.data?.message ?? 'Upload failed. Is the Laravel server running?';
    } finally {
        busy.value = false;
    }
}

async function remove(item) {
    await axios.delete(`/api/deals/${dealId.value}/media/${item.id}`);
    await loadMedia();
}

watch(dealId, loadMedia);
onMounted(loadDeals);
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label for="level66-deal" class="label">Deal</label>
                <select id="level66-deal" v-model="dealId" class="input mt-1 w-full" data-test="media-deal">
                    <option v-for="deal in deals" :key="deal.id" :value="deal.id">{{ deal.title }}</option>
                </select>
            </div>
            <div>
                <label for="level66-file" class="label">Photo for this deal (max 5 MB)</label>
                <input id="level66-file" type="file" accept="image/*" class="input mt-1 w-full" data-test="media-file" @change="onPick" />
            </div>
            <button type="button" class="btn btn-primary" :disabled="!file || busy || !dealId" data-test="media-upload" @click="upload">
                {{ busy ? 'Attaching…' : 'Attach photo' }}
            </button>
        </div>

        <BaseAlert v-if="error" tone="danger" title="Not attached" data-test="media-error">{{ error }}</BaseAlert>

        <p class="text-sm text-muted" data-test="media-count">{{ media.length }} photo(s) attached to this deal — they stay after a reload, because they belong to the deal.</p>

        <ul v-if="media.length" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <li v-for="item in media" :key="item.id" class="panel space-y-2" data-test="media-item">
                <!-- The list shows the thumb conversion; clicking opens the original. -->
                <a :href="item.url" target="_blank" rel="noopener">
                    <img :src="item.thumb_url" :alt="item.name" class="max-h-40 w-auto rounded-lg ring-1 ring-line" data-test="media-thumb" />
                </a>
                <p class="text-sm">
                    <span class="font-medium">{{ item.file_name }}</span>
                    <span class="text-muted"> · {{ formatBytes(item.size) }}</span>
                </p>
                <button type="button" class="btn btn-secondary btn-sm" data-test="media-delete" @click="remove(item)">Delete photo</button>
            </li>
        </ul>
        <p v-else class="text-sm text-muted">No photos yet. Attach one above, then reload the page — it is still here.</p>
    </div>
</template>
