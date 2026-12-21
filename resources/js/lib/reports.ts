/**
 * Shared types and helpers of the financial report pages (FIN-014 → FIN-016).
 */

export type ReportExportFormat = 'csv' | 'xlsx' | 'pdf';

export const reportExportFormats: {
    value: ReportExportFormat;
    label: string;
}[] = [
    { value: 'csv', label: 'CSV' },
    { value: 'xlsx', label: 'Excel (XLSX)' },
    { value: 'pdf', label: 'PDF' },
];

export type ReportPreset = {
    key: string;
    label: string;
    from: string;
    to: string;
};

export type ReportPeriodValue = {
    from: string;
    to: string;
    label: string;
};

export type ReportFilters = {
    from: string;
    to: string;
    columns: string;
    account_id: number | null;
    dimension: string;
    include_zero: boolean;
};

export type StatementColumn = {
    key: string;
    label: string;
    from: string | null;
    to: string | null;
};

export type StatementRow = {
    key: string;
    label: string;
    type: 'heading' | 'line' | 'total' | 'account';
    indent: number;
    bold: boolean;
    amounts: Record<string, string>;
    account_id: number | null;
    drilldown: { account_id: number; from: string; to: string } | null;
};

export const statementColumnModes = [
    { value: 'single', label: 'Selected period' },
    { value: 'previous_period', label: 'Compare with previous period' },
    { value: 'previous_year', label: 'Compare with same period last year' },
    { value: 'monthly', label: 'Monthly columns' },
    { value: 'quarterly', label: 'Quarterly columns' },
];

/**
 * Query values of a report filter object without empty entries.
 */
export const reportQuery = (
    values: Record<string, string | number | boolean | null | undefined>,
): Record<string, string | number> =>
    Object.fromEntries(
        Object.entries(values)
            .filter(
                ([, value]) =>
                    value !== null &&
                    value !== undefined &&
                    value !== '' &&
                    value !== false,
            )
            .map(([key, value]) => [
                key,
                typeof value === 'boolean' ? 1 : value,
            ]),
    ) as Record<string, string | number>;

/**
 * Tailwind classes of a negative amount.
 */
export const amountClass = (value: string | null | undefined): string =>
    value !== null && value !== undefined && Number(value) < 0
        ? 'text-destructive'
        : '';
