<?php

/*
 * DealPolicy — WHO may do WHAT with a deal (level 51).
 * Flow: OwnedDealController calls Gate::authorize('update', $deal) → Laravel finds this class
 *       (Deal model → DealPolicy, by name) → runs update() → false = 403 "This action is unauthorized."
 *
 * A policy = the rules for ONE model, kept in one place. Controllers just ask "may I?".
 * The ->can('deals.…') parts are permissions from spatie/laravel-permission (level 52).
 */

namespace App\Policies;

use App\Models\Deal;
use App\Models\User;

class DealPolicy
{
    // May this user create a deal of their own?
    public function create(User $user): bool
    {
        return $user->can('deals.create');
    }

    // Owner, or someone allowed to edit ANY deal (admin).
    public function update(User $user, Deal $deal): bool
    {
        return $deal->user_id === $user->id || $user->can('deals.edit-any');
    }

    // Owner, or someone allowed to delete ANY deal (admin).
    public function delete(User $user, Deal $deal): bool
    {
        return $deal->user_id === $user->id || $user->can('deals.delete-any');
    }
}
