<?php

/*
 * LabMessage (levels 80-82) - a broadcast event: an event that also goes to
 * browsers over WebSockets (Reverb, level 80) where Echo listens (level 81).
 * Flow: POST /api/broadcast-lab/message -> broadcast(new LabMessage(...)) ->
 *       Reverb pushes it to everyone subscribed to the channel -> Vue appends it.
 * ShouldBroadcastNow = send right away. Plain ShouldBroadcast would queue the
 * broadcast first (fine in production, one more moving part while learning).
 */

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class LabMessage implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public string $id,       // lets Vue de-duplicate the polling fallback
        public string $message,
        public string $sender,
        public string $scope = 'public', // public | private | presence
        public ?int $userId = null,      // private channel owner (level 82)
    ) {}

    /** Which channel(s) this message goes to - the heart of levels 81-82. */
    public function broadcastOn(): array
    {
        return match ($this->scope) {
            // Private: only the owner may subscribe (routes/channels.php checks).
            'private' => [new PrivateChannel('lab.user.'.$this->userId)],
            // Presence: subscribers also see WHO else is subscribed (level 82).
            'presence' => [new PresenceChannel('lab.presence')],
            // Public: anyone may listen, no login, no auth check.
            default => [new Channel('lab-messages')],
        };
    }

    /** The event name Echo listens for: .listen('.lab.message', ...) - note the dot. */
    public function broadcastAs(): string
    {
        return 'lab.message';
    }

    /** The JSON payload. Without this, all public properties would be sent. */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->id,
            'message' => $this->message,
            'sender' => $this->sender,
            'scope' => $this->scope,
            'sent_at' => now()->toIso8601String(),
        ];
    }
}
