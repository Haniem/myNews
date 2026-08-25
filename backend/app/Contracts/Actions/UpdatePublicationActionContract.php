<?php
namespace App\Contracts\Actions;
use App\DTO\Publications\PublicationData;
use App\Models\Publication;
interface UpdatePublicationActionContract { public function __invoke(Publication $publication, PublicationData $data): Publication; }
