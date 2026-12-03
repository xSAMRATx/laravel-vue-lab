<!--
  components/demo/old/OldDealCounter.vue — the OLD Options API style, kept ONLY for the comparison on level 44.
  Vue 3 still runs it fine (your office's Vue 2 / Nuxt 2 code looks like this), but new code in this lab uses
  <script setup> — compare with ../NewDealCounter.vue, which does exactly the same thing.
-->
<script>
export default {
    name: 'OldDealCounter',
    props: { start: { type: Number, default: 0 } },
    emits: ['booked'],
    data() {
        return { count: this.start, log: [] }; // state lives on "this"
    },
    computed: {
        label() {
            return `${this.count} seats`;
        },
    },
    watch: {
        count(value) {
            if (value === 5) this.$emit('booked', value);
        },
    },
    created() {
        this.log.push('created: data ready, no DOM yet');
    },
    mounted() {
        this.log.push(`mounted: DOM ready, $refs.btn is a <${this.$refs.btn.tagName.toLowerCase()}>`);
    },
    methods: {
        add() {
            this.count++;
        },
    },
};
</script>

<template>
    <div class="rounded-xl bg-surface p-4 ring-1 ring-line">
        <p class="text-xs font-semibold tracking-wide text-amber-700 uppercase dark:text-amber-300">Old · Options API</p>
        <p class="mt-2 text-2xl font-bold tabular-nums" data-test="old-count">{{ label }}</p>
        <button ref="btn" type="button" class="btn btn-secondary btn-sm mt-2" data-test="old-add" @click="add">+ 1 seat</button>
        <ol class="mt-3 space-y-0.5 font-mono text-xs text-muted">
            <li v-for="line in log" :key="line">{{ line }}</li>
        </ol>
    </div>
</template>
