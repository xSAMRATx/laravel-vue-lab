<!--
  Level 77 - Database notifications
  Flow: click -> POST /api/notifications/demo -> $user->notify(new DealPriceAlert)
        -> one row in the notifications table (read_at = null = unread).
  Who gets it? You, when logged in; otherwise the seeded admin@lab.test.
  Notifications belong to a user, so log in as admin and open the bell (level 78).
-->
<script setup>
import { ref } from 'vue';
import axios from 'axios';
import BaseAlert from '../components/base/BaseAlert.vue';
import DemoLogin from '../components/auth/DemoLogin.vue';

const result = ref(null);
const error = ref('');
const busy = ref(false);

async function send() {
    busy.value = true;
    error.value = '';
    try {
        const { data } = await axios.post('/api/notifications/demo');
        result.value = data;
    } catch (e) {
        error.value = e.response?.data?.message ?? 'Could not create the notification.';
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <div class="space-y-4">
        <DemoLogin />
        <div class="card space-y-3 p-4">
            <p class="text-sm text-muted">
                One click = one <code class="font-mono">notify()</code> = one row in the
                <code class="font-mono">notifications</code> table for the target user.
            </p>
            <button type="button" class="btn btn-primary" data-test="notify-send" :disabled="busy" @click="send">
                Send a price-alert notification
            </button>
            <p v-if="error" class="text-sm text-red-600 dark:text-red-400" data-test="notify-error">{{ error }}</p>
        </div>

        <BaseAlert v-if="result" tone="success" title="Notification stored">
            <span data-test="notify-result">
                Notified {{ result.notified }} - they now have {{ result.unread }} unread. {{ result.hint }}
            </span>
        </BaseAlert>
    </div>
</template>
