/*
 * Level 98 — test a Pinia store, and mock axios.
 * A store is just state + actions, so we test it directly: create a fresh
 * Pinia per test (setActivePinia), call actions, assert state/getters.
 * For the deals store we must NOT call the real Laravel API, so axios is
 * mocked: vi.mock replaces the module with a fake we control.
 * Run: npm run test:unit
 */
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';
import axios from 'axios';
import { useCounterStore } from '../../resources/js/stores/counter.js';
import { useCartStore } from '../../resources/js/stores/cart.js';
import { useDealsStore } from '../../resources/js/stores/deals.js';

// Replace the whole axios module with a fake. Nothing here touches a network.
vi.mock('axios');

beforeEach(() => {
    setActivePinia(createPinia()); // fresh store state for every test
    localStorage.clear();
    vi.clearAllMocks();
});

describe('counter store (levels 28-29)', () => {
    it('add() changes count, double follows, reset clears', () => {
        const counter = useCounterStore();

        counter.add();
        counter.add(4);
        expect(counter.count).toBe(5);
        expect(counter.double).toBe(10);
        expect(counter.isBig).toBe(false);

        counter.reset();
        expect(counter.count).toBe(0);
        expect(counter.history).toEqual([]);
    });
});

describe('cart store (level 31)', () => {
    it('adding the same deal twice makes one line with qty 2', () => {
        const cart = useCartStore();
        const deal = { id: 1, title: 'Dhaka → Bangkok', price: 32000 };

        cart.add(deal);
        cart.add(deal);

        expect(cart.items).toHaveLength(1);
        expect(cart.count).toBe(2);
        expect(cart.total).toBe(64000);
    });
});

describe('deals store with mocked axios (level 30)', () => {
    it('fetch() stores what the API returns, then caches it', async () => {
        // Tell the fake axios what GET /api/deals "returns" this time.
        axios.get.mockResolvedValue({
            data: [
                { id: 1, title: 'Cheap', price: 1000, active: true },
                { id: 2, title: 'Pricey', price: 9000, active: false },
            ],
        });
        const deals = useDealsStore();

        await deals.fetch();

        expect(axios.get).toHaveBeenCalledWith('/api/deals');
        expect(deals.items).toHaveLength(2);
        expect(deals.activeDeals).toHaveLength(1);
        expect(deals.cheapest.title).toBe('Cheap');

        // Second fetch() uses the cache: axios is NOT called again…
        await deals.fetch();
        expect(axios.get).toHaveBeenCalledTimes(1);

        // …until force=true asks Laravel again (here: the mock).
        await deals.fetch(true);
        expect(axios.get).toHaveBeenCalledTimes(2);
    });
});
