<!--
  Level 11 — GET a list from Laravel with axios
  Flow: onMounted → axios.get('/api/deals') → routes/api.php → DealController@index → Deal model → JSON → deals.value
-->
<script setup>
import { onMounted, ref } from 'vue';
import axios from 'axios';

const deals = ref([]);
const loading = ref(true); // always show SOMETHING while waiting
const error = ref('');

async function load() {
    loading.value = true;
    error.value = '';
    try {
        const response = await axios.get('/api/deals'); // wait for Laravel's answer
        deals.value = response.data;                    // response.data = the JSON, already turned into JS
    } catch (e) {
        error.value = 'Could not load deals.';          // network down, 500 error, …
    } finally {
        loading.value = false;                          // runs after success AND after error
    }
}

// onMounted = "when this component appears on the page"
onMounted(load);
</script>

<template>
    <p v-if="loading" class="text-muted">Loading deals…</p>
    <p v-else-if="error" class="text-danger">{{ error }}</p>
    <ul v-else class="divide-y divide-line" data-test="deal-list">
        <li v-for="deal in deals" :key="deal.id" class="flex justify-between py-2">
            <span>{{ deal.title }}</span>
            <span class="text-muted">{{ deal.price_label }}</span>
        </li>
    </ul>
    <button type="button" class="btn btn-secondary mt-3" @click="load">Reload</button>
</template>
