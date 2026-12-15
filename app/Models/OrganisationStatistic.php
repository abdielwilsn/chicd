<?php

namespace App\Models;

use App\Enums\StatisticSource;
use Carbon\CarbonImmutable;
use Database\Factories\OrganisationStatisticFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Number;

/**
 * A figure in the home page's "at a glance" strip, such as "5 areas". It is
 * either entered by an administrator or counted from website records.
 *
 * @property int $id
 * @property string|null $value
 * @property StatisticSource|null $source
 * @property string|null $unit
 * @property string $label
 * @property int $sort_order
 * @property bool $is_visible
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['value', 'source', 'unit', 'label', 'sort_order', 'is_visible'])]
class OrganisationStatistic extends Model
{
    /** @use HasFactory<OrganisationStatisticFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => StatisticSource::class,
            'sort_order' => 'integer',
            'is_visible' => 'boolean',
        ];
    }

    /**
     * Page order: the admin's chosen order, then the order added.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Figures shown on the home page.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->where('is_visible', true);
    }

    /**
     * Whether visitors see the figure. Like other website content, a figure
     * that is live can only be changed by administrators who can publish.
     */
    public function isPublished(): bool
    {
        return $this->is_visible;
    }

    /**
     * The figure shown: the current count for a counted figure, otherwise
     * the figure entered.
     */
    public function displayValue(): string
    {
        return $this->source ? Number::format($this->source->count()) : (string) $this->value;
    }

    /**
     * The figure as the home page shows it.
     *
     * @return array{id: int, value: string, unit: string|null, label: string}
     */
    public function toDisplay(): array
    {
        return [
            'id' => $this->id,
            'value' => $this->displayValue(),
            'unit' => $this->unit,
            'label' => $this->label,
        ];
    }

    /**
     * The figure as the admin page shows it, with how it is set.
     *
     * @return array{id: int, value: string, unit: string|null, label: string, entered_value: string|null, source: string|null, source_label: string|null, sort_order: int, is_visible: bool}
     */
    public function toAdminDisplay(): array
    {
        return [
            ...$this->toDisplay(),
            'entered_value' => $this->value,
            'source' => $this->source?->value,
            'source_label' => $this->source?->label(),
            'sort_order' => $this->sort_order,
            'is_visible' => $this->is_visible,
        ];
    }
}
