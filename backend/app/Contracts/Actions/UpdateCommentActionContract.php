<?php
namespace App\Contracts\Actions;
use App\Models\Comment;
interface UpdateCommentActionContract { public function __invoke(Comment $comment, string $body): Comment; }
