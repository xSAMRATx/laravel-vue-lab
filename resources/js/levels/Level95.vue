<!--
  Level 95 — Package: Pest, nicer PHP tests
  Install: composer require pestphp/pest pestphp/pest-plugin-laravel --dev
  Pest is a syntax layer ON TOP of PHPUnit: class tests keep running, Pest
  files run beside them. This lab is on Pest 3 because Pest 4 needs
  PHP 8.3 and the lab supports PHP 8.2 (your XAMPP).
-->
<script setup>
import TestLesson from '../components/demo/TestLesson.vue';

// Real code from this repo (trimmed). The full file is linked in "How this works" below.
const code = `// tests/Feature/PestDealsTest.php — compare Level92FirstTest.php
uses(RefreshDatabase::class);

test('pest: creating a deal stores it and answers 201', function () {
    $this->postJson('/api/deals', ['title' => 'Dhaka → Singapore', 'price' => 45000])
        ->assertCreated();

    expect(Deal::count())->toBe(1)
        ->and(Deal::first()->title)->toBe('Dhaka → Singapore');
});

// One body, many inputs; each row is its own test
test('pest: bad deal input is refused with 422', function (array $payload) {
    $this->postJson('/api/deals', $payload)->assertUnprocessable();
})->with([
    'empty title' => [['title' => '', 'price' => 1000]],
    'price zero'  => [['title' => 'Valid title', 'price' => 0]],
]);`;
const points = [
        "Run vendor/bin/pest --filter=pest: the Pest tests pass",
        "Run php artisan test: class tests AND Pest tests in one run",
        "Add one dataset row of your own (for example a negative price) and watch it pass"
];
</script>

<template>
    <TestLesson prefix="level95" run="vendor/bin/pest --filter=pest" :code="code" :points="points">
        <p>
            <strong>Pest</strong> removes the ceremony: no class, no <code class="font-mono">test_</code> prefix,
            and <code class="font-mono">expect()</code> reads like a sentence. Datasets run one test body over
            many inputs — perfect for validation rules.
        </p>
        <p class="text-muted">
            Setup is one line in <code class="font-mono">tests/Pest.php</code>. Both styles run together with
            <code class="font-mono">php artisan test</code>; <code class="font-mono">vendor/bin/pest</code> is the same suite, prettier.
            On Windows both work in Git Bash/PowerShell. Note: Pest 3 holds PHPUnit at 11.5.56 — composer knows, do not force-upgrade it.
        </p>
    </TestLesson>
</template>
