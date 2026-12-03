<!--
  Level 16 — DELETE: remove a deal (with a "Sure?" step)
  Flow: click Delete → click "Sure?" → axios.delete('/api/deals/5') → DealController@destroy → 204 No Content → remove from list
-->
<script setup>
import { onMounted, ref } from 'vue';
import axios from 'axios';

const deals = ref([]);
const askingId = ref(null); // which row shows "Sure?"

onMounted(async () => {
    deals.value = (await axios.get('/api/deals')).data;
});

async function destroy(id) {
    await axios.delete(`/api/deals/${id}`);                         // 204 = deleted, no body
    deals.value = deals.value.filter((deal) => deal.id !== id);    // update the screen without reloading
    askingId.value = null;
}
</script>

<template>
    <ul class="divide-y divide-line" data-test="delete-list">
        <li v-for="deal in deals" :key="deal.id" class="flex items-center justify-between py-2">
            <span>{{ deal.title }}</span>
            <span v-if="askingId === deal.id" class="flex gap-2 text-sm">
                <button type="button" class="rounded bg-red-600 px-2 py-0.5 text-white" @click="destroy(deal.id)">Sure? Delete</button>
                <button type="button" class="text-muted" @click="askingId = null">Keep</button>
            </span>
            <button v-else type="button" class="text-sm text-danger hover:underline" @click="askingId = deal.id">Delete</button>
        </li>
    </ul>
    <p v-if="deals.length === 0" class="text-muted">No deals left. Run <code>php artisan migrate:fresh --seed</code> to get them back.</p>
</template>
