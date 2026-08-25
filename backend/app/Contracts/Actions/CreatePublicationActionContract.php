<?php
namespace App\Contracts\Actions;
use App\DTO\Publications\PublicationData;
use App\Models\Publication;
use App\Models\User;
interface CreatePublicationActionContract { public function __invoke(User $author, PublicationData $data): Publication; }
