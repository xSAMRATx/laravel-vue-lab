<!--
  Level 81 - Package: Laravel Echo in Vue - live updates
  Install: npm install laravel-echo pusher-js   (pusher-js because Reverb speaks
           the Pusher protocol; Echo is the friendly API on top of it)
  Flow: Echo.channel('lab-messages').listen('.lab.message', ...) subscribes over
        the WebSocket -> POST /api/broadcast-lab/message broadcasts LabMessage ->
        every open copy of this page appends it instantly. Open two tabs and try.
  The dot in '.lab.message' means "exact name from broadcastAs()", not a class name.
  Reverb stopped? The same list fills by 3s polling instead - compare the feel.
-->
<script setup>
import RealtimeLab from '../components/RealtimeLab.vue';
</script>

<template>
    <div class="space-y-4">
        <div class="panel text-sm text-muted">
            Public channel <code class="font-mono">lab-messages</code>: no login, no permission
            check - anyone may listen. Send from one tab, watch the other. The setup lives in
            <code class="font-mono">resources/js/lib/echo.js</code>; the subscribe + listen lines are in
            <code class="font-mono">components/RealtimeLab.vue</code>.
        </div>
        <RealtimeLab scope="public" prefix="echo" />
    </div>
</template>
