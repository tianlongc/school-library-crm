<?php

namespace App\Domain\Loan\Actions;

use App\Domain\Loan\Models\CirculationSetting;
use App\Domain\User\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateCirculationSettingsAction
{
    /** @param array{loan_period_days: int, renewal_period_days: int, max_renewals: int, max_outstanding_loans: int|null} $values */
    public function execute(array $values, User $changedBy, int $expectedVersion): CirculationSetting
    {
        $settings = CirculationSetting::current();

        return DB::transaction(function () use ($settings, $values, $changedBy, $expectedVersion): CirculationSetting {
            $locked = CirculationSetting::query()->lockForUpdate()->findOrFail($settings->id);
            abort_unless($locked->version === $expectedVersion, 409, 'These rules changed in another session. Reload before saving.');
            $oldValues = $locked->values();
            $locked->fill($values);

            if (! $locked->isDirty(CirculationSetting::FIELDS)) {
                return $locked;
            }

            $locked->forceFill(['version' => $locked->version + 1])->saveOrFail();
            $locked->changes()->create([
                'old_values' => $oldValues,
                'new_values' => $locked->values(),
                'version' => $locked->version,
                'changed_by_user_id' => $changedBy->id,
            ]);

            return $locked;
        });
    }
}
