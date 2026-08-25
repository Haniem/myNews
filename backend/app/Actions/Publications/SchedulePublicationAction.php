<?php
namespace App\Actions\Publications;
use App\Contracts\Actions\SchedulePublicationActionContract;
use App\Enums\PublicationStatus;
use App\Models\Publication;
use Carbon\CarbonImmutable;
use DomainException;
final class SchedulePublicationAction implements SchedulePublicationActionContract
{
    public function __invoke(Publication $publication, string $scheduledAt): Publication
    {
        if ($publication->status !== PublicationStatus::Draft) throw new DomainException('Only drafts can be scheduled.');
        $at = CarbonImmutable::parse($scheduledAt);
        if ($at->isPast()) throw new DomainException('Publication time must be in the future.');
        $publication->update(['status' => PublicationStatus::Pending, 'scheduled_at' => $at]);
        return $publication->fresh();
    }
}
