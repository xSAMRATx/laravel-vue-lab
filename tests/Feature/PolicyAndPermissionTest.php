<?php

/*
 * Tests for policies, gates and spatie permissions (levels 51–53).
 * The rule of thumb they check: hiding a button in Vue is NOT security — the server must answer 403 by itself.
 */

namespace Tests\Feature;

use App\Models\Deal;
use App\Models\User;
use Database\Seeders\AuthLabSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PolicyAndPermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AuthLabSeeder::class);
    }

    private function user(string $role): User
    {
        return User::where('email', "{$role}@lab.test")->first();
    }

    private function dealOf(string $role): Deal
    {
        return $this->user($role)->deals()->first();
    }

    public function test_owned_deals_need_login(): void
    {
        $this->getJson('/api/owned-deals')->assertUnauthorized();
        $this->putJson('/api/owned-deals/'.$this->dealOf('editor')->id, ['title' => 'Hack', 'price' => 1])->assertUnauthorized();
    }

    public function test_list_says_what_each_user_may_do(): void
    {
        $response = $this->actingAs($this->user('editor'))->getJson('/api/owned-deals')->assertOk();

        $mine = collect($response->json())->firstWhere('mine', true);
        $theirs = collect($response->json())->firstWhere('owner', 'Admin Lab');
        $this->assertSame(['update' => true, 'delete' => true], $mine['can']);
        $this->assertSame(['update' => false, 'delete' => false], $theirs['can']);
    }

    public function test_editor_can_edit_own_deal_but_gets_403_on_someone_elses(): void
    {
        $editor = $this->user('editor');

        $this->actingAs($editor)->putJson('/api/owned-deals/'.$this->dealOf('editor')->id, ['title' => 'My new title', 'price' => 19000])
            ->assertOk()->assertJsonPath('title', 'My new title');

        $this->actingAs($editor)->putJson('/api/owned-deals/'.$this->dealOf('admin')->id, ['title' => 'Not mine', 'price' => 1])
            ->assertForbidden()->assertJsonPath('message', 'This action is unauthorized.');
        $this->actingAs($editor)->deleteJson('/api/owned-deals/'.$this->dealOf('viewer')->id)->assertForbidden();
        $this->assertDatabaseHas('deals', ['id' => $this->dealOf('viewer')->id]);
    }

    public function test_admin_may_edit_and_delete_any_deal(): void
    {
        $admin = $this->user('admin');
        $editorsDeal = $this->dealOf('editor');

        $this->actingAs($admin)->putJson("/api/owned-deals/{$editorsDeal->id}", ['title' => 'Fixed by admin', 'price' => 18000])->assertOk();
        $this->actingAs($admin)->deleteJson("/api/owned-deals/{$editorsDeal->id}")->assertNoContent();
        $this->assertDatabaseMissing('deals', ['id' => $editorsDeal->id]);
    }

    public function test_viewer_may_not_create_but_editor_may_and_becomes_owner(): void
    {
        $this->actingAs($this->user('viewer'))->postJson('/api/owned-deals', ['title' => 'Viewer try', 'price' => 100])->assertForbidden();

        $editor = $this->user('editor');
        $id = $this->actingAs($editor)->postJson('/api/owned-deals', ['title' => 'Editor new', 'price' => 100])
            ->assertCreated()->json('id');
        $this->assertSame($editor->id, Deal::find($id)->user_id);
    }

    public function test_validation_still_runs_before_the_policy_on_owned_deals(): void
    {
        $this->actingAs($this->user('editor'))->postJson('/api/owned-deals', ['title' => ''])->assertStatus(422);
    }

    public function test_gate_lets_lab_staff_see_stats_and_blocks_others(): void
    {
        $this->actingAs($this->user('viewer'))->getJson('/api/lab-stats')->assertOk()->assertJsonPath('users', 3);

        $outsider = User::factory()->create(['email' => 'someone@gmail.com']);
        $this->actingAs($outsider)->getJson('/api/lab-stats')->assertForbidden();
    }

    public function test_users_list_needs_the_users_view_permission(): void
    {
        $this->actingAs($this->user('editor'))->getJson('/api/users')->assertForbidden();
        $this->actingAs($this->user('admin'))->getJson('/api/users')
            ->assertOk()->assertJsonCount(3)->assertJsonPath('0.roles', ['admin']);
    }

    public function test_roles_table_is_public_read_only(): void
    {
        $this->getJson('/api/roles')->assertOk()
            ->assertJsonPath('1.name', 'editor')
            ->assertJsonPath('1.permissions', ['deals.create']);
    }

    public function test_guest_deals_api_from_earlier_levels_still_works(): void
    {
        $this->postJson('/api/deals', ['title' => 'Guest deal', 'price' => 500])->assertCreated()->assertJsonPath('user_id', null);
    }

    // The open /api/deals routes must not become a back door around DealPolicy.
    public function test_guests_cannot_reach_owned_deals_through_the_open_deals_api(): void
    {
        $deal = $this->dealOf('editor');

        $this->getJson('/api/deals')->assertOk()->assertJsonMissing(['id' => $deal->id]);
        $this->getJson("/api/deals/{$deal->id}")->assertNotFound();
        $this->putJson("/api/deals/{$deal->id}", ['title' => 'Hacked', 'price' => 1])->assertNotFound();
        $this->deleteJson("/api/deals/{$deal->id}")->assertNotFound();

        $this->assertSame($deal->title, $deal->fresh()->title); // nothing changed
    }
}
