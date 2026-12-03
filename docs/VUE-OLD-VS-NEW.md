# Vue: old style vs new style

This page compares the way Vue code used to be written (Vue 2, and early Vue 3 with the Options API) with the way this lab writes it (Vue 3.5, `<script setup>`). Each topic uses the **same small deals example**, written both ways.

You can try it live on **level 44** (`/levels/44`). The same counter runs there in both styles, with these code pairs shown in tabs.

> Why this matters: Nuxt 2 / Bootstrap-Vue projects (like travel-web at the office) use the **old** style.
> New Laravel + Vue 3 projects use the **new** style. Being able to read both and translate between them is the skill to build.

| # | Old | New |
|---|-----|-----|
| 1 | Options API (`data`, `methods`, `computed`, `watch`, `mounted`) | `<script setup>` with `ref`, `computed`, `watch`, `onMounted` |
| 2 | `modelValue` prop + `update:modelValue` emit | `defineModel()` |
| 3 | `this.$refs.x` | `useTemplateRef('x')` |
| 4 | Mixins | Composables (`useDeals()`) |
| 5 | Vuex (state, getters, **mutations**, actions) | Pinia setup store |
| 6 | `props.x` / `toRefs(props)` | Reactive props destructure (3.5) |
| 7 | `new Vue({...}).$mount()` | `createApp(App).mount()` |
| 8 | Vue CLI / webpack / Laravel Mix | Vite + `laravel-vite-plugin` |

---

## 1. Options API → `<script setup>`

**Old.** The code is split by *type*, and everything goes through `this`.

```vue
<script>
export default {
  props: { start: { type: Number, default: 0 } },
  emits: ['booked'],
  data() {
    return { count: this.start };          // state
  },
  computed: {
    label() { return this.count + ' seats'; },
  },
  watch: {
    count(value) { if (value === 5) this.$emit('booked', value); },
  },
  methods: {
    add() { this.count++; },
  },
  mounted() {
    console.log('ready');
  },
};
</script>
```

**New.** The code is grouped by *feature*, uses plain variables, and has no `this`.

```vue
<script setup>
import { ref, computed, watch, onMounted } from 'vue';

const { start = 0 } = defineProps({ start: Number });
const emit = defineEmits(['booked']);

const count = ref(start);                              // state
const label = computed(() => count.value + ' seats');
watch(count, (value) => { if (value === 5) emit('booked', value); });
function add() { count.value++; }

onMounted(() => console.log('ready'));
</script>
```

Things to remember:
- In `<script>`, a `ref` is read with `.value`. In the `<template>`, you write just `count`.
- Everything you declare is available in the template automatically. There's no `return { ... }`.
- The real files are `resources/js/components/demo/old/OldDealCounter.vue` and `resources/js/components/demo/NewDealCounter.vue`.

## 2. `modelValue` + emit → `defineModel()`

**Old.** You need a prop **and** an event to support `v-model` on a component.

```js
const props = defineProps({ modelValue: Number });
const emit = defineEmits(['update:modelValue']);
function add() { emit('update:modelValue', props.modelValue + 1); }
```

**New (Vue 3.4+).** One ref that you can both read and write.

```js
const qty = defineModel({ type: Number, default: 1 });
function add() { qty.value++; }        // the parent's v-model updates
```

Named models work too: `defineModel('open')` pairs with `v-model:open="..."`, as in `BaseModal.vue`.

## 3. `this.$refs` → `useTemplateRef()`

```js
// Old
mounted() { this.$refs.search.focus(); }

// New (Vue 3.5)
const search = useTemplateRef('search');   // <input ref="search">
onMounted(() => search.value.focus());
```

## 4. Mixins → composables

A mixin silently merged its `data` and `methods` into your component, so it was hard to tell where `loading` came from. A composable is a plain function, and you can see what it returns.

```js
// Old: mixins/dealsMixin.js
export default {
  data() { return { deals: [], loading: false }; },
  methods: { async loadDeals() { /* this.deals = ... */ } },
};
// component: mixins: [dealsMixin], created() { this.loadDeals(); }

// New: composables/useDeals.js
export function useDeals() {
  const deals = ref([]);
  const loading = ref(false);
  async function load() { /* deals.value = ... */ }
  return { deals, loading, load };
}
// component: const { deals, loading, load } = useDeals(); onMounted(load);
```

## 5. Vuex → Pinia (setup store)

```js
// Old: Vuex. Every change goes through a mutation, called by its string name.
new Vuex.Store({
  state: { count: 0 },
  getters: { double: (s) => s.count * 2 },
  mutations: { ADD(state, n) { state.count += n; } },
  actions: { add({ commit }, n) { commit('ADD', n); } },
});
this.$store.dispatch('add', 5);

// New: Pinia setup store. It's written like <script setup>, with no mutations.
export const useCounterStore = defineStore('counter', () => {
  const count = ref(0);
  const double = computed(() => count.value * 2);
  function add(n = 1) { count.value += n; }
  return { count, double, add };
});
useCounterStore().add(5);
```

To destructure a store and keep its values reactive, use `storeToRefs(store)` (see level 29).

## 6. `props.x` / `toRefs` → reactive props destructure (Vue 3.5)

```js
// Old: destructuring lost reactivity, so you wrote props.x or used toRefs(props)
const props = defineProps({ price: Number, currency: { type: String, default: 'BDT' } });
const label = computed(() => props.currency + ' ' + props.price);

// New: destructuring stays reactive, and defaults are plain JavaScript
const { price, currency = 'BDT' } = defineProps({ price: Number, currency: String });
const label = computed(() => currency + ' ' + price);
watch(() => price, (v) => console.log(v));   // to watch a destructured prop, use a getter
```

## 7. `new Vue()` → `createApp()`

```js
// Vue 2: one global Vue. Plugins change it for everybody.
Vue.use(Vuex);
new Vue({ router, store, render: (h) => h(App) }).$mount('#app');

// Vue 3: an app object. Plugins belong to that app only.
createApp(App).use(createPinia()).use(router).mount('#app');
```

## 8. Vue CLI / webpack / Laravel Mix → Vite

| | Old | New |
|---|---|---|
| Tool | Vue CLI, webpack, Laravel Mix (`webpack.mix.js`) | Vite, `laravel-vite-plugin` (`vite.config.js`) |
| Dev start | Bundles the whole app first (slow) | Serves files on demand (about 1 s) |
| Save a file | Rebuilds the bundle | Hot update of just that module |
| Blade | `<script src="{{ mix('js/app.js') }}">` | `@vite(['resources/css/app.css', 'resources/js/app.js'])` |
| Env vars | `process.env.MIX_*` | `import.meta.env.VITE_*` |

## 9. Vue 2 / Nuxt 2 → Vue 3

These are the things you'll notice when you move between travel-web (Nuxt 2, Bootstrap-Vue) and a Vue 3 project:

- **Vue 2 has reached end of life** (December 2023). Nuxt 2 and Bootstrap-Vue are tied to Vue 2. The Vue 3 versions are Nuxt 3/4 and a different UI kit, since Bootstrap-Vue has no stable Vue 3 release.
- **`v-model` on components:** Vue 2 used the `value` prop and the `input` event. Vue 3 uses `modelValue` and `update:modelValue`, and now `defineModel()`.
- **`.sync` is gone.** Use `v-model:title="..."` instead.
- **Filters are gone** (`{{ price | currency }}`). Use a function or a `computed` instead.
- **Event bus** (`this.$root.$on`, `new Vue()` as a bus): `$on`/`$off` were removed. Use a Pinia store or a small library such as `mitt`.
- **Reactivity caveats are gone.** Vue 2 needed `this.$set(obj, 'key', v)` for new keys and couldn't see `arr[i] = v`. Vue 3 (using Proxies) sees both.
- **Multiple root elements** are allowed in a Vue 3 template, so the extra wrapper `<div>` isn't needed.
- **Lifecycle names:** `beforeDestroy` and `destroyed` became `beforeUnmount` and `unmounted` (`onBeforeUnmount`/`onUnmounted`).
- **Nuxt 2 helpers** (`asyncData`, `fetch()`, `this.$axios`) don't exist in a plain Laravel + Vue app. Here you use `onMounted` + axios (or TanStack Query, level 32).
- **No `this` in `<script setup>`**, so `this.$store` (Vuex) becomes a Pinia store (`useDealsStore()`), and `this.$route` / `this.$router` become `useRoute()` / `useRouter()`.
- **Options API still works in Vue 3**, so you can move code over first and rewrite it to `<script setup>` later. Level 44's `OldDealCounter.vue` is an Options API component running in this Vue 3.5 app.

---

## How one component runs: old vs new

```
OPTIONS API (Vue 2 style): Vue calls your sections in this order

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
  beforeDestroy / destroyed   (Vue 3: beforeUnmount / unmounted)
```

```
<script setup> (Vue 3.5): your code runs ONCE, top to bottom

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
  onUnmounted callbacks run
```

## Workflow: how a project is built, old vs new

```
OLD (Vue 2 + Laravel Mix)
  npm run watch → webpack bundles ALL of resources/js → public/js/app.js
  Blade: <script src="{{ mix('js/app.js') }}">  → browser loads one big file
  change a file → webpack rebuilds → refresh

NEW (Vue 3 + Vite, this lab)
  npm run dev → Vite dev server (port 5173), nothing bundled yet
  Blade: @vite([...]) → in dev points at the Vite server, in prod at public/build/manifest.json
  browser asks for app.js → Vite sends only the files it imports
  change a file → hot update in place (state kept)
  npm run build → small, split files in public/build for production
```
