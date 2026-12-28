<?php

namespace App\Domain\Community\Models;

use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['community_post_id', 'community_post_comment_id', 'reporter_user_id', 'target_key', 'reason'])]
class CommunityReport extends Model
{
    protected $attributes = ['status' => 'open'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(CommunityPost::class, 'community_post_id')
            ->withTrashed();
    }

    public function comment(): BelongsTo
    {
        return $this->belongsTo(
            CommunityPostComment::class,
            'community_post_comment_id',
        );
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_user_id');
    }
}
