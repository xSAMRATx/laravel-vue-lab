<!--
  Level 92 — Your first PHPUnit feature test
  The test below is real: tests/Feature/Level92FirstTest.php. A feature test
  boots Laravel and sends a fake HTTP request like axios would, against a
  throwaway in-memory database (RefreshDatabase + phpunit.xml), so your
  real deals and progress are never touched.
-->
<script setup>
import TestLesson from '../components/demo/TestLesson.vue';

// Real code from this repo (trimmed). The full file is linked in "How this works" below.
const code = `// tests/Feature/Level92FirstTest.php
class Level92FirstTest extends TestCase
{
    use RefreshDatabase; // fresh empty database for every test

    public function test_the_deals_list_answers_with_the_deals_in_the_database(): void
    {
        // Arrange — a factory makes a valid deal
        Deal::factory()->create(['title' => 'Dhaka → Bangkok', 'price' => 32000]);

        // Act + Assert — getJson is axios, without the browser
        $this->getJson('/api/deals')
            ->assertOk()                                   // status 200
            ->assertJsonCount(1)
            ->assertJsonPath('0.price_label', 'BDT 32,000');
    }
}`;
const points = [
        "Run the command above: 2 tests pass",
        "Change 32000 to 999 in the test, run again, and read the failure message",
        "Undo your change and run the whole suite: php artisan test",
        "Find one older test (tests/Feature/DealApiTest.php) and name its Arrange/Act/Assert"
];
</script>

<template>
    <TestLesson prefix="level92" run="php artisan test --filter=Level92FirstTest" :code="code" :points="points">
        <p>
            Until now you proved things work by clicking. A <strong>feature test</strong> proves it in
            milliseconds, forever: arrange data with a factory, act with one fake request, assert the
            response <em>and</em> the database. When you refactor next month, this test screams if you break it.
        </p>
        <p class="text-muted">
            Every test starts from an empty database (<code class="font-mono">RefreshDatabase</code>), so tests
            cannot pollute each other. Break it on purpose once: change an expected price, run it, read the failure.
        </p>
    </TestLesson>
</template>
