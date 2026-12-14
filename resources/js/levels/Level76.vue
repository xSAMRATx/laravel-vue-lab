<!--
  Level 76 - Send a mail (Mailable) and queue it
  Flow: POST /api/mail/demo -> Mail::to(...)->queue(new DealReportMail) ->
        a queued job (level 74) sends it later. Locally MAIL_MAILER=log, so the
        mail lands in storage/logs/laravel.log - open it and read your email.
  Nicer local inbox: Mailpit (free) - MAIL_MAILER=smtp, MAIL_HOST=127.0.0.1,
  MAIL_PORT=1025 in .env, then open http://localhost:8025. No real SMTP needed.
-->
<script setup>
import { onMounted, ref } from 'vue';
import axios from 'axios';
import BaseAlert from '../components/base/BaseAlert.vue';
import BaseInput from '../components/base/BaseInput.vue';

const email = ref('demo@lab.test');
const status = ref(null);
const result = ref(null);
const error = ref('');
const busy = ref(false);

onMounted(async () => {
    const { data } = await axios.get('/api/mail/status');
    status.value = data;
});

async function send() {
    busy.value = true;
    error.value = '';
    result.value = null;
    try {
        const { data } = await axios.post('/api/mail/demo', { email: email.value });
        result.value = data;
    } catch (e) {
        error.value = e.response?.data?.errors?.email?.[0] ?? 'Could not queue the mail.';
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <div class="space-y-4">
        <form class="card space-y-3 p-4" @submit.prevent="send">
            <p v-if="status" class="text-sm text-muted" data-test="mail-status">
                Mailer: <code class="font-mono">{{ status.mailer }}</code> · queue:
                <code class="font-mono">{{ status.queue_connection }}</code> · from {{ status.from }}
            </p>
            <BaseInput v-model="email" type="email" label="Send the deal report to" data-test="mail-email" />
            <button type="submit" class="btn btn-primary" data-test="mail-send" :disabled="busy">Queue the mail</button>
            <p v-if="error" class="text-sm text-red-600 dark:text-red-400" data-test="mail-error">{{ error }}</p>
        </form>

        <BaseAlert v-if="result" tone="success" title="Mail queued">
            <span data-test="mail-result">
                To {{ result.to }} - subject "{{ result.subject }}". {{ result.hint }}
                Remember the worker: <code class="font-mono">php artisan queue:work</code> (or composer run dev).
            </span>
        </BaseAlert>

        <div class="panel text-sm text-muted">
            Why queue mail? Sending can take seconds and can fail. Queued, the user
            never waits, and a failed send retries instead of breaking the request.
        </div>
    </div>
</template>
