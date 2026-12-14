<!--
  Level 82 - Private and presence channels: auth and who is online
  Private:  Echo.private('lab.user.{my id}') - Laravel runs the callback in
            routes/channels.php (POST /broadcasting/auth) and only signs the
            subscription when the channel id is YOUR user id.
  Presence: Echo.join('lab.presence') - the callback returns who you are, so
            every subscriber gets the member list (here/joining/leaving).
  Both need login. Without Reverb running, messages still arrive by polling,
  but the online list needs the real WebSocket - that part cannot be faked.
-->
<script setup>
import { ref } from 'vue';
import { useAuthStore } from '../stores/auth';
import DemoLogin from '../components/auth/DemoLogin.vue';
import RealtimeLab from '../components/RealtimeLab.vue';

const scope = ref('private');
const auth = useAuthStore(); // key below remounts the panel on login, so it re-subscribes as that user
</script>

<template>
    <div class="space-y-4">
        <DemoLogin />
        <div class="flex flex-wrap gap-2">
            <button
                type="button"
                class="btn"
                :class="scope === 'private' ? 'btn-primary' : 'btn-secondary'"
                data-test="channel-private-tab"
                @click="scope = 'private'"
            >
                Private channel (only me)
            </button>
            <button
                type="button"
                class="btn"
                :class="scope === 'presence' ? 'btn-primary' : 'btn-secondary'"
                data-test="channel-presence-tab"
                @click="scope = 'presence'"
            >
                Presence channel (who is online)
            </button>
        </div>
        <p class="text-sm text-muted" data-test="channel-explain">
            <template v-if="scope === 'private'">
                Channel <code class="font-mono">private-lab.user.{your id}</code> - try it as admin,
                then as editor: each of you only ever receives your own messages.
            </template>
            <template v-else>
                Channel <code class="font-mono">presence-lab.presence</code> - log in as two different
                users in two browsers/profiles (Reverb running) and watch the online list change.
            </template>
        </p>
        <RealtimeLab :key="`${scope}-${auth.user?.id ?? 'guest'}`" :scope="scope" prefix="channel" />
    </div>
</template>
