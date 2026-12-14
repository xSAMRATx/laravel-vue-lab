<!--
  Level 70 — Many-to-many with pivot data: deals and tags
  Flow: pick a deal → GET /api/deals/{id}/tags (deal + its tags + every tag)
        → tick checkboxes → PUT the same URL → $deal->tags()->sync(...) attaches new tags,
        detaches unticked ones and writes is_featured on the pivot row, in one call.
  is_featured lives on the LINK (deal_tag), not on the deal or the tag: the same tag can be
  featured on one deal and plain on another.
-->
<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import axios from 'axios';
import BaseBadge from '../components/base/BaseBadge.vue';

const deals = ref([]);
const dealId = ref(null);
const allTags = ref([]);
const attached = ref({}); // tagId → is_featured (only attached tags are keys)
const saved = ref('');

const attachedTags = computed(() =>
    allTags.value.filter((tag) => tag.id in attached.value).map((tag) => ({ ...tag, is_featured: attached.value[tag.id] })),
);

async function loadDeals() {
    const { data } = await axios.get('/api/deals');
    deals.value = data;
    dealId.value = data[0]?.id ?? null;
}

async function loadTags() {
    if (!dealId.value) return;
    const { data } = await axios.get(`/api/deals/${dealId.value}/tags`);
    allTags.value = data.all_tags;
    attached.value = Object.fromEntries(data.deal.tags.map((tag) => [tag.id, tag.is_featured]));
    saved.value = '';
}

function toggleTag(tag, event) {
    const next = { ...attached.value };
    if (event.target.checked) next[tag.id] = false; // attach, not featured (yet)
    else delete next[tag.id]; // detach on save
    attached.value = next;
}

async function save() {
    const tags = Object.entries(attached.value).map(([id, isFeatured]) => ({ id: Number(id), is_featured: isFeatured }));
    const { data } = await axios.put(`/api/deals/${dealId.value}/tags`, { tags }); // sync() does attach + detach + pivot
    attached.value = Object.fromEntries(data.deal.tags.map((tag) => [tag.id, tag.is_featured]));
    saved.value = 'Saved with sync(). Reload the page — the ticks stay.';
}

watch(dealId, loadTags);
onMounted(loadDeals);
</script>

<template>
    <div class="space-y-4">
        <div>
            <label for="level70-deal" class="label">Deal</label>
            <select id="level70-deal" v-model="dealId" class="input mt-1 w-full" data-test="tags-deal">
                <option v-for="deal in deals" :key="deal.id" :value="deal.id">{{ deal.title }}</option>
            </select>
        </div>

        <ul class="space-y-2">
            <li v-for="tag in allTags" :key="tag.id" class="panel flex flex-wrap items-center gap-3" data-test="tag-row">
                <label class="flex items-center gap-2">
                    <input
                        type="checkbox"
                        class="size-4 accent-brand-700"
                        :checked="tag.id in attached"
                        :data-test="`tag-check-${tag.slug}`"
                        @change="toggleTag(tag, $event)"
                    />
                    <span class="font-medium">{{ tag.name }}</span>
                </label>
                <label class="flex items-center gap-2 text-sm text-muted">
                    <input
                        v-model="attached[tag.id]"
                        type="checkbox"
                        class="size-4 accent-amber-600"
                        :disabled="!(tag.id in attached)"
                        :data-test="`tag-featured-${tag.slug}`"
                    />
                    featured on this deal (pivot data)
                </label>
            </li>
        </ul>

        <div class="flex flex-wrap items-center gap-3">
            <button type="button" class="btn btn-primary" data-test="tags-save" :disabled="!dealId" @click="save">Save tags (sync)</button>
            <p v-if="saved" class="text-sm text-muted" data-test="tags-saved">{{ saved }}</p>
        </div>

        <p class="flex flex-wrap items-center gap-2 text-sm" data-test="tags-summary">
            This deal's tags:
            <template v-if="attachedTags.length">
                <BaseBadge v-for="tag in attachedTags" :key="tag.id" :tone="tag.is_featured ? 'amber' : 'sky'" data-test="attached-tag">
                    {{ tag.name }}{{ tag.is_featured ? ' ★ featured' : '' }}
                </BaseBadge>
            </template>
            <span v-else class="text-muted">none yet — tick some above and save.</span>
        </p>
    </div>
</template>
