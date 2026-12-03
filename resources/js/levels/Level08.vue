<!--
  Level 8 — props and emits: parent ↔ child components
  Parent passes data DOWN with props (:deal="..."), child sends events UP with emit (@book="...").
-->
<script setup>
import { ref } from 'vue';
import DealCard from '../components/demo/DealCard.vue';

const deals = [
    { id: 1, title: 'Dhaka → Bangkok', price: 32000 },
    { id: 2, title: 'Dhaka → Dubai', price: 58000 },
    { id: 3, title: 'Dhaka → Kathmandu', price: 24500 },
];

const bookedIds = ref([]); // the PARENT owns this state

function onBook(id) {
    bookedIds.value.push(id);
}
</script>

<template>
    <p class="mb-3 text-sm" data-test="booked-count">Booked: {{ bookedIds.length }} of {{ deals.length }}</p>
    <div class="grid gap-3 sm:grid-cols-3">
        <!-- :deal and :booked are props going down; @book listens for the child's emit -->
        <DealCard v-for="deal in deals" :key="deal.id" :deal="deal" :booked="bookedIds.includes(deal.id)" @book="onBook" />
    </div>
</template>
