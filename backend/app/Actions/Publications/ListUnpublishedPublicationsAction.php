<?php
namespace App\Actions\Publications;
use App\Contracts\Actions\ListUnpublishedPublicationsActionContract;
use App\Enums\PublicationStatus;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
final class ListUnpublishedPublicationsAction implements ListUnpublishedPublicationsActionContract
{
    public function __invoke(User $author): LengthAwarePaginator
    {
        return $author->publications()->whereIn('status', [PublicationStatus::Draft, PublicationStatus::Pending, PublicationStatus::Rejected])
            ->with(['author', 'city.region', 'district', 'organization', 'event', 'attachments'])->withCount(['comments', 'views as unique_views_count'])->latest()->paginate();
    }
}
