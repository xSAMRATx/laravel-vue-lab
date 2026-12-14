<?php

/*
 * routes/channels.php (level 82) - who may subscribe to private/presence channels.
 * Flow: Echo asks to join "private-lab.user.3" -> pusher-js POSTs /broadcasting/auth
 *       (registered by bootstrap/app.php) -> Laravel runs the matching callback
 *       below with the logged-in user -> true = signed, false = 403, no subscription.
 * Public channels (level 81) never come here: anyone may listen to them.
 */

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

// Private: you may only listen to your OWN channel. The {id} in the channel
// name must be your user id - try subscribing to someone else's and watch the 403.
Broadcast::channel('lab.user.{id}', function (User $user, int $id) {
    return $user->id === $id;
});

// Presence: returning an array (not just true) means "yes, and this is who I am".
// Every subscriber receives the member list - that is the who-is-online list.
// Returning false/null would refuse the subscription.
Broadcast::channel('lab.presence', function (User $user) {
    return ['id' => $user->id, 'name' => $user->name];
});
