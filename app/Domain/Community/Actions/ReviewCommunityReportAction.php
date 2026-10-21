<?php

namespace App\Domain\Community\Actions;

use App\Domain\Community\Enums\CommunityPostStatus;
use App\Domain\Community\Models\CommunityPost;
use App\Domain\Community\Models\CommunityPostComment;
use App\Domain\Community\Models\CommunityReport;
use App\Domain\User\Models\User;
use Illuminate\Support\Facades\DB;

class ReviewCommunityReportAction
{
    public function execute(CommunityReport $report, User $reviewer, string $decision, string $note): CommunityReport
    {
        return DB::transaction(function () use (
            $report,
            $reviewer,
            $decision,
            $note,
        ): CommunityReport {
            $locked = CommunityReport::query()
                ->lockForUpdate()
                ->findOrFail($report->id);

            abort_unless(
                $locked->status === 'open',
                409,
                'This report has already been reviewed.',
            );

            if ($decision === 'hide') {
                if ($locked->community_post_comment_id !== null) {
                    CommunityPostComment::query()
                        ->where('community_post_id', $locked->community_post_id)
                        ->findOrFail($locked->community_post_comment_id)
                        ->forceFill(['hidden_at' => now()])
                        ->saveOrFail();
                } else {
                    CommunityPost::withTrashed()
                        ->findOrFail($locked->community_post_id)
                        ->forceFill(['status' => CommunityPostStatus::Hidden])
                        ->saveOrFail();
                }
            }

            $locked->forceFill([
                'status' => 'resolved',
                'decision' => $decision,
                'note' => $note,
                'reviewed_by_user_id' => $reviewer->id,
                'reviewed_at' => now(),
            ])->saveOrFail();

            return $locked;
        });
    }
}
