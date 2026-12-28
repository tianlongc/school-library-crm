<?php

namespace App\Domain\Loan\Models;

use Database\Factories\CirculationSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['key', 'loan_period_days', 'renewal_period_days', 'max_renewals', 'max_outstanding_loans'])]
#[UseFactory(CirculationSettingFactory::class)]
class CirculationSetting extends Model
{
    use HasFactory;

    public const array FIELDS = ['loan_period_days', 'renewal_period_days', 'max_renewals', 'max_outstanding_loans'];

    protected $attributes = [
        'loan_period_days' => 14,
        'renewal_period_days' => 14,
        'max_renewals' => 1,
        'max_outstanding_loans' => 3,
        'version' => 0,
    ];

    protected function casts(): array
    {
        return [
            'loan_period_days' => 'integer',
            'renewal_period_days' => 'integer',
            'max_renewals' => 'integer',
            'max_outstanding_loans' => 'integer',
            'version' => 'integer',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate(['key' => 'school']);
    }

    /** @return array{loan_period_days: int, renewal_period_days: int, max_renewals: int, max_outstanding_loans: int|null} */
    public function values(): array
    {
        return $this->only(self::FIELDS);
    }

    public function changes(): HasMany
    {
        return $this->hasMany(CirculationSettingChange::class);
    }
}
