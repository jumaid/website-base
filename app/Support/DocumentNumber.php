<?php

namespace App\Support;

use App\Models\NumberingSequence;
use Illuminate\Support\Facades\DB;

/**
 * Next number of a row-locked numbering sequence (e.g. `marketing_campaign` → CMP-000123). The
 * sequence row is created with the given prefix and padding the first time it is used and can be edited afterwards.
 */
class DocumentNumber
{
    public static function next(string $entityType, string $defaultPrefix, int $defaultPadding = 6, string $separator = '-'): string
    {
        return DB::transaction(function () use ($entityType, $defaultPrefix, $defaultPadding, $separator): string {
            /** @var NumberingSequence $sequence */
            $sequence = NumberingSequence::query()
                ->lockForUpdate()
                ->firstOrCreate(
                    ['entity_type' => $entityType],
                    ['prefix' => $defaultPrefix, 'next_number' => 1, 'padding' => $defaultPadding],
                );

            $nextNumber = (int) $sequence->next_number;

            $sequence->update(['next_number' => $nextNumber + 1]);

            return sprintf(
                '%s%s%s',
                $sequence->prefix,
                $separator,
                str_pad((string) $nextNumber, max((int) $sequence->padding, 1), '0', STR_PAD_LEFT),
            );
        });
    }
}
