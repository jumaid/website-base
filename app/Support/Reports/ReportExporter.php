<?php

namespace App\Support\Reports;

use App\Http\Requests\Management\ReportFilterRequest;
use App\Models\BusinessSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Downloads a {@see ReportTable} as CSV, XLSX or PDF (FIN-016, RPT-006). Reports reach it through their own routes
 * with `?format=csv|xlsx|pdf`, authorised by `finance.export` in {@see ReportFilterRequest}.
 */
class ReportExporter
{
    public const array FORMATS = ['csv', 'xlsx', 'pdf'];

    public function __construct(private readonly XlsxWriter $xlsx) {}

    public function download(ReportTable $table, string $format): Response
    {
        $filename = $this->filename($table, $format);

        return match ($format) {
            'xlsx' => $this->xlsxResponse($table, $filename),
            'pdf' => $this->pdfResponse($table, $filename),
            default => $this->csvResponse($table, $filename),
        };
    }

    public function filename(ReportTable $table, string $format): string
    {
        $base = Str::slug(trim($table->title.' '.$table->subtitle)) ?: 'report';

        return Str::limit($base, 120, '').'.'.$format;
    }

    private function csvResponse(ReportTable $table, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($table): void {
            $handle = fopen('php://output', 'wb');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [$table->title], escape: '');

            if ($table->subtitle !== '') {
                fputcsv($handle, [$table->subtitle], escape: '');
            }

            foreach ($table->details as $detail) {
                fputcsv($handle, [$detail['label'], $detail['value']], escape: '');
            }

            fputcsv($handle, [], escape: '');
            fputcsv($handle, array_map(fn (array $column): string => $column['label'], $table->columns), escape: '');

            foreach ($table->rows as $row) {
                $cells = [];

                foreach ($table->columns as $index => $column) {
                    $value = $row['cells'][$column['key']] ?? null;

                    if (in_array($column['type'], ['money', 'number', 'percent'], true) && is_numeric($value)) {
                        $cells[] = number_format((float) $value, 2, '.', '');
                    } else {
                        $cells[] = ($index === 0 && $row['indent'] > 0 ? str_repeat('  ', $row['indent']) : '').$this->safeText($value);
                    }
                }

                fputcsv($handle, $cells, escape: '');
            }

            if ($table->notes !== []) {
                fputcsv($handle, [], escape: '');

                foreach ($table->notes as $note) {
                    fputcsv($handle, [$note], escape: '');
                }
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function xlsxResponse(ReportTable $table, string $filename): BinaryFileResponse
    {
        return response()
            ->download($this->xlsx->write($table), $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend();
    }

    private function pdfResponse(ReportTable $table, string $filename): Response
    {
        $business = BusinessSetting::current();

        return Pdf::loadView('pdf.report-table', [
            'table' => $table,
            'business' => $business,
            'generatedAt' => now()->format('j M Y H:i'),
        ])->setPaper('a4', count($table->columns) > 5 ? 'landscape' : 'portrait')->download($filename);
    }

    /**
     * Text cell with spreadsheet formula injection neutralised.
     */
    private function safeText(mixed $value): string
    {
        $text = (string) ($value ?? '');

        return $text !== '' && in_array($text[0], ['=', '+', '-', '@'], true) && ! is_numeric($text) ? "'".$text : $text;
    }
}
