<?php

namespace App\Http\Requests\Admin;

use App\Actions\Timesheets\BuildAttendanceReport;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * The period of a custom attendance report. Without dates it covers the
 * current month so far.
 */
class AttendanceReportRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'staff' => ['nullable', 'integer'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /**
     * Keep the period in order, in the past, and no longer than a year.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                [$from, $to] = $this->period();
                $today = now(config('chicd.timezone'))->startOfDay();

                if ($to->lessThan($from)) {
                    $validator->errors()->add('to', 'The end date must be on or after the start date.');
                } elseif ($from->greaterThan($today)) {
                    $validator->errors()->add('from', 'The start date cannot be in the future.');
                } elseif ($from->diffInDays($to) + 1 > BuildAttendanceReport::MaxDays) {
                    $validator->errors()->add('to', 'A report can cover at most a year. Choose a shorter period.');
                }
            },
        ];
    }

    /**
     * The first and last days of the period, in organisation time. The last
     * day is never later than today.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function period(): array
    {
        $timezone = config('chicd.timezone');
        $today = now($timezone)->startOfDay();

        $from = $this->filled('from') ? CarbonImmutable::createFromFormat('!Y-m-d', $this->string('from')->toString(), $timezone) : $today->startOfMonth();
        $to = $this->filled('to') ? CarbonImmutable::createFromFormat('!Y-m-d', $this->string('to')->toString(), $timezone) : $today;

        return [$from, $to->greaterThan($today) ? $today : $to];
    }
}
