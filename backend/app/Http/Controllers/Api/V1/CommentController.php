<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Publication;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CommentController extends Controller
{
    public function index(Publication $publication): AnonymousResourceCollection
    {
        return CommentResource::collection($publication->comments()->where('is_hidden', false)->with(['user', 'images'])->latest()->paginate());
    }

    public function store(StoreCommentRequest $request, Publication $publication): CommentResource
    {
        $comment = $publication->comments()->create(['body' => $request->validated('body'), 'user_id' => $request->user()->id]);
        foreach ($request->file('images', []) as $image) {
            $path = $image->store('comments', 'public');
            $comment->images()->create(['path' => $path, 'original_name' => $image->getClientOriginalName(), 'size' => $image->getSize()]);
        }
        return new CommentResource($comment->load(['user', 'images']));
    }

    public function destroy(Publication $publication, Comment $comment): \Illuminate\Http\Response
    {
        abort_unless($comment->user_id === request()->user()->id, 403);
        $comment->delete();
        return response()->noContent();
    }
}
