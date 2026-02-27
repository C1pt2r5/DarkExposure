<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Webhook;

class WebhookPolicy
{
    /**
     * Determine if the user can view the webhook.
     */
    public function view(User $user, Webhook $webhook): bool
    {
        return $user->team_id === $webhook->team_id;
    }

    /**
     * Determine if the user can create webhooks.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('webhooks.create') || $user->isAdmin();
    }

    /**
     * Determine if the user can update the webhook.
     */
    public function update(User $user, Webhook $webhook): bool
    {
        return $user->team_id === $webhook->team_id && 
               ($user->hasPermission('webhooks.edit') || $user->isAdmin());
    }

    /**
     * Determine if the user can delete the webhook.
     */
    public function delete(User $user, Webhook $webhook): bool
    {
        return $user->team_id === $webhook->team_id && 
               ($user->hasPermission('webhooks.delete') || $user->isAdmin());
    }
}
