<!--
  Level 25 — Navigate from code: router.push()
  Use it after something happens (a form saved, a search) instead of a link.
  Flow: submit → router.push({ name: 'demo-deal', params: { id } }) → router.js → DealDetail.vue
-->
<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';

const router = useRouter();
const id = ref(2);

function go() {
    router.push({ name: 'demo-deal', params: { id: id.value } }); // push = adds a Back-button step
}
</script>

<template>
    <form class="flex items-center gap-2" @submit.prevent="go">
        <span>Open deal #</span>
        <input v-model.number="id" data-test="go-id" type="number" min="1" class="w-20 rounded border px-2 py-1" />
        <button class="rounded bg-emerald-600 px-3 py-1 text-white">Go</button>
    </form>
    <p class="mt-2 text-sm text-slate-500">After it opens, use the page's "← Back" button (router.back()).</p>
</template>
