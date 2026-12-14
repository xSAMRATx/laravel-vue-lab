<?php

/*
 * Tests for module 10 (levels 74-82): queued job + status, queued mail,
 * database notifications + bell endpoints, events/listeners, broadcast event
 * and channel auth. phpunit.xml pins QUEUE_CONNECTION=sync, MAIL_MAILER=array
 * and BROADCAST_CONNECTION=null, so nothing here needs a worker, SMTP or Reverb.
 * Run: php artisan test --filter=AsyncLabTest
 */

namespace Tests\Feature;

use App\Events\DealCreated;
use App\Events\LabMessage;
use App\Jobs\GenerateDealReport;
use App\Mail\DealReportMail;
use App\Models\Deal;
use App\Models\JobRun;
use App\Models\User;
use App\Notifications\DealPriceAlert;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AsyncLabTest extends TestCase
{
    use RefreshDatabase;

    // Level 74: dispatching only queues - the job does not run inside the request.
    public function test_dispatching_the_report_job_queues_it_and_creates_a_pending_run(): void
    {
        Queue::fake();

        $this->postJson('/api/queue/report')->assertAccepted()
            ->assertJsonPath('name', 'GenerateDealReport')
            ->assertJsonPath('status', 'pending');

        Queue::assertPushed(GenerateDealReport::class);
        $this->assertDatabaseHas('job_runs', ['status' => 'pending', 'progress' => 0]);
    }

    // Levels 74-75: with the sync driver the worker's work happens at once and
    // the status board ends at done/100 with the report numbers.
    public function test_the_job_runs_and_the_status_board_shows_the_result(): void
    {
        Deal::factory()->create(['title' => 'Cheap deal', 'price' => 1000]);
        Deal::factory()->create(['title' => 'Pricey deal', 'price' => 9000]);

        $response = $this->postJson('/api/queue/report')->assertAccepted()
            ->assertJsonPath('status', 'done')
            ->assertJsonPath('progress', 100)
            ->assertJsonPath('result.deals', 2)
            ->assertJsonPath('result.total_price', 10000)
            ->assertJsonPath('result.cheapest', 'Cheap deal');

        $this->getJson('/api/queue/runs')->assertOk()
            ->assertJsonPath('runs.0.id', $response->json('id'))
            ->assertJsonPath('runs.0.status', 'done');
        $this->getJson('/api/queue/runs/'.$response->json('id'))->assertOk()
            ->assertJsonPath('status', 'done');
    }

    // Level 75: a failed job says so on the board instead of staying "processing".
    public function test_a_failed_job_marks_its_run_failed(): void
    {
        $run = JobRun::create(['name' => 'GenerateDealReport', 'status' => 'processing']);
        (new GenerateDealReport($run->id))->failed(new \RuntimeException('boom'));

        $this->assertSame('failed', $run->refresh()->status);
        $this->assertStringContainsString('boom', $run->message);
    }

    // Level 76: the mail is queued (not sent inline) and carries the cheapest deal.
    public function test_demo_mail_is_queued_with_the_cheapest_deal(): void
    {
        Mail::fake();
        Deal::factory()->create(['title' => 'Dhaka to Cox Bazar', 'price' => 6500]);
        Deal::factory()->create(['title' => 'Dhaka to Dubai', 'price' => 58000]);

        $this->postJson('/api/mail/demo', ['email' => 'demo@lab.test'])->assertAccepted()
            ->assertJsonPath('queued', true)
            ->assertJsonPath('to', 'demo@lab.test');

        Mail::assertQueued(DealReportMail::class, fn (DealReportMail $mail) => $mail->hasTo('demo@lab.test')
            && $mail->dealTitle === 'Dhaka to Cox Bazar'
            && $mail->envelope()->subject === 'Your deal report: Dhaka to Cox Bazar');

        $this->postJson('/api/mail/demo', ['email' => 'not-an-email'])->assertUnprocessable();
        $this->getJson('/api/mail/status')->assertOk()->assertJsonPath('mailer', 'array');
    }

    // Level 76: the Mailable really renders (markdown view + public properties).
    public function test_the_mailable_renders_its_markdown_view(): void
    {
        $html = (new DealReportMail('Dhaka to Cox Bazar', 6500))->render();

        $this->assertStringContainsString('Dhaka to Cox Bazar', $html);
        $this->assertStringContainsString('6,500', $html);
    }

    // Level 77: as a guest the demo notification goes to the seeded admin.
    public function test_guest_demo_notification_goes_to_the_admin(): void
    {
        $admin = User::factory()->create(['email' => 'admin@lab.test']);
        Deal::factory()->create(['title' => 'Cheap deal', 'price' => 1000]);

        $this->postJson('/api/notifications/demo')->assertCreated()
            ->assertJsonPath('notified', 'admin@lab.test')
            ->assertJsonPath('unread', 1);

        $this->assertSame(1, $admin->unreadNotifications()->count());
        $this->assertSame('Price alert', $admin->notifications()->first()->data['title']);
    }

    // Level 77: without demo users the endpoint explains the seeder, no crash.
    public function test_demo_notification_without_demo_users_explains_the_seeder(): void
    {
        Deal::factory()->create();

        $this->postJson('/api/notifications/demo')->assertUnprocessable()
            ->assertJsonPath('message', 'No demo user yet. Run: php artisan db:seed --class=AuthLabSeeder');
    }

    // Levels 77-78: logged in, the demo notifies me; the bell reads and marks read.
    public function test_bell_endpoints_list_and_mark_notifications_read(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Deal::factory()->create(['title' => 'Cheap deal', 'price' => 1000]);
        $other->notify(new DealPriceAlert('Someone elses', 5));

        $this->actingAs($user)->postJson('/api/notifications/demo')->assertCreated()
            ->assertJsonPath('notified', $user->email);

        $list = $this->actingAs($user)->getJson('/api/notifications')->assertOk()
            ->assertJsonPath('unread', 1)
            ->assertJsonCount(1, 'notifications');
        $id = $list->json('notifications.0.id');

        // Someone else's notification id is a 404 for me, never a mark-read.
        $this->actingAs($user)->postJson('/api/notifications/'.$other->notifications()->first()->id.'/read')->assertNotFound();

        $this->actingAs($user)->postJson("/api/notifications/{$id}/read")->assertOk()
            ->assertJsonPath('unread', 0);
        $this->actingAs($user)->postJson('/api/notifications/read-all')->assertOk()
            ->assertJsonPath('unread', 0);
    }

    // Level 78: the bell endpoints need login.
    public function test_notification_list_needs_login(): void
    {
        $this->getJson('/api/notifications')->assertUnauthorized();
    }

    // Level 79: creating through the demo fires DealCreated and the discovered
    // listener writes its activity row + notifies the admin.
    public function test_event_demo_fires_deal_created_and_the_listener_reacts(): void
    {
        $admin = User::factory()->create(['email' => 'admin@lab.test']);

        $this->postJson('/api/event-lab/deal', ['title' => 'Event deal', 'price' => 4500])
            ->assertCreated()->assertJsonPath('deal.title', 'Event deal');

        $this->assertDatabaseHas('deals', ['title' => 'Event deal']);
        $this->assertTrue(Activity::where('description', 'DealCreated event handled')->exists());
        $this->assertSame(1, $admin->unreadNotifications()->count());

        $this->getJson('/api/event-lab/handled')->assertOk()
            ->assertJsonPath('handled.0.deal_title', 'Event deal');

        $this->postJson('/api/event-lab/deal', ['title' => '', 'price' => 0])->assertUnprocessable();
    }

    // Level 79: the event really is dispatched (not just the side effects).
    public function test_deal_created_event_is_dispatched(): void
    {
        Event::fake([DealCreated::class]);

        $this->postJson('/api/event-lab/deal', ['title' => 'Event deal', 'price' => 4500])->assertCreated();

        Event::assertDispatched(DealCreated::class, fn (DealCreated $event) => $event->deal->title === 'Event deal');
    }

    // Levels 80-82: each scope broadcasts on the right kind of channel.
    public function test_lab_message_broadcasts_on_public_private_and_presence_channels(): void
    {
        $public = new LabMessage('id-1', 'hi', 'Guest', 'public');
        $this->assertInstanceOf(Channel::class, $public->broadcastOn()[0]);
        $this->assertSame('lab-messages', $public->broadcastOn()[0]->name);
        $this->assertSame('lab.message', $public->broadcastAs());
        $this->assertSame('hi', $public->broadcastWith()['message']);

        $private = new LabMessage('id-2', 'hi', 'Admin', 'private', 7);
        $this->assertInstanceOf(PrivateChannel::class, $private->broadcastOn()[0]);
        $this->assertSame('private-lab.user.7', $private->broadcastOn()[0]->name);

        $presence = new LabMessage('id-3', 'hi', 'Admin', 'presence', 7);
        $this->assertInstanceOf(PresenceChannel::class, $presence->broadcastOn()[0]);
        $this->assertSame('presence-lab.presence', $presence->broadcastOn()[0]->name);
    }

    // Levels 80-81: sending works with no Reverb at all (null broadcaster here,
    // polling fallback feed returns the message).
    public function test_broadcast_message_is_saved_for_the_polling_fallback(): void
    {
        $this->postJson('/api/broadcast-lab/message', ['message' => 'Hello channel', 'scope' => 'public'])
            ->assertCreated()
            ->assertJsonPath('message.message', 'Hello channel')
            ->assertJsonPath('broadcast', true);

        $this->getJson('/api/broadcast-lab/messages?scope=public')->assertOk()
            ->assertJsonPath('messages.0.message', 'Hello channel');

        $this->getJson('/api/broadcast-lab/status')->assertOk()
            ->assertJsonPath('connection', 'null');
    }

    // Level 82: private/presence sends need login; private feed only shows mine.
    public function test_private_and_presence_messages_need_login(): void
    {
        $this->postJson('/api/broadcast-lab/message', ['message' => 'hi', 'scope' => 'private'])->assertUnauthorized();
        $this->postJson('/api/broadcast-lab/message', ['message' => 'hi', 'scope' => 'presence'])->assertUnauthorized();
        $this->getJson('/api/broadcast-lab/messages?scope=private')->assertUnauthorized();

        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/api/broadcast-lab/message', ['message' => 'mine', 'scope' => 'private'])
            ->assertCreated();
        $this->actingAs($user)->getJson('/api/broadcast-lab/messages?scope=private')->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.message', 'mine');

        $other = User::factory()->create();
        $this->actingAs($other)->getJson('/api/broadcast-lab/messages?scope=private')->assertOk()
            ->assertJsonCount(0, 'messages');
    }

    // Level 82: channel auth callbacks - own private channel yes, someone
    // else's no; presence returns who I am. (Same callbacks /broadcasting/auth runs.)
    public function test_channel_auth_callbacks(): void
    {
        $user = User::factory()->create(['name' => 'Lab Admin']);
        $callbacks = collect(Broadcast::getChannels());

        $private = $callbacks->get('lab.user.{id}');
        $this->assertNotNull($private, 'private channel callback is registered');
        $this->assertTrue($private($user, $user->id));
        $this->assertFalse($private($user, $user->id + 1));

        $presence = $callbacks->get('lab.presence');
        $this->assertNotNull($presence, 'presence channel callback is registered');
        $this->assertSame(['id' => $user->id, 'name' => 'Lab Admin'], $presence($user));
    }
}
