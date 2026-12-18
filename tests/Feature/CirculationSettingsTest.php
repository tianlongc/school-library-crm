<?php

use App\Domain\Loan\Models\CirculationSetting;
use App\Domain\Loan\Models\Loan;
use App\Domain\User\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');
    $this->actingAs($this->admin);
});

it('uses index names compatible with the production MySQL identifier limit', function (): void {
    foreach (Schema::getIndexes('circulation_setting_changes') as $index) {
        expect(strlen($index['name']))->toBeLessThanOrEqual(64);
    }
});

/** @return array<string, int|null> */
function circulationSettingsPayload(array $overrides = []): array
{
    return [...[
        'loan_period_days' => 14,
        'renewal_period_days' => 14,
        'max_renewals' => 1,
        'max_outstanding_loans' => 3,
        'expected_version' => 0,
    ], ...$overrides];
}

it('shows the approved defaults and settings navigation permission', function (): void {
    $this->get('/admin/circulation')->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Circulation/Settings')
            ->where('settings.max_outstanding_loans', 3)
            ->where('settings.loan_period_days', 14)
            ->where('settings.renewal_period_days', 14)
            ->where('settings.max_renewals', 1)
            ->where('settings.version', 0)
            ->where('auth.can.manageCirculationSettings', true)
            ->has('history.data', 0));
});

it('records old and new values and the authenticated administrator without changing existing loans', function (): void {
    $loan = Loan::factory()->create();
    $dueAt = $loan->due_at->toISOString();
    $this->postJson('/admin/circulation', circulationSettingsPayload([
        'loan_period_days' => 21, 'renewal_period_days' => 7, 'max_renewals' => 2,
        'max_outstanding_loans' => 5, 'changed_by_user_id' => null,
    ]))->assertSuccessful()->assertJsonPath('settings.version', 1);

    $change = DB::table('circulation_setting_changes')->first();
    expect((int) $change->changed_by_user_id)->toBe($this->admin->id)
        ->and(json_decode($change->old_values, true)['max_outstanding_loans'])->toBe(3)
        ->and(json_decode($change->new_values, true)['max_outstanding_loans'])->toBe(5)
        ->and($loan->fresh()->due_at->toISOString())->toBe($dueAt);
});

it('rejects stale settings updates without overwriting the accepted values or audit history', function (): void {
    $this->postJson('/admin/circulation', circulationSettingsPayload(['loan_period_days' => 21]))->assertSuccessful();
    $this->postJson('/admin/circulation', circulationSettingsPayload(['loan_period_days' => 7]))->assertConflict();
    expect(CirculationSetting::current()->loan_period_days)->toBe(21);
    $this->assertDatabaseCount('circulation_setting_changes', 1);
});

it('does not create history for a save that changes no settings', function (): void {
    $this->postJson('/admin/circulation', circulationSettingsPayload())->assertSuccessful()
        ->assertJsonPath('settings.version', 0);
    $this->assertDatabaseCount('circulation_setting_changes', 0);
});

it('allows an explicitly unlimited borrowing cap and zero renewals', function (): void {
    $this->postJson('/admin/circulation', circulationSettingsPayload([
        'max_outstanding_loans' => null, 'max_renewals' => 0,
    ]))->assertSuccessful()->assertJsonPath('settings.max_outstanding_loans', null)
        ->assertJsonPath('settings.max_renewals', 0);
});

it('validates settings at the request boundary', function (string $field, mixed $value): void {
    $this->postJson('/admin/circulation', circulationSettingsPayload([$field => $value]))
        ->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    'zero loan period' => ['loan_period_days', 0],
    'excessive loan period' => ['loan_period_days', 366],
    'fractional renewal period' => ['renewal_period_days', 1.5],
    'negative renewal limit' => ['max_renewals', -1],
    'excessive renewal limit' => ['max_renewals', 21],
    'zero cap' => ['max_outstanding_loans', 0],
    'text cap' => ['max_outstanding_loans', 'unlimited'],
    'missing version' => ['expected_version', null],
]);

it('denies librarians and members access to settings and their audit history', function (string $role): void {
    $user = User::factory()->create();
    $user->assignRole($role);
    $this->actingAs($user)->get('/admin/circulation')->assertForbidden();
    $this->getJson('/admin/circulation/history')->assertForbidden();
    $this->postJson('/admin/circulation', circulationSettingsPayload())->assertForbidden();
})->with(['librarian', 'member']);

it('requires the dedicated settings permission even with admin dashboard access', function (): void {
    $user = User::factory()->create();
    $user->givePermissionTo('admin.dashboard.view');
    $this->actingAs($user)->postJson('/admin/circulation', circulationSettingsPayload())->assertForbidden();
});

it('requires authentication for settings mutations', function (): void {
    $this->app['auth']->forgetGuards();
    $this->postJson('/admin/circulation', circulationSettingsPayload())->assertUnauthorized();
});

it('paginates change history and exposes only the actor name and identifier', function (): void {
    for ($version = 0; $version < 11; $version++) {
        $this->postJson('/admin/circulation', circulationSettingsPayload([
            'expected_version' => $version, 'loan_period_days' => 15 + $version,
        ]))->assertSuccessful();
    }
    $this->getJson('/admin/circulation/history')->assertSuccessful()
        ->assertJsonCount(10, 'data')->assertJsonPath('total', 11)
        ->assertJsonPath('data.0.changed_by.name', $this->admin->name)
        ->assertJsonMissingPath('data.0.changed_by.email');
    $this->getJson('/admin/circulation/history?page=2')->assertSuccessful()->assertJsonCount(1, 'data');
});
