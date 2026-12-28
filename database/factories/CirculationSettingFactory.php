<?php

namespace Database\Factories;

use App\Domain\Loan\Models\CirculationSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CirculationSetting> */
class CirculationSettingFactory extends Factory
{
    protected $model = CirculationSetting::class;

    public function definition(): array
    {
        return [
            'key' => 'school',
            'loan_period_days' => 14,
            'renewal_period_days' => 14,
            'max_renewals' => 1,
            'max_outstanding_loans' => 3,
        ];
    }
}
