<!--
  Level 84 — Rate limiting an API
  GET /api/rate-lab/ping is limited to 5 calls/minute per IP by a NAMED limiter
  (AppServiceProvider: RateLimiter::for('lab-demo', ...)) attached in
  routes/api.php as throttle:lab-demo. Only this endpoint is limited — the rest
  of the lab keeps working. Call 6 answers 429 with a Retry-After header; this
  page counts it down. Level 47 limited login attempts by hand; this is the
  middleware way. { quiet: true } stops the level-54 toast, we show it ourselves.
-->
<script setup>
import { onUnmounted, ref } from 'vue';
import axios from 'axios';

const calls = ref([]);
const remaining = ref(null);
const retryIn = ref(0);
let timer = null;

function startCountdown(seconds) {
    retryIn.value = seconds;
    clearInterval(timer);
    timer = setInterval(() => {
        retryIn.value -= 1;
        if (retryIn.value <= 0) clearInterval(timer);
    }, 1000);
}

async function ping() {
    try {
        const response = await axios.get('/api/rate-lab/ping', { quiet: true });
        remaining.value = response.headers['x-ratelimit-remaining'];
        calls.value.unshift({ ok: true, text: `200 — ${response.data.message}` });
    } catch (error) {
        if (error.response?.status === 429) {
            // Retry-After = seconds until the budget refills.
            const seconds = Number(error.response.headers['retry-after'] || 60);
            remaining.value = 0;
            startCountdown(seconds);
            calls.value.unshift({ ok: false, text: `429 Too Many Requests — retry after ${seconds}s` });
        } else {
            calls.value.unshift({ ok: false, text: `Error ${error.response?.status ?? ''}` });
        }
    }
}

onUnmounted(() => clearInterval(timer));
</script>

<template>
    <div class="space-y-4">
        <div class="card space-y-3 p-4">
            <div class="flex flex-wrap items-center gap-3">
                <button type="button" class="btn btn-primary" data-test="rate-ping" :disabled="retryIn > 0" @click="ping">
                    Call the limited API
                </button>
                <p class="text-sm text-muted">
                    Budget: 5 calls / minute / IP
                    <span v-if="remaining !== null" data-test="rate-remaining">· remaining: {{ remaining }}</span>
                </p>
            </div>
            <p v-if="retryIn > 0" class="text-sm font-medium" data-test="rate-countdown">
                Rate limited — try again in {{ retryIn }}s. (Other lab pages still work: only this endpoint is throttled.)
            </p>
            <ul class="space-y-1 text-sm" data-test="rate-calls">
                <li v-for="(call, i) in calls" :key="i" :class="call.ok ? '' : 'font-medium'" data-test="rate-call">{{ call.text }}</li>
                <li v-if="!calls.length" class="text-muted">Click 6 times quickly: five 200s, then a 429 with a countdown.</li>
            </ul>
        </div>
    </div>
</template>
