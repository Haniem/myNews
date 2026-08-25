<?php
namespace App\Contracts\Actions;
use App\Models\Publication;
interface SchedulePublicationActionContract { public function __invoke(Publication $publication, string $scheduledAt): Publication; }
