<!--
  Level 4 — v-for: lists
  v-for repeats an element for each item, like @foreach in Blade. Always give each item a unique :key.
-->
<script setup>
import { ref } from 'vue';

const places = ref([
    { id: 1, name: 'Bangkok' },
    { id: 2, name: 'Dubai' },
    { id: 3, name: 'Kathmandu' },
]);
const newPlace = ref('');
let nextId = 4;

function addPlace() {
    if (!newPlace.value.trim()) return;
    places.value.push({ id: nextId++, name: newPlace.value.trim() }); // push → the list on screen grows
    newPlace.value = '';
}

function remove(id) {
    places.value = places.value.filter((place) => place.id !== id);
}
</script>

<template>
    <ul class="space-y-1" data-test="places">
        <!-- (item, index) in list — :key lets Vue track each row when the list changes -->
        <li v-for="(place, index) in places" :key="place.id" class="flex items-center gap-2">
            <span class="w-6 text-faint">{{ index + 1 }}.</span>
            <span>{{ place.name }}</span>
            <button type="button" class="text-sm text-danger hover:underline" @click="remove(place.id)">remove</button>
        </li>
    </ul>
    <p v-if="places.length === 0" class="text-muted">No places yet.</p>

    <!-- @keyup.enter runs only when Enter is pressed -->
    <div class="mt-3 flex gap-2">
        <input v-model="newPlace" placeholder="Add a place" class="input" @keyup.enter="addPlace" />
        <button type="button" class="btn btn-primary" @click="addPlace">Add</button>
    </div>
</template>
