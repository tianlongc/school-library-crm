<?php

namespace App\Domain\Cms\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['cms_page_id', 'version', 'kind', 'content', 'created_by_user_id'])]
class CmsPageRevision extends Model
{
    protected function casts(): array
    {
        return [
            'content' => 'array',
            'version' => 'integer',
        ];
    }
}
