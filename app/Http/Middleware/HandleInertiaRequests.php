<?php

namespace App\Http\Middleware;

use App\Domain\Loan\Models\Loan;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user,
                'can' => [
                    'viewAdminDashboard' => $user?->can('admin.dashboard.view') ?? false,
                    'accessStaffWorkspace' => $user?->can('workspace.access') ?? false,
                    'viewMemberDashboard' => $user?->can('member.dashboard.view') ?? false,
                    'viewCms' => $user?->can('cms.view') ?? false,
                    'manageCirculationSettings' => $user?->can('circulation.settings.update') ?? false,
                    'borrowBooks' => $user?->can('borrow', Loan::class) ?? false,
                    'viewMembers' => $user?->can('members.view') ?? false,
                    'viewLoans' => $user?->can('loans.view') ?? false,
                    'issueLoans' => $user?->can('loans.issue') ?? false,
                    'returnLoans' => $user?->can('loans.return') ?? false,
                    'renewLoans' => $user?->can('loans.renew') ?? false,
                    'sendOverdueReminders' => $user?->can('loans.send-reminders') ?? false,
                    'viewReports' => $user?->can('reports.view') ?? false,
                    'moderateCommunity' => $user?->can('community.posts.moderate') ?? false,
                    'exportReports' => $user?->can('reports.export') ?? false,
                ],
            ],
        ];
    }
}
