<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\Actions\CreateCommentActionContract;
use App\Contracts\Actions\ToggleCommentLikeActionContract;
use App\Contracts\Actions\UpdateCommentActionContract;
use App\DTO\Comments\CommentData;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommentRequest;
use App\Http\Requests\UpdateCommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Publication;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CommentController extends Controller
{
    public function index(Publication $publication): AnonymousResourceCollection
    {
        $userId = request()->user()?->id;
        $comments = $publication->comments()->whereNull('parent_id')->where('is_hidden', false)
            ->with(['user', 'images', 'replies' => fn ($query) => $query->where('is_hidden', false)->with(['user', 'images'])->withCount('likes')->oldest()])
            ->withCount('likes')->withExists(['likes as liked_by_me' => fn ($query) => $query->where('user_id', $userId)])->latest()->paginate();
        return CommentResource::collection($comments);
    }

    public function store(StoreCommentRequest $request, Publication $publication, CreateCommentActionContract $create): \Illuminate\Http\JsonResponse
    {
        $comment = $create($publication, $request->user(), CommentData::fromRequest($request->validated(), $request->file('images', [])));
        return (new CommentResource($this->loadComment($comment)))->response()->setStatusCode(201);
    }

    public function reply(StoreCommentRequest $request, Publication $publication, Comment $comment, CreateCommentActionContract $create): \Illuminate\Http\JsonResponse
    {
        $reply = $create($publication, $request->user(), CommentData::fromRequest($request->validated(), $request->file('images', [])), $comment);
        return (new CommentResource($this->loadComment($reply)))->response()->setStatusCode(201);
    }

    public function update(UpdateCommentRequest $request, Publication $publication, Comment $comment, UpdateCommentActionContract $update): CommentResource
    {
        $this->authorize('update', $comment);
        return new CommentResource($this->loadComment($update($comment, $request->validated('body'))));
    }

    public function toggleLike(Publication $publication, Comment $comment, ToggleCommentLikeActionContract $toggle): CommentResource
    {
        return new CommentResource($this->loadComment($toggle($comment, request()->user())));
    }

    public function destroy(Publication $publication, Comment $comment): \Illuminate\Http\Response
    {
        $this->authorize('delete', $comment); $comment->delete(); return response()->noContent();
    }

    private function loadComment(Comment $comment): Comment
    {
        return $comment->load(['user', 'images'])->loadCount('likes')->loadExists(['likes as liked_by_me' => fn ($query) => $query->where('user_id', request()->user()?->id)]);
    }
}
