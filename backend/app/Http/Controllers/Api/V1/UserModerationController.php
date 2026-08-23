<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ModerateUserReportRequest;
use App\Models\UserReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use App\Models\UserWarning;

class UserModerationController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => UserReport::query()->with([
            'reporter:id,name,email', 'publication:id,title', 'comment:id,publication_id,body',
            'reportedUser:id,name,email,blocked_at,bio',
            'reportedUser.publications' => fn ($query) => $query->select('id', 'author_id', 'title', 'status', 'published_at')->latest()->limit(5),
            'reportedUser.comments' => fn ($query) => $query->select('id', 'user_id', 'publication_id', 'body', 'created_at')->with('publication:id,title')->latest()->limit(5),
            'reportedUser.warnings' => fn ($query) => $query->latest()->limit(5),
        ])->latest()->paginate(30)]);
    }

    public function update(ModerateUserReportRequest $request, UserReport $report): JsonResponse
    {
        DB::transaction(function () use ($request, $report) {
            if ($request->validated('decision') === 'block') {
                $report->reportedUser()->update(['blocked_at' => now(), 'blocked_reason' => $request->validated('note') ?: $report->reason]);
            }
            if ($request->validated('decision') === 'warn') {
                UserWarning::query()->create(['user_id' => $report->reported_user_id, 'report_id' => $report->id, 'issued_by' => $request->user()->id, 'reason' => $request->validated('note') ?: $report->reason]);
            }
            $status = match ($request->validated('decision')) { 'block' => 'accepted', 'warn' => 'warned', default => 'dismissed' };
            $report->update(['status' => $status, 'resolved_by' => $request->user()->id, 'resolution_note' => $request->validated('note'), 'resolved_at' => now()]);
        });
        return response()->json(['data' => $report->fresh(['reportedUser', 'reporter'])]);
    }
}
