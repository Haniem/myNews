<?php
namespace App\Contracts\Actions;
use App\DTO\Comments\CommentData;
use App\Models\Comment;
use App\Models\Publication;
use App\Models\User;
interface CreateCommentActionContract { public function __invoke(Publication $publication, User $author, CommentData $data, ?Comment $parent = null): Comment; }
