<?php

namespace App\Http\Controllers\Staff;

use App\Domain\Loan\Models\Loan;
use App\Domain\Loan\Queries\StaffDashboardQuery;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StaffDashboardController extends Controller
{
    public function __invoke(StaffDashboardQuery $dashboardQuery): Response
    {
        Gate::authorize('viewAny', Loan::class);

        return Inertia::render('Staff/Dashboard', $dashboardQuery->get());
    }
}
