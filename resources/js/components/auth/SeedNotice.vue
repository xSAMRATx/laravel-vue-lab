<!--
  components/auth/SeedNotice.vue — shown when the demo users don't exist yet on this PC.
-->
<template>
    <div class="rounded-xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200 ring-inset dark:bg-amber-500/10 dark:text-amber-100 dark:ring-amber-400/20" role="status" data-test="seed-notice">
        <p class="font-semibold">The demo users are missing</p>
        <p class="mt-1">Run this once in the lab folder (it adds roles + 3 users and keeps your progress):</p>
        <code class="mt-2 block rounded bg-code px-3 py-2 font-mono text-xs break-all text-slate-100">php artisan db:seed --class=AuthLabSeeder</code>
    </div>
</template>
