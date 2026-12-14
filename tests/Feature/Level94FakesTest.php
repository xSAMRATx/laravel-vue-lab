<?php

/*
 * Level 94 — fake mail, queues and notifications.
 * A test must never send a real email, wait for a queue worker, or notify a
 * real person. Laravel's fakes swap the real thing for a recording double:
 * the code under test runs for real, but Mail::fake() catches the mail
 * instead of sending it, and then you assert what WOULD have happened.
 * Run: php artisan test --filter=Level94FakesTest
 */

namespace Tests\Feature;

use App\Jobs\GenerateDealReport;
use App\Mail\DealReportMail;
use App\Models\Deal;
use App\Models\User;
use App\Notifications\DealPriceAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class Level94FakesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_report_job_is_queued_not_run_inside_the_request(): void
    {
        Queue::fake(); // from here, dispatch() records instead of running

        $this->postJson('/api/queue/report')->assertAccepted(); // 202: queued

        // Prove the controller handed the slow work to the queue (level 74).
        // Without the fake, phpunit.xml's sync driver would run it inline.
        Queue::assertPushed(GenerateDealReport::class);
    }

    public function test_the_demo_mail_is_queued_to_the_right_person(): void
    {
        Mail::fake();
        Deal::factory()->create(['title' => 'Dhaka to Cox Bazar', 'price' => 6500]);

        $this->postJson('/api/mail/demo', ['email' => 'demo@lab.test'])->assertAccepted();

        // assertQueued (not assertSent): level 76 queues the mail for a worker.
        // The callback checks the Mailable itself — recipient and content.
        Mail::assertQueued(DealReportMail::class, fn (DealReportMail $mail) => $mail->hasTo('demo@lab.test')
            && $mail->dealTitle === 'Dhaka to Cox Bazar');
    }

    public function test_the_demo_notification_goes_to_the_admin(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['email' => 'admin@lab.test']);
        Deal::factory()->create(['title' => 'Cheap flight', 'price' => 5000]);

        $this->postJson('/api/notifications/demo')->assertCreated();

        // Nothing was written to the notifications table — the fake caught it.
        Notification::assertSentTo($admin, DealPriceAlert::class);
        $this->assertDatabaseCount('notifications', 0);
    }
}
