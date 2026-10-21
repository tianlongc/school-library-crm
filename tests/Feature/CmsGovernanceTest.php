<?php

use App\Domain\Cms\Models\CmsPage;
use App\Domain\User\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');
    $this->page = CmsPage::query()->where('key', 'student_portal_homepage')->firstOrFail();
    $this->actingAs($this->admin);
});

/** @return array{schema_version: int, blocks: list<array<string, mixed>>} */
function governanceDocument(string $heading): array
{
    return ['schema_version' => 1, 'blocks' => [[
        'id' => 'announcement', 'type' => 'announcement', 'is_visible' => true,
        'data' => ['heading' => $heading, 'body' => 'School library notice.'],
    ]]];
}

function governanceVersion(CmsPage $page): int
{
    return (int) ($page->fresh()->getAttribute('version') ?? 0);
}

it('exposes the current version and separate publishing ability to the builder', function (): void {
    $this->get(route('admin.cms.index'))->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('page.version', 0)
            ->where('page.can_update', true)
            ->where('page.can_publish', true));
})->group('governance-proposal');

it('requires an expected version before accepting a draft', function (): void {
    $this->postJson(route('admin.cms.content.update'), ['content' => governanceDocument('New notice')])
        ->assertUnprocessable()->assertJsonValidationErrors('expected_version');
})->group('governance-proposal');

it('keeps a CMS viewer read only and denies restoring a draft', function (): void {
    $this->postJson(route('admin.cms.content.update'), [
        'content' => governanceDocument('Saved draft'), 'expected_version' => 0,
    ])->assertSuccessful();
    $revisionId = DB::table('cms_page_revisions')->value('id');
    $viewer = User::factory()->create();
    $viewer->givePermissionTo(['admin.dashboard.view', 'cms.view']);

    $this->actingAs($viewer)->get(route('admin.cms.index'))->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('page.can_update', false)
            ->where('page.can_publish', false));
    $this->getJson(route('admin.cms.revisions.index'))->assertSuccessful();
    $this->postJson(route('admin.cms.revisions.restore', $revisionId), ['expected_version' => 1])
        ->assertForbidden();
    expect($this->page->fresh()->draft_content)->toBe(governanceDocument('Saved draft'));
})->group('governance-proposal');

it('archives a draft and rejects a stale second editor without overwriting it', function (): void {
    $original = $this->page->draft_content;
    $live = $this->page->published_content;
    $this->postJson(route('admin.cms.content.update'), [
        'content' => governanceDocument('Editor A'), 'expected_version' => 0,
    ])->assertSuccessful()->assertJsonPath('page.version', 1);

    $this->postJson(route('admin.cms.content.update'), [
        'content' => governanceDocument('Editor B'), 'expected_version' => 0,
    ])->assertConflict();

    expect($this->page->fresh()->draft_content)->toBe(governanceDocument('Editor A'))
        ->and($this->page->fresh()->published_content)->toBe($live);
    $revision = DB::table('cms_page_revisions')->where('cms_page_id', $this->page->id)->first();
    expect(json_decode($revision->content, true, 512, JSON_THROW_ON_ERROR))->toBe($original)
        ->and((int) $revision->created_by_user_id)->toBe($this->admin->id);
    $this->assertDatabaseCount('cms_page_revisions', 1);
})->group('governance-proposal');

it('does not grant publishing merely because an editor can update the CMS', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo(['admin.dashboard.view', 'cms.view', 'cms.update']);
    $this->actingAs($editor)->postJson(route('admin.cms.content.update'), [
        'content' => governanceDocument('An editor draft'), 'expected_version' => 0,
    ])->assertSuccessful();
    $this->postJson(route('admin.cms.publish'), ['expected_version' => governanceVersion($this->page)])
        ->assertForbidden();
})->group('governance-proposal');

it('archives the previous publication and refuses publication of a stale version', function (): void {
    $original = $this->page->published_content;
    $this->postJson(route('admin.cms.content.update'), [
        'content' => governanceDocument('Ready to publish'), 'expected_version' => 0,
    ])->assertSuccessful();

    $this->postJson(route('admin.cms.publish'), ['expected_version' => 0])->assertConflict();
    $this->postJson(route('admin.cms.publish'), ['expected_version' => 1])
        ->assertSuccessful()->assertJsonPath('page.version', 2);

    expect($this->page->fresh()->published_content)->toBe(governanceDocument('Ready to publish'));
    $revision = DB::table('cms_page_revisions')->where('kind', 'published')->first();
    expect(json_decode($revision->content, true, 512, JSON_THROW_ON_ERROR))->toBe($original);
})->group('governance-proposal');

it('restores a revision into the draft without changing live content', function (): void {
    $original = $this->page->draft_content;
    $live = $this->page->published_content;
    $this->postJson(route('admin.cms.content.update'), [
        'content' => governanceDocument('Changed draft'), 'expected_version' => 0,
    ])->assertSuccessful();
    $revisionId = DB::table('cms_page_revisions')->where('cms_page_id', $this->page->id)->value('id');

    $this->postJson('/admin/cms/revisions/'.$revisionId.'/restore', ['expected_version' => 1])
        ->assertSuccessful()->assertJsonPath('page.version', 2);
    expect($this->page->fresh()->draft_content)->toBe($original)
        ->and($this->page->fresh()->published_content)->toBe($live);
    $this->assertDatabaseCount('cms_page_revisions', 2);
})->group('governance-proposal');

it('lists saved revisions only for authorized CMS users', function (): void {
    $this->getJson('/admin/cms/revisions')->assertSuccessful()->assertJsonStructure(['data']);
    $member = User::factory()->create();
    $member->assignRole('member');
    $this->actingAs($member)->getJson('/admin/cms/revisions')->assertForbidden();
})->group('governance-proposal');

it('rejects stale restore requests without changing either content snapshot', function (): void {
    $this->postJson(route('admin.cms.content.update'), [
        'content' => governanceDocument('Keep this draft'), 'expected_version' => 0,
    ])->assertSuccessful();
    $id = DB::table('cms_page_revisions')->value('id');
    $this->postJson('/admin/cms/revisions/'.$id.'/restore', ['expected_version' => 0])->assertConflict();
    expect($this->page->fresh()->draft_content)->toBe(governanceDocument('Keep this draft'));
})->group('governance-proposal');

it('cannot restore a revision belonging to another CMS page', function (): void {
    $otherPage = CmsPage::factory()->create(['key' => 'another-page']);
    $id = DB::table('cms_page_revisions')->insertGetId([
        'cms_page_id' => $otherPage->id, 'version' => 0, 'kind' => 'draft',
        'content' => json_encode(governanceDocument('Other page'), JSON_THROW_ON_ERROR),
        'created_by_user_id' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $this->postJson('/admin/cms/revisions/'.$id.'/restore', ['expected_version' => 0])->assertNotFound();
})->group('governance-proposal');

it('preserves media referenced only by an archived draft', function (): void {
    Storage::fake('public');
    $media = $this->page->addMedia(UploadedFile::fake()->image('notice.jpg'))->toMediaCollection('builder_images');
    $this->page->forceFill(['draft_content' => ['schema_version' => 1, 'blocks' => [[
        'id' => 'notice-image', 'type' => 'image', 'is_visible' => true,
        'data' => ['media_uuid' => $media->uuid, 'alt' => 'Library notice'],
    ]]]])->save();

    $this->postJson(route('admin.cms.content.update'), [
        'content' => governanceDocument('Text only'), 'expected_version' => 0,
    ])->assertSuccessful();

    $this->assertModelExists($media);
    Storage::disk('public')->assertExists($media->getPathRelativeToRoot());
})->group('governance-proposal');
