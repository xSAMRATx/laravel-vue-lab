<!--
  components/NotificationBell.vue (level 78) - the bell with unread count.
  Flow: GET /api/notifications every 5s (polling - simple and fine here; level 81
        shows the WebSocket way) -> badge shows unread -> click opens the list ->
        click an item = POST /api/notifications/{id}/read, or mark all read.
  Logged out, the API answers 401 and the bell explains instead of breaking.
-->
<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import axios from 'axios';
import BaseBadge from './base/BaseBadge.vue';

const open = ref(false);
const unread = ref(0);
const items = ref([]);
const loggedOut = ref(false);
let timer = null;

async function load() {
    try {
        const { data } = await axios.get('/api/notifications', { quiet: true });
        unread.value = data.unread;
        items.value = data.notifications;
        loggedOut.value = false;
    } catch {
        loggedOut.value = true; // 401: notifications belong to a logged-in user
        unread.value = 0;
        items.value = [];
    }
}

async function markRead(item) {
    if (item.read) return;
    const { data } = await axios.post(`/api/notifications/${item.id}/read`);
    item.read = true;
    unread.value = data.unread;
}

async function markAllRead() {
    await axios.post('/api/notifications/read-all');
    items.value.forEach((item) => (item.read = true));
    unread.value = 0;
}

onMounted(() => {
    load();
    timer = setInterval(load, 5000); // polling refresh: new alerts appear on their own
});
onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
    <div class="relative inline-block">
        <button type="button" class="btn btn-secondary relative" data-test="bell-button" @click="open = !open; load()">
            Notifications
            <BaseBadge v-if="unread" tone="red"><span data-test="bell-unread">{{ unread }}</span></BaseBadge>
        </button>

        <div v-if="open" class="card absolute right-0 z-10 mt-2 w-80 space-y-2 p-3 shadow-lg" data-test="bell-panel">
            <p v-if="loggedOut" class="text-sm text-muted" data-test="bell-logged-out">
                Log in first (try admin@lab.test above) - notifications belong to a user.
            </p>
            <template v-else>
                <div class="flex items-center justify-between">
                    <strong class="text-sm">Latest notifications</strong>
                    <button type="button" class="btn btn-ghost btn-sm" data-test="bell-read-all" :disabled="!unread" @click="markAllRead">
                        Mark all read
                    </button>
                </div>
                <ul class="space-y-1" data-test="bell-list">
                    <li v-for="item in items" :key="item.id">
                        <button
                            type="button"
                            class="w-full rounded-lg p-2 text-left text-sm hover:bg-subtle"
                            :class="item.read ? 'text-muted' : 'font-medium'"
                            data-test="bell-item"
                            @click="markRead(item)"
                        >
                            {{ item.title }} - {{ item.message }}
                            <span v-if="!item.read" class="badge badge-sky ml-1">new</span>
                        </button>
                    </li>
                    <li v-if="!items.length" class="p-2 text-sm text-muted">Nothing yet - send one from level 77.</li>
                </ul>
            </template>
        </div>
    </div>
</template>
