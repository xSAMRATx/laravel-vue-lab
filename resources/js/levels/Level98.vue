<!--
  Level 98 — Test a Pinia store and mock axios
  Real file: tests/unit/stores.spec.js. Fresh Pinia per test, call actions,
  assert state. vi.mock('axios') replaces the network with a fake you
  control, so the deals store is tested without Laravel running.
-->
<script setup>
import TestLesson from '../components/demo/TestLesson.vue';

// Real code from this repo (trimmed). The full file is linked in "How this works" below.
const code = `// tests/unit/stores.spec.js
vi.mock('axios'); // no network in tests, ever

beforeEach(() => {
    setActivePinia(createPinia()); // fresh state per test
    vi.clearAllMocks();
});

it('fetch() stores what the API returns, then caches it', async () => {
    axios.get.mockResolvedValue({ data: [
        { id: 1, title: 'Cheap', price: 1000, active: true },
    ]});
    const deals = useDealsStore();

    await deals.fetch();
    expect(axios.get).toHaveBeenCalledWith('/api/deals');
    expect(deals.cheapest.title).toBe('Cheap');

    await deals.fetch(); // cache: axios NOT called again
    expect(axios.get).toHaveBeenCalledTimes(1);
});`;
const points = [
        "Run npm run test:unit and find the stores spec in the output",
        "Make the mock return an empty list once: what does cheapest become? (read the store)",
        "Why must setActivePinia run before every test instead of once?"
];
</script>

<template>
    <TestLesson prefix="level98" run="npm run test:unit" :code="code" :points="points">
        <p>
            A store is just state + actions, so test it directly. The interesting part is the deals store:
            it calls the API, so we <strong>mock axios</strong> — <code class="font-mono">vi.mock('axios')</code> swaps the
            module for a fake, <code class="font-mono">mockResolvedValue</code> decides what the API "returns", and we
            can even prove the cache works by counting calls.
        </p>
        <p class="text-muted">
            Mocking rule: mock the boundary (HTTP), never your own code. If you mock the store itself, the test proves nothing.
        </p>
    </TestLesson>
</template>
