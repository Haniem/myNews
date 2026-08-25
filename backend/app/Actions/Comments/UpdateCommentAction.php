<?php
namespace App\Actions\Comments;
use App\Contracts\Actions\UpdateCommentActionContract;
use App\Models\Comment;
final class UpdateCommentAction implements UpdateCommentActionContract { public function __invoke(Comment $comment, string $body): Comment { $comment->update(['body' => $body]); return $comment->fresh(); } }
