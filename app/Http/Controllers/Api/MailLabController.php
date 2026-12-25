<?php

/*
 * MailLabController (level 76) - queue one demo mail and say where it lands.
 * With MAIL_MAILER=log the mail is written to storage/logs/laravel.log when the
 * queue worker sends it. Want a real inbox UI locally? Mailpit (free) catches
 * SMTP on 127.0.0.1:1025 - set MAIL_MAILER=smtp and MAIL_PORT=1025 in .env.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\DealReportMail;
use App\Models\Deal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class MailLabController extends Controller
{
    // GET /api/mail/status -> what the page needs to explain itself.
    public function status(): JsonResponse
    {
        return response()->json([
            'mailer' => config('mail.default'),
            'queue_connection' => config('queue.default'),
            'from' => config('mail.from.address'),
        ]);
    }

    // POST /api/mail/demo {email} -> queue the cheapest-deal report to that address.
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $deal = Deal::query()->whereNull('user_id')->orderBy('price')->firstOrFail();

        // ->queue() + ShouldQueue on the Mailable: this returns immediately,
        // the worker sends it (or writes it to the log) a moment later.
        Mail::to($validated['email'])->queue(new DealReportMail($deal->title, $deal->price));

        return response()->json([
            'queued' => true,
            'to' => $validated['email'],
            'subject' => 'Your deal report: '.$deal->title,
            'mailer' => config('mail.default'),
            'hint' => config('mail.default') === 'log'
                ? 'The worker will write this mail into storage/logs/laravel.log - open it and search for the subject.'
                : 'The worker will hand this mail to the "'.config('mail.default').'" mailer.',
        ], 202);
    }
}
