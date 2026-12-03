<!--
  components/demo/DealCard.vue — a CHILD component used by level 8.
  Data comes IN with props (read-only). Messages go OUT with emit — the parent decides what to do.
-->
<script setup>
const props = defineProps({
    deal: { type: Object, required: true }, // { title, price }
    booked: { type: Boolean, default: false },
});

// Declare the events this component can send up to its parent
const emit = defineEmits(['book']);
</script>

<template>
    <div class="rounded-lg border p-3" :class="props.booked ? 'border-emerald-400 bg-emerald-50' : 'border-slate-200'">
        <p class="font-medium">{{ deal.title }}</p>
        <p class="text-sm text-slate-500">BDT {{ deal.price.toLocaleString('en-US') }}</p>
        <!-- emit('book', id) → the parent's @book="..." runs with the id -->
        <button type="button" class="mt-2 rounded bg-emerald-600 px-3 py-1 text-sm text-white disabled:opacity-50" :disabled="booked" @click="emit('book', deal.id)">
            {{ booked ? 'Booked' : 'Book' }}
        </button>
    </div>
</template>
