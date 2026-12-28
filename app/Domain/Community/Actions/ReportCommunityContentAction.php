<?php

namespace App\Domain\Community\Actions;

use App\Domain\Community\Models\CommunityPost;
use App\Domain\Community\Models\CommunityPostComment;
use App\Domain\Community\Models\CommunityReport;
use App\Domain\User\Models\User;

class ReportCommunityContentAction
{
    public function execute(CommunityPost $post, User $reporter, string $reason, ?int $commentId): CommunityReport
    {
        if ($commentId !== null) {
            CommunityPostComment::query()
                ->where('community_post_id', $post->id)
                ->whereNull('hidden_at')
                ->findOrFail($commentId);
        }

        return CommunityReport::query()->firstOrCreate([
            'reporter_user_id' => $reporter->id,
            'target_key' => $commentId === null
                ? 'post:'.$post->id
                : 'comment:'.$commentId,
        ], [
            'community_post_id' => $post->id,
            'community_post_comment_id' => $commentId,
            'reason' => $reason,
        ]);
    }
}
