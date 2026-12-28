<?php

namespace App\Http\Controllers;

use App\Domain\Community\Actions\ReportCommunityContentAction;
use App\Domain\Community\Actions\ReviewCommunityReportAction;
use App\Domain\Community\Models\CommunityPost;
use App\Domain\Community\Models\CommunityReport;
use App\Http\Requests\Community\ReviewCommunityReportRequest;
use App\Http\Requests\Community\StoreCommunityReportRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CommunityReportController extends Controller
{
    public function store(StoreCommunityReportRequest $request, CommunityPost $post, ReportCommunityContentAction $action): JsonResponse
    {
        Gate::authorize('interact', $post);

        $validated = $request->validated();

        $report = $action->execute(
            post: $post,
            reporter: $request->user(),
            reason: $validated['reason'],
            commentId: isset($validated['comment_id'])
                ? (int) $validated['comment_id']
                : null,
        );

        return response()->json(
            ['report_id' => $report->id],
            $report->wasRecentlyCreated ? 201 : 200,
        );
    }

    public function index(Request $request): JsonResponse|Response
    {
        $reports = CommunityReport::query()
            ->where('status', 'open')
            ->with([
                'post:id,body,deleted_at',
                'comment:id,body',
                'reporter:id,name',
            ])
            ->latest('id')
            ->paginate(20);

        if ($request->expectsJson()) {
            return response()->json($reports);
        }

        return Inertia::render('Staff/Community/Reports', [
            'reports' => $reports,
        ]);
    }

    public function resolve(
        ReviewCommunityReportRequest $request,
        CommunityReport $report,
        ReviewCommunityReportAction $action,
    ): JsonResponse {
        $validated = $request->validated();

        $action->execute(
            report: $report,
            reviewer: $request->user(),
            decision: $validated['decision'],
            note: $validated['note'],
        );

        return response()->json([
            'message' => 'Report reviewed.',
        ]);
    }
}
