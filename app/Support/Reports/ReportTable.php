<?php

namespace App\Support\Reports;

/**
 * A report flattened for export (FIN-016, RPT-006): title, details, typed columns and styled rows. Every report builds
 * one and {@see ReportExporter} renders it as CSV, XLSX or PDF.
 *
 * @phpstan-type TableColumn array{key: string, label: string, type: string}
 * @phpstan-type TableRow array{cells: array<string, string|int|float|null>, style: string, indent: int}
 */
final class ReportTable
{
    /** @var list<TableColumn> */
    public array $columns = [];

    /** @var list<TableRow> */
    public array $rows = [];

    /** @var list<array{label: string, value: string}> */
    public array $details = [];

    /** @var list<string> */
    public array $notes = [];

    public function __construct(public string $title, public string $subtitle = '') {}

    /**
     * @param  string  $type  text, money, number, date or percent
     */
    public function addColumn(string $key, string $label, string $type = 'text'): self
    {
        $this->columns[] = ['key' => $key, 'label' => $label, 'type' => $type];

        return $this;
    }

    /**
     * @param  array<string, string|int|float|null>  $cells
     * @param  string  $style  normal, heading or total
     */
    public function addRow(array $cells, string $style = 'normal', int $indent = 0): self
    {
        $this->rows[] = ['cells' => $cells, 'style' => $style, 'indent' => $indent];

        return $this;
    }

    public function addDetail(string $label, string $value): self
    {
        $this->details[] = ['label' => $label, 'value' => $value];

        return $this;
    }

    public function addNote(string $note): self
    {
        $this->notes[] = $note;

        return $this;
    }

    /**
     * A cell as display text: money and numbers to two decimals, blanks for empty values.
     *
     * @param  TableRow  $row
     * @param  TableColumn  $column
     */
    public function formatted(array $row, array $column): string
    {
        $value = $row['cells'][$column['key']] ?? null;

        if ($value === null || $value === '') {
            return '';
        }

        return match ($column['type']) {
            'money', 'number' => number_format((float) $value, 2),
            'percent' => number_format((float) $value, 2).'%',
            default => (string) $value,
        };
    }
}
