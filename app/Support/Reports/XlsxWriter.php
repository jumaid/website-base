<?php

namespace App\Support\Reports;

use RuntimeException;
use ZipArchive;

/**
 * Minimal Office Open XML workbook writer for {@see ReportTable} exports: one sheet, inline strings, numeric money cells
 * with a two-decimal format, bold heading and total rows. Avoids a spreadsheet dependency for plain report output.
 */
final class XlsxWriter
{
    private const int STYLE_DEFAULT = 0;

    private const int STYLE_BOLD = 1;

    private const int STYLE_MONEY = 2;

    private const int STYLE_MONEY_BOLD = 3;

    private const int STYLE_TITLE = 4;

    /**
     * Writes the workbook to a temporary file and returns its path.
     */
    public function write(ReportTable $table): string
    {
        $path = tempnam(sys_get_temp_dir(), 'report-xlsx-');

        if ($path === false) {
            throw new RuntimeException('Unable to create a temporary file for the export.');
        }

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create the XLSX archive.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypes());
        $zip->addFromString('_rels/.rels', $this->rootRelationships());
        $zip->addFromString('xl/workbook.xml', $this->workbook($table->title));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelationships());
        $zip->addFromString('xl/styles.xml', $this->styles());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheet($table));
        $zip->close();

        return $path;
    }

    private function sheet(ReportTable $table): string
    {
        $rows = [];
        $rowNumber = 0;

        $append = function (array $cells) use (&$rows, &$rowNumber): void {
            $rowNumber++;
            $xml = '';

            foreach (array_values($cells) as $index => [$value, $style, $numeric]) {
                $reference = $this->columnLetter($index).$rowNumber;

                if ($value === null || $value === '') {
                    continue;
                }

                $xml .= $numeric
                    ? sprintf('<c r="%s" s="%d"><v>%s</v></c>', $reference, $style, (string) round((float) $value, 4))
                    : sprintf('<c r="%s" s="%d" t="inlineStr"><is><t xml:space="preserve">%s</t></is></c>', $reference, $style, $this->escape((string) $value));
            }

            $rows[] = sprintf('<row r="%d">%s</row>', $rowNumber, $xml);
        };

        $append([[$table->title, self::STYLE_TITLE, false]]);

        if ($table->subtitle !== '') {
            $append([[$table->subtitle, self::STYLE_DEFAULT, false]]);
        }

        foreach ($table->details as $detail) {
            $append([[$detail['label'], self::STYLE_BOLD, false], [$detail['value'], self::STYLE_DEFAULT, false]]);
        }

        $append([]);
        $append(array_map(fn (array $column): array => [$column['label'], self::STYLE_BOLD, false], $table->columns));

        foreach ($table->rows as $row) {
            $bold = $row['style'] !== 'normal';
            $cells = [];

            foreach ($table->columns as $index => $column) {
                $value = $row['cells'][$column['key']] ?? null;
                $numeric = in_array($column['type'], ['money', 'number', 'percent'], true) && is_numeric($value);

                if ($index === 0 && ! $numeric && $value !== null && $row['indent'] > 0) {
                    $value = str_repeat('    ', $row['indent']).$value;
                }

                $cells[] = [
                    $value,
                    $numeric ? ($bold ? self::STYLE_MONEY_BOLD : self::STYLE_MONEY) : ($bold ? self::STYLE_BOLD : self::STYLE_DEFAULT),
                    $numeric,
                ];
            }

            $append($cells);
        }

        if ($table->notes !== []) {
            $append([]);

            foreach ($table->notes as $note) {
                $append([[$note, self::STYLE_DEFAULT, false]]);
            }
        }

        $widths = '';

        foreach ($table->columns as $index => $column) {
            $width = $index === 0 ? 48 : ($column['type'] === 'text' ? 28 : 16);
            $widths .= sprintf('<col min="%1$d" max="%1$d" width="%2$d" customWidth="1"/>', $index + 1, $width);
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .($widths !== '' ? '<cols>'.$widths.'</cols>' : '')
            .'<sheetData>'.implode('', $rows).'</sheetData>'
            .'</worksheet>';
    }

    private function columnLetter(int $index): string
    {
        $letters = '';
        $index++;

        while ($index > 0) {
            $remainder = ($index - 1) % 26;
            $letters = chr(65 + $remainder).$letters;
            $index = intdiv($index - 1, 26);
        }

        return $letters;
    }

    private function escape(string $value): string
    {
        $clean = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $value) ?? '';

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private function rootRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbook(string $title): string
    {
        $sheetName = $this->escape(mb_substr(trim(str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $title)), 0, 31) ?: 'Report');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.$sheetName.'" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private function workbookRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00;[Red]-#,##0.00"/></numFmts>'
            .'<fonts count="3"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="14"/><name val="Calibri"/></font></fonts>'
            .'<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="5">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="164" fontId="1" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'</cellXfs>'
            .'</styleSheet>';
    }
}
