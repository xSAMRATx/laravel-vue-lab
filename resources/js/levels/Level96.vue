<!--
  Level 96 — Package: Larastan, find bugs without running code
  Install: composer require larastan/larastan --dev
  Larastan = PHPStan + Laravel knowledge. It reads app/ statically and
  reports likely bugs. This lab runs level 5 (of 0-10) and passes clean,
  with 7 explained baseline entries for package-type limits.
-->
<script setup>
import TestLesson from '../components/demo/TestLesson.vue';

// Real code from this repo (trimmed). The full file is linked in "How this works" below.
const code = `# phpstan.neon
includes:
    - vendor/larastan/larastan/extension.neon
    - phpstan-baseline.neon   # accepted findings, each explained there

parameters:
    level: 5        # 0 = loosest, 10 = strictest; raise one step at a time
    paths:
        - app

# What a fix looks like (app/Http/Resources/DealResource.php):
/** @mixin \App\Models\Deal Larastan: $this->... reads the model. */
class DealResource extends JsonResource { ... }`;
const points = [
        "Run composer analyse: [OK] No errors at level 5",
        "Break something on purpose: call $deal->nonexistent() in a controller, run analyse, read the error, undo",
        "Open phpstan-baseline.neon and read why each of the 7 entries is accepted"
];
</script>

<template>
    <TestLesson prefix="level96" run="composer analyse" :code="code" :points="points">
        <p>
            Tests prove the paths you thought of; <strong>Larastan</strong> reads <em>every</em> path and flags
            calling methods that do not exist, wrong types, and impossible null checks — before the code runs.
        </p>
        <p class="text-muted">
            Fixing its first run here taught real lessons: resources got <code class="font-mono">@mixin</code> docblocks,
            relationships got generic <code class="font-mono">@return</code> types, and two redundant
            <code class="font-mono">?-></code> before <code class="font-mono">??</code> were removed. The remaining 7 findings are
            package-type limits (morphTo relations, Socialite/medialibrary interfaces) listed with reasons in
            <code class="font-mono">phpstan-baseline.neon</code> — shrink that file over time, never grow it silently.
        </p>
    </TestLesson>
</template>
