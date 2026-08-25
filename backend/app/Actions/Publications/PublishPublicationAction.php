<?php

namespace App\Actions\Publications;

use App\Contracts\Actions\PublishPublicationActionContract;
use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Jobs\FetchEventWeatherJob;
use App\Models\Publication;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

final class PublishPublicationAction implements PublishPublicationActionContract
{
    public function __invoke(User $actor, Publication $publication): Publication
    {
        if (! in_array($publication->status, [PublicationStatus::Draft, PublicationStatus::Pending], true)) {
            throw new DomainException('Publication cannot be published from its current status.');
        }

        if ($publication->type === PublicationType::Event && $publication->event?->starts_at->isPast()) {
            throw new DomainException('A past event cannot be published.');
        }

        $published = DB::transaction(function () use ($publication) {
            $publication->update([
                'status' => PublicationStatus::Published,
                'published_at' => now(),
                'scheduled_at' => null,
            ]);

            return $publication->fresh(['author', 'city.region', 'organization', 'event']);
        });

        if ($published->event !== null) {
            FetchEventWeatherJob::dispatch($published->event->getKey());
        }

        return $published;
    }
}
