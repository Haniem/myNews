<?php
namespace App\Actions\Comments;
use App\Contracts\Actions\ToggleCommentLikeActionContract;
use App\Models\Comment;
use App\Models\User;
final class ToggleCommentLikeAction implements ToggleCommentLikeActionContract
{
    public function __invoke(Comment $comment, User $user): Comment
    {
        $like = $comment->likes()->where('user_id', $user->id)->first();
        $like ? $like->delete() : $comment->likes()->create(['user_id' => $user->id]);
        return $comment->fresh();
    }
}
