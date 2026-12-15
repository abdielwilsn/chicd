<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Enums\StatisticSource;
use App\Models\OrganisationStatistic;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveOrganisationStatisticRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'source' => ['nullable', Rule::enum(StatisticSource::class)],
            'value' => ['required_without:source', 'nullable', 'string', 'max:20'],
            'unit' => ['nullable', 'string', 'max:40'],
            'label' => ['required', 'string', 'max:200'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_visible' => ['boolean'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'value.required_without' => 'Enter the figure, for example 12 or 1,500+.',
            'label.required' => 'Say what the figure counts.',
        ];
    }

    /**
     * Whether the figure is shown on the home page. Only administrators who
     * can publish decide that: for anyone else a new figure stays hidden and
     * an existing one keeps its setting.
     */
    public function isVisible(): bool
    {
        if ($this->user()->hasPermission(Permission::PublishWebsite)) {
            return $this->boolean('is_visible', true);
        }

        $statistic = $this->route('statistic');

        return $statistic instanceof OrganisationStatistic && $statistic->is_visible;
    }

    /**
     * The attributes to save.
     *
     * @return array{value: string|null, source: StatisticSource|null, unit: string|null, label: string, sort_order: int, is_visible: bool}
     */
    public function statistic(): array
    {
        $source = $this->enum('source', StatisticSource::class);

        return [
            'value' => $source === null ? $this->string('value')->squish()->toString() : null,
            'source' => $source,
            'unit' => $this->filled('unit') ? $this->string('unit')->squish()->toString() : null,
            'label' => $this->string('label')->squish()->toString(),
            'sort_order' => $this->integer('sort_order'),
            'is_visible' => $this->isVisible(),
        ];
    }
}
