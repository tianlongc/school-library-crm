<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Loan\Actions\UpdateCirculationSettingsAction;
use App\Domain\Loan\Models\CirculationSetting;
use App\Http\Controllers\Controller;
use App\Http\Requests\Loan\UpdateCirculationSettingsRequest;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class CirculationSettingsController extends Controller
{
    public function index(): Response
    {
        $settings = CirculationSetting::current();

        return Inertia::render('Admin/Circulation/Settings', [
            'settings' => [...$settings->values(), 'version' => $settings->version],
            'history' => $settings->changes()->with('changedBy:id,name')->latest('id')->paginate(10),
        ]);
    }

    public function update(UpdateCirculationSettingsRequest $request, UpdateCirculationSettingsAction $action): JsonResponse
    {
        $settings = $action->execute(
            values: $request->safe()->only(CirculationSetting::FIELDS),
            changedBy: $request->user(),
            expectedVersion: (int) $request->validated('expected_version'),
        );

        return response()->json([
            'message' => 'Circulation rules saved. Existing due dates are unchanged.',
            'settings' => [...$settings->values(), 'version' => $settings->version],
            'history' => $settings->changes()->with('changedBy:id,name')->latest('id')->paginate(10, page: 1),
        ]);
    }

    public function history(): JsonResponse
    {
        return response()->json(
            CirculationSetting::current()->changes()->with('changedBy:id,name')->latest('id')->paginate(10),
        );
    }
}
