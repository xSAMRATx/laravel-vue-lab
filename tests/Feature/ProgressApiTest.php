<?php

/*
 * Tests for the progress API behind the "Mark done" button.
 */

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgressApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_progress_starts_empty(): void
    {
        $this->getJson('/api/progress')->assertOk()->assertExactJson(['done' => []]);
    }

    public function test_mark_done_twice_is_saved_once_and_sorted(): void
    {
        $this->postJson('/api/progress/5')->assertOk()->assertExactJson(['done' => [5]]);
        $this->postJson('/api/progress/1')->assertOk()->assertExactJson(['done' => [1, 5]]);
        $this->postJson('/api/progress/5')->assertOk()->assertExactJson(['done' => [1, 5]]);

        $this->assertDatabaseCount('level_progress', 2);
    }

    public function test_undo_removes_a_level(): void
    {
        $this->postJson('/api/progress/2');

        $this->deleteJson('/api/progress/2')->assertOk()->assertExactJson(['done' => []]);
    }

    public function test_levels_that_are_not_built_or_do_not_exist_are_refused(): void
    {
        $this->postJson('/api/progress/100')->assertNotFound(); // planned, not built yet
        $this->postJson('/api/progress/500')->assertNotFound(); // does not exist
        $this->postJson('/api/progress/abc')->assertNotFound(); // not a number

        $this->assertDatabaseCount('level_progress', 0);
    }
}
