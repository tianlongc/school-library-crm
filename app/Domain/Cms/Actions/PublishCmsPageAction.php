<?php

namespace App\Domain\Cms\Actions;

use App\Domain\Cms\Models\CmsPage;
use App\Domain\User\Models\User;
use Illuminate\Support\Facades\DB;

class PublishCmsPageAction
{
    public function __construct(private readonly CleanupCmsPageMediaAction $cleanupMedia) {}

    public function execute(CmsPage $cmsPage, User $updatedBy, int $expectedVersion): CmsPage
    {
        return DB::transaction(function () use ($cmsPage, $updatedBy, $expectedVersion): CmsPage {
            $lockedPage = CmsPage::query()
                ->lockForUpdate()
                ->findOrFail($cmsPage->id);

            abort_unless(
                $lockedPage->version === $expectedVersion,
                409,
                'The draft changed. Review it before publishing.',
            );

            if ($lockedPage->published_content !== null) {
                $lockedPage->revisions()->create([
                    'version' => $lockedPage->version,
                    'kind' => 'published',
                    'content' => $lockedPage->published_content,
                    'created_by_user_id' => $updatedBy->id,
                ]);
            }

            $lockedPage->forceFill([
                'published_content' => $lockedPage->draft_content,
                'published_at' => now(),
                'version' => $lockedPage->version + 1,
                'updated_by_user_id' => $updatedBy->id,
            ])->saveOrFail();

            $lockedPage->refresh();
            $this->cleanupMedia->execute($lockedPage);

            return $lockedPage;
        });
    }
}
