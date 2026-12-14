<?php

/*
 * DealPriceAlert (levels 77-78) - a database notification.
 * Flow: $user->notify(new DealPriceAlert(...)) -> via() says "database" ->
 *       toArray() becomes the JSON in notifications.data -> the bell (level 78)
 *       reads it back with $user->notifications / unreadNotifications.
 * Add 'mail' to via() and a toMail() method and the same notify() also emails.
 */

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class DealPriceAlert extends Notification
{
    public function __construct(
        public string $dealTitle,
        public int $dealPrice,
    ) {}

    /** @return list<string> the channels this notification goes out on */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** What the bell shows. Keep it small: ids and display text, not whole models. */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Price alert',
            'message' => "{$this->dealTitle} is now {$this->dealPrice} BDT.",
            'deal_title' => $this->dealTitle,
            'deal_price' => $this->dealPrice,
        ];
    }
}
