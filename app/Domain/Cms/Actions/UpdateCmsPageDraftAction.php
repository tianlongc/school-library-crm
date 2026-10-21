<?php

namespace App\Domain\Cms\Actions;

use App\Domain\Cms\Models\CmsPage;
use App\Domain\User\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateCmsPageDraftAction
{
    public function __construct(private readonly CleanupCmsPageMediaAction $cleanupMedia) {}

    /**
     * @param  array<string, mixed>  $content
     */
    public function execute(CmsPage $cmsPage, array $content, User $updatedBy, int $expectedVersion): CmsPage
    {
        return DB::transaction(function () use ($cmsPage, $content, $updatedBy, $expectedVersion): CmsPage {
            $lockedPage = CmsPage::query()
                ->lockForUpdate()
                ->findOrFail($cmsPage->id);

            abort_unless(
                $lockedPage->version === $expectedVersion,
                409,
                'This page changed in another session. Reload before saving.',
            );

            $lockedPage->revisions()->create([
                'version' => $lockedPage->version,
                'kind' => 'draft',
                'content' => $lockedPage->draft_content,
                'created_by_user_id' => $updatedBy->id,
            ]);

            $lockedPage->forceFill([
                'draft_content' => $content,
                'version' => $lockedPage->version + 1,
                'updated_by_user_id' => $updatedBy->id,
            ])->saveOrFail();

            $lockedPage->refresh();
            $this->cleanupMedia->execute($lockedPage);

            return $lockedPage;
        });
    }
}
