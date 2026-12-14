<!--
  Level 93 — Test validation (422) and policies (403)
  Real file: tests/Feature/Level93ValidationPolicyTest.php. Happy paths prove
  a feature works; these prove it refuses politely — which is where security
  actually lives (hiding a button in Vue, level 53, protects nothing).
-->
<script setup>
import TestLesson from '../components/demo/TestLesson.vue';

// Real code from this repo (trimmed). The full file is linked in "How this works" below.
const code = `// tests/Feature/Level93ValidationPolicyTest.php
public function test_bad_input_gets_422_with_an_error_for_each_field(): void
{
    $this->postJson('/api/deals', ['title' => '', 'price' => 0])
        ->assertUnprocessable() // 422
        ->assertJsonValidationErrors(['title', 'price']);

    $this->assertDatabaseCount('deals', 3); // nothing saved behind the error
}

public function test_a_guest_gets_401_and_the_wrong_owner_gets_403(): void
{
    $this->putJson("/api/owned-deals/{$editorsDeal->id}", [...])
        ->assertUnauthorized(); // 401: no login, controller never runs

    $this->actingAs($viewer)
        ->putJson("/api/owned-deals/{$editorsDeal->id}", [...])
        ->assertForbidden();    // 403: DealPolicy says "not yours"
}`;
const points = [
        "Run the command above: both tests pass",
        "In DealPolicy, temporarily allow everyone to update; watch the 403 test fail; undo",
        "Which status would a logged-in editor editing their OWN deal get? Find that test in PolicyAndPermissionTest"
];
</script>

<template>
    <TestLesson prefix="level93" run="php artisan test --filter=Level93ValidationPolicyTest" :code="code" :points="points">
        <p>
            The most valuable tests are often the <strong>unhappy paths</strong>: bad input must get
            <strong>422</strong> with an error per field and save nothing; a guest gets <strong>401</strong>;
            the wrong owner gets <strong>403</strong> from the policy (level 51) — and the deal stays untouched.
        </p>
        <p class="text-muted">
            <code class="font-mono">actingAs($user)</code> logs someone in for one fake request, no password needed.
        </p>
    </TestLesson>
</template>
