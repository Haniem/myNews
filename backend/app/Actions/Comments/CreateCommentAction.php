<?php
namespace App\Actions\Comments;
use App\Contracts\Actions\CreateCommentActionContract;
use App\DTO\Comments\CommentData;
use App\Models\Comment;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use DomainException;
final class CreateCommentAction implements CreateCommentActionContract
{
    public function __invoke(Publication $publication, User $author, CommentData $data, ?Comment $parent = null): Comment
    {
        if (! $publication->comments_enabled) throw new DomainException('Comments are disabled for this publication.');
        if ($parent && ($parent->publication_id !== $publication->id || $parent->parent_id !== null)) throw new DomainException('Replies may only target a top-level comment in this publication.');
        return DB::transaction(function () use ($publication, $author, $data, $parent) {
            $comment = $publication->comments()->create(['body' => $data->body, 'user_id' => $author->id, 'parent_id' => $parent?->id]);
            foreach ($data->images as $image) $comment->images()->create(['path' => $image->store('comments', 'public'), 'original_name' => $image->getClientOriginalName(), 'size' => $image->getSize()]);
            return $comment;
        });
    }
}
