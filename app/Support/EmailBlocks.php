<?php

namespace App\Support;

/**
 * Email-safe HTML fragments (inline styles, tables) for the block placeholders of transactional email templates:
 * buttons, the order items table and the bank account list. Every value is escaped here.
 */
class EmailBlocks
{
    /**
     * Plain text written by staff as escaped paragraphs: blank lines start a new paragraph, single newlines break.
     */
    public static function paragraphs(string $text): string
    {
        $blocks = preg_split('/\R\s*\R/', trim($text)) ?: [];

        return collect($blocks)
            ->filter(fn (string $block): bool => trim($block) !== '')
            ->map(fn (string $block): string => '<p>'.nl2br(e(trim($block)), false).'</p>')
            ->implode('');
    }

    public static function button(string $url, string $label): string
    {
        return '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:16px 0;"><tr><td style="border-radius:6px;background:#18181b;">'
            .'<a href="'.e($url).'" style="display:inline-block;padding:10px 18px;color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;">'.e($label).'</a>'
            .'</td></tr></table>';
    }

    /**
     * @param  list<array{description: string, quantity: string, total: string}>  $lines
     * @param  list<array{label: string, value: string}>  $totals
     */
    public static function itemsTable(array $lines, array $totals): string
    {
        $cell = 'padding:8px 0;border-bottom:1px solid #e4e4e7;font-size:14px;';
        $rows = collect($lines)->map(fn (array $line): string => '<tr>'
            .'<td style="'.$cell.'">'.e($line['description']).' <span style="color:#71717a;">× '.e($line['quantity']).'</span></td>'
            .'<td style="'.$cell.'text-align:end;white-space:nowrap;">'.e($line['total']).'</td>'
            .'</tr>')->implode('');

        $totalRows = collect($totals)->map(fn (array $total, int $index): string => '<tr>'
            .'<td style="padding:4px 0;font-size:14px;'.($index === count($totals) - 1 ? 'font-weight:600;' : 'color:#52525b;').'">'.e($total['label']).'</td>'
            .'<td style="padding:4px 0;font-size:14px;text-align:end;white-space:nowrap;'.($index === count($totals) - 1 ? 'font-weight:600;' : '').'">'.e($total['value']).'</td>'
            .'</tr>')->implode('');

        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:16px 0;border-collapse:collapse;">'
            .$rows.$totalRows.'</table>';
    }

    /**
     * @param  iterable<array{bank_name: string|null, account_name: string|null, account_number: string|null, currency_code: string}>  $accounts
     */
    public static function bankAccounts(iterable $accounts): string
    {
        $items = collect($accounts)->map(fn (array $account): string => '<div style="margin:0 0 8px;padding:12px;border:1px solid #e4e4e7;border-radius:6px;font-size:14px;line-height:1.5;">'
            .'<strong>'.e($account['bank_name'] ?? '').'</strong> <span style="color:#71717a;">('.e($account['currency_code']).')</span><br>'
            .e($account['account_name'] ?? '').'<br>'
            .'<span style="font-family:monospace;font-size:15px;">'.e($account['account_number'] ?? '').'</span>'
            .'</div>');

        return $items->isEmpty() ? '' : '<div style="margin:16px 0;">'.$items->implode('').'</div>';
    }
}
