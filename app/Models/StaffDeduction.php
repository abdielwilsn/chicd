<?php

namespace App\Models;

use App\Concerns\EncryptsAmounts;
use App\Enums\DeductionMethod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * How one deduction applies to one staff member: a percentage of their
 * monthly salary, a fixed monthly amount (kobo, encrypted at rest), or Not
 * applicable.
 *
 * @property int $id
 * @property int $user_id
 * @property int $deduction_type_id
 * @property DeductionMethod $method
 * @property string|null $rate Percent, such as "7.500"
 * @property int|null $amount Kobo, encrypted at rest
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read DeductionType $deductionType
 */
#[Fillable(['deduction_type_id', 'method', 'rate', 'amount'])]
class StaffDeduction extends Model
{
    use EncryptsAmounts;

    /**
     * The amount deducted from a monthly salary, in kobo.
     */
    public function amountFor(int $salary): int
    {
        return match ($this->method) {
            DeductionMethod::NotApplicable => 0,
            DeductionMethod::Percentage => (int) round($salary * (float) $this->rate / 100),
            DeductionMethod::Fixed => $this->amount ?? 0,
        };
    }

    /**
     * The staff member.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The kind of deduction.
     *
     * @return BelongsTo<DeductionType, $this>
     */
    public function deductionType(): BelongsTo
    {
        return $this->belongsTo(DeductionType::class);
    }

    /**
     * The fixed monthly amount in kobo.
     *
     * @return Attribute<int|null, int|null>
     */
    protected function amount(): Attribute
    {
        return self::encryptedAmount();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'method' => DeductionMethod::class,
            'rate' => 'decimal:3',
        ];
    }
}
