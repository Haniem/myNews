<?php
namespace App\Contracts\Actions;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
interface ListUnpublishedPublicationsActionContract { public function __invoke(User $author): LengthAwarePaginator; }
