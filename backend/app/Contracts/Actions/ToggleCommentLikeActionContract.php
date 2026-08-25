<?php
namespace App\Contracts\Actions;
use App\Models\Comment;
use App\Models\User;
interface ToggleCommentLikeActionContract { public function __invoke(Comment $comment, User $user): Comment; }
