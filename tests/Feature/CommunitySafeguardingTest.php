<?php

use App\Domain\Community\Enums\CommunityPostStatus;
use App\Domain\Community\Models\CommunityPost;
use App\Domain\Community\Models\CommunityPostComment;
use App\Domain\User\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->member = User::factory()->create();
    $this->member->assignRole('member');
    $this->staff = User::factory()->create();
    $this->staff->assignRole('librarian');
    $this->post = CommunityPost::factory()->create();
    $this->actingAs($this->member);
});

function safeguardingReportUrl(CommunityPost $post): string
{
    return '/member/community/posts/'.$post->id.'/report';
}

it('records the authenticated reporter and keeps reports out of member feeds', function (): void {
    $this->postJson(safeguardingReportUrl($this->post), [
        'reason' => 'This post contains harassment.', 'reporter_user_id' => $this->staff->id,
    ])->assertCreated()->assertJsonStructure(['report_id']);
    $this->assertDatabaseHas('community_reports', [
        'reporter_user_id' => $this->member->id, 'community_post_id' => $this->post->id,
        'status' => 'open', 'reason' => 'This post contains harassment.',
    ]);
    $this->postJson('/member/community/feed', [])->assertSuccessful()
        ->assertJsonMissingPath('data.0.reason')->assertJsonMissingPath('data.0.reporter_user_id');
})->group('governance-proposal');

it('does not create duplicate reports for the same reporter and target', function (): void {
    $payload = ['reason' => 'This needs a staff review.'];
    $first = $this->postJson(safeguardingReportUrl($this->post), $payload)->assertCreated();
    $this->postJson(safeguardingReportUrl($this->post), $payload)->assertSuccessful()
        ->assertJsonPath('report_id', $first->json('report_id'));
    $this->assertDatabaseCount('community_reports', 1);
})->group('governance-proposal');

it('validates a report reason and rejects comments from another post', function (): void {
    $this->postJson(safeguardingReportUrl($this->post), ['reason' => ''])
        ->assertUnprocessable()->assertJsonValidationErrors('reason');
    $otherComment = CommunityPostComment::factory()->create();
    $this->postJson(safeguardingReportUrl($this->post), [
        'reason' => 'Please review this comment.', 'comment_id' => $otherComment->id,
    ])->assertNotFound();
})->group('governance-proposal');

it('prevents members from reading the private moderation queue', function (): void {
    $this->getJson('/staff/community/reports')->assertForbidden();
    $this->actingAs($this->staff)->getJson('/staff/community/reports')
        ->assertSuccessful()->assertJsonStructure(['data']);
})->group('governance-proposal');

it('requires a staff reason before hiding a reported post and excludes it from the feed', function (): void {
    $reportId = $this->postJson(safeguardingReportUrl($this->post), [
        'reason' => 'This post contains bullying.',
    ])->assertCreated()->json('report_id');
    $url = '/staff/community/reports/'.$reportId.'/resolve';

    $this->postJson($url, ['decision' => 'hide', 'note' => 'Bullying confirmed.'])->assertForbidden();
    $this->actingAs($this->staff)->postJson($url, ['decision' => 'hide', 'note' => ''])
        ->assertUnprocessable()->assertJsonValidationErrors('note');
    $this->postJson($url, ['decision' => 'hide', 'note' => 'Bullying confirmed.'])->assertSuccessful();

    expect($this->post->fresh()->status)->toBe(CommunityPostStatus::Hidden);
    $this->assertDatabaseHas('community_reports', [
        'id' => $reportId, 'status' => 'resolved', 'decision' => 'hide',
        'reviewed_by_user_id' => $this->staff->id, 'note' => 'Bullying confirmed.',
    ]);
    $this->actingAs($this->member)->postJson('/member/community/feed', [])->assertSuccessful()
        ->assertJsonCount(0, 'data');
    $this->postJson(route('member.community.posts.comments.store', $this->post), ['body' => 'Another comment'])
        ->assertForbidden();
})->group('governance-proposal');

it('hides a reported comment from both the comments endpoint and the visible count', function (): void {
    $comment = CommunityPostComment::factory()->for($this->post, 'post')->create();
    $reportId = $this->postJson(safeguardingReportUrl($this->post), [
        'reason' => 'This comment targets another member.', 'comment_id' => $comment->id,
    ])->assertCreated()->json('report_id');
    $this->actingAs($this->staff)->postJson('/staff/community/reports/'.$reportId.'/resolve', [
        'decision' => 'hide', 'note' => 'Personal attack confirmed.',
    ])->assertSuccessful();

    $this->assertModelExists($comment);
    expect($comment->fresh()->getAttribute('hidden_at'))->not->toBeNull();
    $this->actingAs($this->member)->postJson(route('member.community.posts.comments.index', $this->post))
        ->assertSuccessful()->assertJsonCount(0, 'data');
    $this->postJson('/member/community/feed', [])->assertSuccessful()->assertJsonPath('data.0.comments_count', 0);
})->group('governance-proposal');

it('dismisses a report without hiding content and prevents rewriting the decision', function (): void {
    $id = $this->postJson(safeguardingReportUrl($this->post), ['reason' => 'Please review this post.'])
        ->assertCreated()->json('report_id');
    $url = '/staff/community/reports/'.$id.'/resolve';
    $this->actingAs($this->staff)->postJson($url, ['decision' => 'dismiss', 'note' => 'No rule violation found.'])
        ->assertSuccessful();
    $this->postJson($url, ['decision' => 'hide', 'note' => 'Changing the original decision.'])->assertConflict();
    expect($this->post->fresh()->status)->toBe(CommunityPostStatus::Published);
    $this->assertDatabaseHas('community_reports', ['id' => $id, 'decision' => 'dismiss']);
})->group('governance-proposal');

it('requires authentication for reporting and moderation', function (): void {
    $this->app['auth']->forgetGuards();
    $this->postJson(safeguardingReportUrl($this->post), ['reason' => 'Please review this post.'])
        ->assertUnauthorized();
    $this->getJson('/staff/community/reports')->assertUnauthorized();
})->group('governance-proposal');

it('does not accept a forged report status or moderation identity from a member', function (): void {
    $this->postJson(safeguardingReportUrl($this->post), [
        'reason' => 'Please review this post.', 'status' => 'resolved',
        'decision' => 'dismiss', 'reviewed_by_user_id' => $this->staff->id,
    ])->assertCreated();

    $this->assertDatabaseHas('community_reports', [
        'reporter_user_id' => $this->member->id, 'status' => 'open',
        'decision' => null, 'reviewed_by_user_id' => null, 'reviewed_at' => null,
    ]);
})->group('governance-proposal');

it('treats a post report and a comment report as distinct targets', function (): void {
    $comment = CommunityPostComment::factory()->for($this->post, 'post')->create();
    $this->postJson(safeguardingReportUrl($this->post), ['reason' => 'Review the post content.'])->assertCreated();
    $this->postJson(safeguardingReportUrl($this->post), [
        'reason' => 'Review the comment content.', 'comment_id' => $comment->id,
    ])->assertCreated();
    $this->assertDatabaseCount('community_reports', 2);
})->group('governance-proposal');

it('does not accept reports for an already hidden post', function (): void {
    $this->post->update(['status' => CommunityPostStatus::Hidden]);
    $this->postJson(safeguardingReportUrl($this->post), ['reason' => 'Please review this post.'])
        ->assertForbidden();
    $this->assertDatabaseCount('community_reports', 0);
})->group('governance-proposal');

it('does not accept reports for an already hidden comment', function (): void {
    $visibleComment = CommunityPostComment::factory()->for($this->post, 'post')->create();
    $this->postJson(safeguardingReportUrl($this->post), [
        'reason' => 'Please review this visible comment.', 'comment_id' => $visibleComment->id,
    ])->assertCreated();

    $comment = CommunityPostComment::factory()->for($this->post, 'post')->create();
    $comment->forceFill(['hidden_at' => now()])->save();
    $this->postJson(safeguardingReportUrl($this->post), [
        'reason' => 'Please review this comment.', 'comment_id' => $comment->id,
    ])->assertNotFound();
})->group('governance-proposal');

it('shows an Inertia moderation page and the navigation permission to moderators', function (): void {
    $this->actingAs($this->staff)->get('/staff/community/reports')->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Staff/Community/Reports')
            ->where('auth.can.moderateCommunity', true)
            ->has('reports.data'));
})->group('governance-proposal');

it('paginates the private queue and includes the reported text and reporter name', function (): void {
    DB::table('community_reports')->insert(collect(range(1, 21))->map(fn (int $index): array => [
        'community_post_id' => $this->post->id,
        'reporter_user_id' => $index === 21 ? $this->member->id : null,
        'target_key' => 'post:'.$this->post->id, 'reason' => 'Review request '.$index,
        'status' => 'open', 'created_at' => now(), 'updated_at' => now(),
    ])->all());

    $this->actingAs($this->staff)->getJson('/staff/community/reports')
        ->assertSuccessful()->assertJsonCount(20, 'data')
        ->assertJsonPath('total', 21)->assertJsonPath('data.0.post.body', $this->post->body)
        ->assertJsonPath('data.0.reporter.name', $this->member->name)
        ->assertJsonMissingPath('data.0.reporter.email');
    $this->getJson('/staff/community/reports?page=2')->assertSuccessful()->assertJsonCount(1, 'data');
})->group('governance-proposal');

it('denies report viewers who lack community moderation permission', function (): void {
    $viewer = User::factory()->create();
    $viewer->givePermissionTo(['workspace.access', 'reports.view']);
    $this->actingAs($viewer)->getJson('/staff/community/reports')->assertForbidden();
})->group('governance-proposal');

it('validates review decisions and records the real moderator and review time', function (): void {
    $id = $this->postJson(safeguardingReportUrl($this->post), ['reason' => 'Please review this post.'])
        ->assertCreated()->json('report_id');
    $url = '/staff/community/reports/'.$id.'/resolve';
    $this->actingAs($this->staff)->postJson($url, ['decision' => 'delete', 'note' => 'Not an allowed decision.'])
        ->assertUnprocessable()->assertJsonValidationErrors('decision');
    $this->postJson($url, [
        'decision' => 'dismiss', 'note' => 'No rule violation found.',
        'reviewed_by_user_id' => $this->member->id,
    ])->assertSuccessful();

    $report = DB::table('community_reports')->find($id);
    expect((int) $report->reviewed_by_user_id)->toBe($this->staff->id)
        ->and($report->reviewed_at)->not->toBeNull();
    $this->getJson('/staff/community/reports')->assertSuccessful()->assertJsonCount(0, 'data');
})->group('governance-proposal');

it('limits report submissions to five per minute', function (): void {
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->postJson(safeguardingReportUrl($this->post), ['reason' => 'Please review this post.'])
            ->assertSuccessful();
    }

    $this->postJson(safeguardingReportUrl($this->post), ['reason' => 'Please review this post.'])
        ->assertTooManyRequests();
    $this->assertDatabaseCount('community_reports', 1);
})->group('governance-proposal');
