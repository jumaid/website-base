<?php

namespace App\Http\Requests\Management;

use App\Support\Reports\ReportExporter;
use App\Support\Reports\ReportPeriod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Date range and export format for reports. Viewing needs `<module>.view`; downloading (`format`) also needs
 * `<module>.export` (RPT-006). Extend it to use another module's permissions.
 */
class ReportFilterRequest extends FormRequest
{
    /** Permission module the report belongs to (`<module>.view`, `<module>.export`). */
    protected string $module = 'reporting';

    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null || ! $user->can($this->module.'.view')) {
            return false;
        }

        return $this->exportFormat() === null || $user->can($this->module.'.export');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'format' => ['nullable', Rule::in(ReportExporter::FORMATS)],
        ];
    }

    public function period(): ReportPeriod
    {
        return ReportPeriod::fromInput($this->validated('from'), $this->validated('to'));
    }

    public function exportFormat(): ?string
    {
        $format = $this->query('format');

        return is_string($format) && in_array($format, ReportExporter::FORMATS, true) ? $format : null;
    }

    /**
     * @return array{from: string, to: string}
     */
    public function filters(): array
    {
        $period = $this->period();

        return [
            'from' => $period->fromDate(),
            'to' => $period->toDate(),
        ];
    }
}
