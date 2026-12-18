<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $memberPermissions = [
            'member.dashboard.view',
            'loans.borrow',
            'loans.return-own',
            'community.posts.create',
            'community.posts.update',
            'community.posts.delete',
            'community.posts.comment',
        ];

        $staffPermissions = [
            'workspace.access',
            'books.view',
            'books.create',
            'books.update',
            'books.delete',
            'categories.view',
            'categories.create',
            'categories.update',
            'categories.delete',
            'members.view',
            'members.suspend',
            'members.deactivate',
            'loans.view',
            'loans.issue',
            'loans.return',
            'loans.renew',
            'loans.send-reminders',
            'community.posts.moderate',
            'reports.view',
            'reports.export',
        ];

        $adminPermissions = [
            'admin.dashboard.view',
            'members.reactivate',
            'users.view',
            'users.roles.update',
            'cms.view',
            'cms.update',
            'cms.publish',
            'circulation.settings.update',
        ];

        foreach ([...$memberPermissions, ...$staffPermissions, ...$adminPermissions] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::findOrCreate('member', 'web')
            ->syncPermissions($memberPermissions);

        Role::findOrCreate('librarian', 'web')
            ->syncPermissions($staffPermissions);

        Role::findOrCreate('admin', 'web')
            ->syncPermissions([...$staffPermissions, ...$adminPermissions]);
    }
}
