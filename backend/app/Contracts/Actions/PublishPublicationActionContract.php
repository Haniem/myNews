<?php

namespace App\Contracts\Actions;

use App\Models\Publication;
use App\Models\User;

interface PublishPublicationActionContract
{
    public function __invoke(User $actor, Publication $publication): Publication;
}
