<?php

namespace App\Policies;

use App\Enums\PublicationStatus;
use App\Models\Publication;
use App\Models\User;

class PublicationPolicy
{
    public function view(?User $user, Publication $publication): bool
    {
        return $publication->status === PublicationStatus::Published || $user?->is($publication->author);
    }

    public function update(User $user, Publication $publication): bool
    {
        return $user->is($publication->author)
            && in_array($publication->status, [PublicationStatus::Draft, PublicationStatus::Rejected], true);
    }

    public function delete(User $user, Publication $publication): bool
    {
        return $user->is($publication->author) && in_array($publication->status, [PublicationStatus::Draft, PublicationStatus::Rejected, PublicationStatus::Pending], true);
    }

    public function schedule(User $user, Publication $publication): bool
    {
        return $user->is($publication->author) && $publication->status === PublicationStatus::Draft;
    }

    public function publish(User $user, Publication $publication): bool
    {
        return $user->is($publication->author);
    }
}
