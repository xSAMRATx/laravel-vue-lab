<!--
  components/RealtimeLab.vue (levels 80-82) - send a LabMessage, watch it arrive.
  Two delivery paths, same list (de-duplicated by message id):
    1. Echo + Reverb (instant) when `php artisan reverb:start` is running.
    2. Polling GET /api/broadcast-lab/messages every 3s (the fallback), so the
       demo works with no WebSocket server at all - just a little slower.
  scope="public"   -> channel lab-messages, anyone may listen (level 81)
  scope="private"  -> channel private-lab.user.{my id}, only I may listen (82)
  scope="presence" -> channel presence-lab.presence, members list = who is online (82)
-->
<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import axios from 'axios';
import BaseAlert from './base/BaseAlert.vue';
import BaseBadge from './base/BaseBadge.vue';
import { createLabEcho } from '../lib/echo';
import { useAuthStore } from '../stores/auth';

const { scope = 'public', prefix = 'realtime' } = defineProps({
    scope: { type: String, default: 'public' },
    prefix: { type: String, default: 'realtime' },
});

const auth = useAuthStore();
const messages = ref([]);
const members = ref([]);
const draft = ref('');
const state = ref('disconnected'); // WebSocket state from Echo/pusher-js
const note = ref('');
let echo = null;
let timer = null;

function add(message) {
    if (!messages.value.some((m) => m.id === message.id)) messages.value.push(message);
}

async function poll() {
    try {
        const { data } = await axios.get('/api/broadcast-lab/messages', { params: { scope }, quiet: true });
        data.messages.forEach(add);
    } catch {
        // 401 for private/presence while logged out: the page explains, polling stays quiet.
    }
}

async function send() {
    if (!draft.value.trim()) return;
    try {
        const { data } = await axios.post('/api/broadcast-lab/message', { message: draft.value, scope });
        add(data.message);
        draft.value = '';
        note.value = data.broadcast
            ? `Broadcast sent via the "${data.connection}" connection.`
            : (data.error ?? 'Saved for the polling fallback.');
    } catch (e) {
        note.value = e.response?.data?.message ?? 'Could not send. Is the Laravel server running?';
    }
}

onMounted(async () => {
    await auth.fetchUser();
    await poll();
    timer = setInterval(poll, 3000); // fallback refresh (also covers a stopped Reverb)

    echo = createLabEcho((current) => (state.value = current));
    if (!echo) {
        state.value = 'not configured';
        return;
    }
    if (scope === 'public') {
        echo.channel('lab-messages').listen('.lab.message', add); // level 81
    } else if (scope === 'private' && auth.user) {
        echo.private(`lab.user.${auth.user.id}`).listen('.lab.message', add); // level 82
    } else if (scope === 'presence' && auth.user) {
        echo.join('lab.presence')
            .here((users) => (members.value = users))
            .joining((user) => members.value.push(user))
            .leaving((user) => (members.value = members.value.filter((m) => m.id !== user.id)))
            .listen('.lab.message', add);
    }
});

onBeforeUnmount(() => {
    clearInterval(timer);
    echo?.disconnect();
});
</script>

<template>
    <div class="space-y-3">
        <div class="flex flex-wrap items-center gap-2 text-sm">
            <span>WebSocket:</span>
            <BaseBadge :tone="state === 'connected' ? 'brand' : 'amber'"><span :data-test="`${prefix}-state`">{{ state }}</span></BaseBadge>
            <span v-if="state !== 'connected'" class="text-muted">
                Reverb is not reachable - messages still arrive by polling every 3s.
            </span>
        </div>

        <div v-if="scope === 'presence'" class="panel text-sm" :data-test="`${prefix}-members`">
            <strong>Who is online</strong>
            <span v-if="!members.length" class="text-muted"> - nobody yet (needs Reverb running + login; open this page in a second browser/profile).</span>
            <ul v-else class="mt-1 flex flex-wrap gap-2">
                <li v-for="member in members" :key="member.id"><BaseBadge tone="sky">{{ member.name }}</BaseBadge></li>
            </ul>
        </div>

        <form class="flex gap-2" @submit.prevent="send">
            <input v-model="draft" class="input flex-1" placeholder="Type a message for the channel..." :data-test="`${prefix}-input`" />
            <button type="submit" class="btn btn-primary" :data-test="`${prefix}-send`">Send</button>
        </form>
        <BaseAlert v-if="note" tone="info"><span :data-test="`${prefix}-note`">{{ note }}</span></BaseAlert>

        <ul class="space-y-2" :data-test="`${prefix}-list`">
            <li v-for="message in messages" :key="message.id" class="panel text-sm" :data-test="`${prefix}-message`">
                <strong>{{ message.sender }}:</strong> {{ message.message }}
            </li>
            <li v-if="!messages.length" class="text-sm text-muted">No messages yet - send the first one.</li>
        </ul>
    </div>
</template>
