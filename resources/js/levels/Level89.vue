<!--
  Level 89 — Package: vue-chartjs — a dashboard chart
  Install: npm install vue-chartjs chart.js
  Flow: GET /api/chart-lab/deals (aggregates: deals per airline, average price,
  cheapest deals) → computed() shapes it into Chart.js { labels, datasets } →
  <Bar> from vue-chartjs draws it. Chart.js is canvas, so Tailwind classes do
  not reach it: colours come from JS, and we watch the <html> dark class
  (level 33) to recolour ticks/grid when the theme flips.
-->
<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import axios from 'axios';
import { Bar } from 'vue-chartjs';
import { BarElement, CategoryScale, Chart as ChartJS, Legend, LinearScale, Title, Tooltip } from 'chart.js';

// Chart.js is tree-shaken: register only the pieces this page uses.
ChartJS.register(Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale);

const data = ref(null);
const isDark = ref(document.documentElement.classList.contains('dark'));
let observer = null;

onMounted(async () => {
    // The header theme switch toggles class="dark" on <html>; follow it live.
    observer = new MutationObserver(() => {
        isDark.value = document.documentElement.classList.contains('dark');
    });
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

    const response = await axios.get('/api/chart-lab/deals');
    data.value = response.data;
});

onUnmounted(() => observer?.disconnect());

const ink = computed(() => (isDark.value ? '#e2e8f0' : '#334155'));
const grid = computed(() => (isDark.value ? 'rgba(148,163,184,.25)' : 'rgba(100,116,139,.2)'));

// One chart, two datasets, two y-axes: counts are small, prices are thousands.
const airlineChart = computed(() => ({
    labels: data.value?.airlines.map((a) => a.name) ?? [],
    datasets: [
        {
            label: 'Deals',
            data: data.value?.airlines.map((a) => a.deals) ?? [],
            backgroundColor: '#0ea5e9',
            yAxisID: 'y',
        },
        {
            label: 'Average price (BDT)',
            data: data.value?.airlines.map((a) => a.average_price) ?? [],
            backgroundColor: '#f59e0b',
            yAxisID: 'y1',
        },
    ],
}));

const cheapestChart = computed(() => ({
    labels: data.value?.cheapest.map((d) => d.title) ?? [],
    datasets: [
        {
            label: 'Price (BDT)',
            data: data.value?.cheapest.map((d) => d.price) ?? [],
            backgroundColor: '#10b981',
        },
    ],
}));

const options = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { labels: { color: ink.value } } },
    scales: {
        x: { ticks: { color: ink.value }, grid: { color: grid.value } },
        y: { position: 'left', ticks: { color: ink.value, precision: 0 }, grid: { color: grid.value } },
        y1: { position: 'right', ticks: { color: ink.value }, grid: { drawOnChartArea: false } },
    },
}));

// The cheapest chart has one dataset, so it must not inherit the second axis.
const singleAxisOptions = computed(() => ({
    ...options.value,
    scales: { x: options.value.scales.x, y: options.value.scales.y },
}));
</script>

<template>
    <div class="space-y-4">
        <div v-if="data" class="space-y-4">
            <div class="card space-y-2 p-4">
                <h3 class="font-semibold">Deals per airline (+ average price)</h3>
                <div class="h-72" data-test="chart-airlines">
                    <Bar :data="airlineChart" :options="options" />
                </div>
                <!-- The same numbers as text: screen readers and tests cannot read canvas. -->
                <ul class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted" data-test="chart-airline-list">
                    <li v-for="airline in data.airlines" :key="airline.name" data-test="chart-airline">
                        {{ airline.name }}: {{ airline.deals }} deals, avg ৳{{ airline.average_price.toLocaleString() }}
                    </li>
                </ul>
            </div>

            <div class="card space-y-2 p-4">
                <h3 class="font-semibold">Cheapest deals</h3>
                <div class="h-64" data-test="chart-cheapest">
                    <Bar :data="cheapestChart" :options="singleAxisOptions" />
                </div>
            </div>
        </div>
        <p v-else class="text-sm text-muted" data-test="chart-loading">Loading chart data…</p>
    </div>
</template>
