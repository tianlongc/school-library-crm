<?php

namespace App\Domain\Loan\Models;

use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['old_values', 'new_values', 'version', 'changed_by_user_id'])]
class CirculationSettingChange extends Model
{
    protected function casts(): array
    {
        return ['old_values' => 'array', 'new_values' => 'array', 'version' => 'integer'];
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by_user_id');
    }
}
