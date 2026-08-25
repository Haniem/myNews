<?php
namespace App\Actions\Publications;

use App\Enums\PublicationStatus;
use App\Jobs\FetchEventWeatherJob;
use App\Models\Publication;
use Illuminate\Support\Facades\DB;

final class PublishScheduledPublicationsAction
{
    public function __invoke(): int
    {
        $publications = Publication::query()->where('status', PublicationStatus::Pending)->whereNotNull('scheduled_at')->where('scheduled_at', '<=', now())->with('event')->get();
        foreach ($publications as $publication) {
            DB::transaction(function () use ($publication) {
                $publication->update(['status' => PublicationStatus::Published, 'published_at' => now(), 'scheduled_at' => null]);
            });
            if ($publication->event) FetchEventWeatherJob::dispatch($publication->event->getKey());
        }
        return $publications->count();
    }
}
