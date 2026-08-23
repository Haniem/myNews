<?php

namespace App\Actions\Publications;

use App\Models\Publication;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class RecordPublicationViewAction
{
    public function __invoke(Publication $publication, ?User $user, string $ip, string $userAgent): void
    {
        $viewerKey = hash('sha256', $user ? "user:{$user->id}" : "guest:{$ip}:{$userAgent}");

        DB::transaction(function () use ($publication, $user, $viewerKey) {
            $publication->increment('views_count');
            $publication->views()->updateOrCreate(
                ['viewer_key' => $viewerKey],
                ['user_id' => $user?->id, 'last_viewed_at' => now()],
            );
        });
    }
}
