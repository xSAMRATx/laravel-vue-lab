<!--
  Level 78 - Notification bell in Vue
  The bell (components/NotificationBell.vue) polls GET /api/notifications every
  5s, badges the unread count, and marks items read on click (or all at once).
  Try it: send yourself one from level 77 (or the button below), watch the badge
  appear without reloading, then open the bell and click the item.
-->
<script setup>
import { ref } from 'vue';
import axios from 'axios';
import DemoLogin from '../components/auth/DemoLogin.vue';
import NotificationBell from '../components/NotificationBell.vue';

const note = ref('');

async function sendToMe() {
    const { data } = await axios.post('/api/notifications/demo');
    note.value = `Sent to ${data.notified} (${data.unread} unread). The bell refreshes every 5s - or click it.`;
}
</script>

<template>
    <div class="space-y-4">
        <DemoLogin />
        <div class="card flex flex-wrap items-start gap-4 p-4">
            <NotificationBell />
            <div class="space-y-2">
                <button type="button" class="btn btn-primary" data-test="bell-send" @click="sendToMe">Send me a notification</button>
                <p v-if="note" class="text-sm text-muted" data-test="bell-note">{{ note }}</p>
                <p class="text-sm text-muted">
                    Logged out? The bell explains instead of erroring, and the demo
                    notification goes to admin@lab.test - log in as admin to see it.
                </p>
            </div>
        </div>
    </div>
</template>
