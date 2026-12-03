<!--
  components/demo/DealCard.vue — a CHILD component used by level 8.
  Data comes IN with props (read-only). Messages go OUT with emit — the parent decides what to do.
-->
<script setup>
// Vue 3.5: destructure props directly (they stay reactive) and give defaults with "=".
const { deal, booked = false } = defineProps({
    deal: { type: Object, required: true }, // { id, title, price }
    booked: Boolean,
});

// Declare the events this component can send up. The function checks the payload (helps while learning).
const emit = defineEmits({
    book: (id) => Number.isInteger(id),
});
</script>

<template>
    <div class="rounded-xl border p-4 transition" :class="booked ? 'border-brand-400 bg-brand-50 dark:border-brand-400/40 dark:bg-brand-500/10' : 'border-line bg-surface'">
        <p class="font-medium">{{ deal.title }}</p>
        <p class="text-sm text-muted">BDT {{ deal.price.toLocaleString('en-US') }}</p>
        <!-- emit('book', id) → the parent's @book="..." runs with the id -->
        <button type="button" class="btn btn-primary btn-sm mt-3" :disabled="booked" @click="emit('book', deal.id)">
            {{ booked ? 'Booked' : 'Book' }}
        </button>
    </div>
</template>
