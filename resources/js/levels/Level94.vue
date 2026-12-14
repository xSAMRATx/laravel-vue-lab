<!--
  Level 94 — Fake mail, queues and notifications
  Real file: tests/Feature/Level94FakesTest.php. A test must never send a
  real email or wait for a worker: Laravel fakes record what WOULD happen,
  and you assert on the recording.
-->
<script setup>
import TestLesson from '../components/demo/TestLesson.vue';

// Real code from this repo (trimmed). The full file is linked in "How this works" below.
const code = `// tests/Feature/Level94FakesTest.php
public function test_the_demo_mail_is_queued_to_the_right_person(): void
{
    Mail::fake(); // from here, mail is recorded, never sent
    Deal::factory()->create(['title' => 'Dhaka to Cox Bazar', 'price' => 6500]);

    $this->postJson('/api/mail/demo', ['email' => 'demo@lab.test'])
        ->assertAccepted();

    Mail::assertQueued(DealReportMail::class,
        fn (DealReportMail $mail) => $mail->hasTo('demo@lab.test')
            && $mail->dealTitle === 'Dhaka to Cox Bazar');
}

// Queue::fake() + Queue::assertPushed(GenerateDealReport::class)
// Notification::fake() + Notification::assertSentTo($admin, DealPriceAlert::class)`;
const points = [
        "Run the command above: 3 tests pass, and no real mail was sent",
        "Remove Mail::fake() once and see which assertion fails (phpunit.xml's array mailer still keeps you safe)",
        "Name one thing in amakeDaako you would fake first: SMS, FCM push, or the socket? Why?"
];
</script>

<template>
    <TestLesson prefix="level94" run="php artisan test --filter=Level94FakesTest" :code="code" :points="points">
        <p>
            <strong>Fakes</strong> swap the real mailer/queue/notifier for a recording double. Your controller
            runs for real; <code class="font-mono">Mail::fake()</code> catches the mail instead of sending it,
            then <code class="font-mono">Mail::assertQueued(...)</code> proves recipient and content.
        </p>
        <p class="text-muted">
            Same idea for <code class="font-mono">Queue::fake()</code> (job pushed, not run) and
            <code class="font-mono">Notification::fake()</code> (nothing written to the notifications table).
        </p>
    </TestLesson>
</template>
