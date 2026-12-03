/*
 * content/oldVsNew.js — the code shown side by side on level 44 (and in docs/VUE-OLD-VS-NEW.md).
 * Each topic: the OLD way (Vue 2 / early Vue 3) and the NEW way (Vue 3.5) for the SAME small deals example.
 * These are plain strings — they are shown, not run. The live demo on level 44 runs both counters for real.
 */
export const topics = [
    {
        id: 'component',
        title: 'Options API → <script setup>',
        why: 'Old: logic split by TYPE (data, computed, methods…) and everything through `this`. New: code grouped by FEATURE, plain variables, no `this`.',
        old: `<script>
export default {
  props: { start: { type: Number, default: 0 } },
  emits: ['booked'],
  data() {
    return { count: this.start };   // state
  },
  computed: {
    label() { return this.count + ' seats'; },
  },
  watch: {
    count(value) { if (value > 5) this.$emit('booked', value); },
  },
  methods: {
    add() { this.count++; },
  },
  mounted() {
    console.log('ready');
  },
};
</script>`,
        new: `<script setup>
import { ref, computed, watch, onMounted } from 'vue';

const { start = 0 } = defineProps({ start: Number });
const emit = defineEmits(['booked']);

const count = ref(start);                       // state
const label = computed(() => count.value + ' seats');
watch(count, (value) => { if (value > 5) emit('booked', value); });
function add() { count.value++; }

onMounted(() => console.log('ready'));
</script>`,
    },
    {
        id: 'vmodel',
        title: 'modelValue + emit → defineModel()',
        why: 'A component that supports v-model used to need a prop AND an event. Vue 3.4+ does both with one line.',
        old: `<script setup>
const props = defineProps({ modelValue: Number });
const emit = defineEmits(['update:modelValue']);

function add() {
  emit('update:modelValue', props.modelValue + 1);
}
</script>

<template>
  <button @click="add">{{ modelValue }}</button>
</template>`,
        new: `<script setup>
// one ref, readable AND writable; the parent's v-model follows
const qty = defineModel({ type: Number, default: 1 });

function add() {
  qty.value++;
}
</script>

<template>
  <button @click="add">{{ qty }}</button>
</template>`,
    },
    {
        id: 'refs',
        title: 'this.$refs → useTemplateRef()',
        why: 'Getting a DOM element (to focus or measure it). The new helper says clearly which ref you mean.',
        old: `export default {
  mounted() {
    this.$refs.search.focus();
  },
};
// <input ref="search">`,
        new: `import { onMounted, useTemplateRef } from 'vue';

const search = useTemplateRef('search');
onMounted(() => search.value.focus());
// <input ref="search">`,
    },
    {
        id: 'reuse',
        title: 'Mixins → composables',
        why: 'Mixins merged hidden data/methods into the component (where does `loading` come from?). A composable is a function: you SEE what you get.',
        old: `// mixins/dealsMixin.js
export default {
  data() { return { deals: [], loading: false }; },
  methods: {
    async loadDeals() {
      this.loading = true;
      this.deals = (await axios.get('/api/deals')).data;
      this.loading = false;
    },
  },
};

// in a component
export default { mixins: [dealsMixin], created() { this.loadDeals(); } };`,
        new: `// composables/useDeals.js
export function useDeals() {
  const deals = ref([]);
  const loading = ref(false);
  async function load() {
    loading.value = true;
    deals.value = (await axios.get('/api/deals')).data;
    loading.value = false;
  }
  return { deals, loading, load };
}

// in a component
const { deals, loading, load } = useDeals();
onMounted(load);`,
    },
    {
        id: 'store',
        title: 'Vuex → Pinia (setup store)',
        why: 'Vuex needed mutations for every change and string names like commit("ADD"). Pinia: call the function, no mutations, great DevTools and autocompletion.',
        old: `// store/index.js (Vuex)
export default new Vuex.Store({
  state: { count: 0 },
  getters: { double: (state) => state.count * 2 },
  mutations: { ADD(state, n) { state.count += n; } },
  actions: { add({ commit }, n) { commit('ADD', n); } },
});

// in a component
this.$store.dispatch('add', 5);
this.$store.getters.double;`,
        new: `// stores/counter.js (Pinia)
export const useCounterStore = defineStore('counter', () => {
  const count = ref(0);
  const double = computed(() => count.value * 2);
  function add(n = 1) { count.value += n; }
  return { count, double, add };
});

// in a component
const counter = useCounterStore();
counter.add(5);
counter.double;`,
    },
    {
        id: 'props',
        title: 'props.x / toRefs → reactive destructure',
        why: 'Before Vue 3.5, `const { price } = defineProps()` lost reactivity. Now it stays reactive and defaults are plain JavaScript.',
        old: `const props = defineProps({
  price: Number,
  currency: { type: String, default: 'BDT' },
});
const { price } = toRefs(props);   // or props.price everywhere
const label = computed(() => props.currency + ' ' + price.value);`,
        new: `const { price, currency = 'BDT' } = defineProps({
  price: Number,
  currency: String,
});
const label = computed(() => currency + ' ' + price);
watch(() => price, (v) => console.log(v)); // watch with a getter`,
    },
    {
        id: 'app',
        title: 'new Vue() → createApp()',
        why: 'Vue 2 had ONE global Vue: plugins added to it affected everything. Vue 3 makes an app object; plugins belong to that app only.',
        old: `// Vue 2 — main.js
import Vue from 'vue';
import App from './App.vue';
import router from './router';
import store from './store';

Vue.use(Vuex);
new Vue({ router, store, render: (h) => h(App) }).$mount('#app');`,
        new: `// Vue 3 — resources/js/app.js
import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import router from './router';

createApp(App).use(createPinia()).use(router).mount('#app');`,
    },
    {
        id: 'build',
        title: 'Vue CLI / webpack → Vite',
        why: 'Webpack bundled the WHOLE app before showing anything. Vite serves files on demand, so `npm run dev` starts in about a second and saves update instantly.',
        old: `# Vue 2 era
npm install -g @vue/cli
vue create my-app          # webpack under the hood
npm run serve              # bundles everything first, then serves

# Laravel used Laravel Mix (webpack)
mix.js('resources/js/app.js', 'public/js').vue();`,
        new: `# Today, inside Laravel
npm install vue @vitejs/plugin-vue
npm run dev                # Vite: instant start, hot reload

// vite.config.js
plugins: [laravel({ input: ['resources/js/app.js'] }), vue()]

{{-- Blade --}}
@vite(['resources/css/app.css', 'resources/js/app.js'])`,
    },
];

// How ONE component runs, in each style (shown as a diagram on level 44)
export const lifecycle = {
    old: `OPTIONS API (Vue 2 style) — Vue calls your sections in this order:

  beforeCreate()           nothing ready yet
       ↓
  props + data() + computed + methods   → all put on "this"
       ↓
  created()                this.count works, no DOM yet  (API calls often here)
       ↓
  beforeMount()
       ↓
  render <template>        → DOM is made
       ↓
  mounted()                this.$refs works now
       ↓
  (data changes → beforeUpdate → re-render → updated)
       ↓
  beforeDestroy / destroyed   (Vue 3: beforeUnmount / unmounted)`,
    new: `<script setup> (Vue 3.5) — your code runs ONCE, top to bottom:

  setup starts             props are already there
       ↓
  const count = ref(0)     state            ┐
  const label = computed() derived values   │ this whole part = old
  watch(count, …)          reactions        │ beforeCreate + created
  function add() {}        actions          ┘
  onMounted(() => …)       only REGISTERS a callback for later
       ↓
  render <template>        → DOM is made
       ↓
  onMounted callbacks run  useTemplateRef() values are ready
       ↓
  (ref changes → re-render; onUpdated callbacks)
       ↓
  onUnmounted callbacks run`,
};
