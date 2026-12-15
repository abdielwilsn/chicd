<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A kind of deduction from pay. PAYE, pension, NHF and health insurance are
 * statutory: they come with the system, must be set up for every staff
 * member (as an amount or Not applicable) before their pay is approved, and
 * cannot be removed. Payroll administrators add the other kinds, which are
 * Not applicable for anyone they are not set up for.
 *
 * @property int $id
 * @property string $name
 * @property string|null $code Set for the statutory kinds
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'sort_order'])]
class DeductionType extends Model
{
    /**
     * Whether the deduction is one of the statutory kinds.
     */
    public function isStatutory(): bool
    {
        return $this->code !== null;
    }

    /**
     * Payslip order: statutory kinds first, then the order added.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Each staff member's setup for this kind.
     *
     * @return HasMany<StaffDeduction, $this>
     */
    public function staffDeductions(): HasMany
    {
        return $this->hasMany(StaffDeduction::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }
}
