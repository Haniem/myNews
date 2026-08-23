<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserReportRequest;
use App\Models\User;
use App\Models\UserReport;
use App\Models\Comment;
use Illuminate\Http\JsonResponse;

class UserReportController extends Controller
{
    public function store(StoreUserReportRequest $request, User $user): JsonResponse
    {
        $commentId = $request->validated('comment_id');
        $publicationId = $request->validated('publication_id');
        if ($commentId) {
            $comment = Comment::query()->findOrFail($commentId);
            abort_unless($comment->user_id === $user->id, 422, 'Комментарий не принадлежит выбранному пользователю.');
            $publicationId = $comment->publication_id;
        }
        $source = $commentId ? 'comment' : ($publicationId ? 'publication' : 'profile');
        $report = UserReport::query()->create([
            'reporter_id' => $request->user()->id,
            'reported_user_id' => $user->id,
            'publication_id' => $publicationId,
            'comment_id' => $commentId,
            'source' => $source,
            'reason' => $request->validated('reason'),
        ]);

        return response()->json(['data' => $report], 201);
    }
}
