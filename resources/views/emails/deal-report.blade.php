{{--
    emails/deal-report.blade.php (level 76) - the Markdown mail body.
    <x-mail::message> and <x-mail::button> come from Laravel's mail theme;
    $dealTitle / $dealPrice are the Mailable's public properties.
--}}
<x-mail::message>
# Your deal report

The cheapest lab deal right now is **{{ $dealTitle }}** at **{{ number_format($dealPrice) }} BDT**.

This mail was queued (level 74) and, with `MAIL_MAILER=log`, written to
`storage/logs/laravel.log` instead of being sent anywhere real.

<x-mail::button :url="config('app.url').'/levels/76'">
Back to level 76
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
