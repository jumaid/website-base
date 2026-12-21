<?php

namespace App\Support\Reports;

use App\Models\BusinessSetting;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * A reporting date range (inclusive), with the business's financial year (`financial_year_start_month`, January by
 * default) for year-to-date figures and retained earnings, and the column splits statements offer.
 */
final readonly class ReportPeriod
{
    public CarbonImmutable $from;

    public CarbonImmutable $to;

    public function __construct(CarbonInterface|string $from, CarbonInterface|string $to, public string $label = '')
    {
        $this->from = CarbonImmutable::parse($from)->startOfDay();
        $this->to = CarbonImmutable::parse($to)->startOfDay();

        if ($this->from->greaterThan($this->to)) {
            throw new InvalidArgumentException('The report start date must be on or before its end date.');
        }
    }

    /**
     * The period from request values, defaulting to the financial year to date.
     */
    public static function fromInput(?string $from, ?string $to): self
    {
        $end = filled($to) ? CarbonImmutable::parse((string) $to) : CarbonImmutable::today();
        $start = filled($from) ? CarbonImmutable::parse((string) $from) : self::financialYearStart($end);

        return $start->greaterThan($end) ? new self($end, $end) : new self($start, $end);
    }

    public static function financialYearStartMonth(): int
    {
        $month = (int) (BusinessSetting::current()->financial_year_start_month ?? 1);

        return $month >= 1 && $month <= 12 ? $month : 1;
    }

    /**
     * First day of the financial year the date falls in.
     */
    public static function financialYearStart(CarbonInterface $date): CarbonImmutable
    {
        $month = self::financialYearStartMonth();
        $date = CarbonImmutable::parse($date);
        $start = $date->setDate($date->year, $month, 1)->startOfDay();

        return $start->greaterThan($date) ? $start->subYear() : $start;
    }

    public function fromDate(): string
    {
        return $this->from->toDateString();
    }

    public function toDate(): string
    {
        return $this->to->toDateString();
    }

    /**
     * The day before the period starts (closing date of the prior period).
     */
    public function dayBefore(): string
    {
        return $this->from->subDay()->toDateString();
    }

    public function displayLabel(): string
    {
        if ($this->label !== '') {
            return $this->label;
        }

        return $this->from->equalTo($this->to)
            ? $this->from->format('j M Y')
            : $this->from->format('j M Y').' – '.$this->to->format('j M Y');
    }

    /**
     * The period of equal length ending the day before this one starts.
     */
    public function previous(): self
    {
        if ($this->isWholeMonths()) {
            $months = $this->monthSpan();
            $start = $this->from->subMonthsNoOverflow($months);

            return new self($start, $this->from->subDay());
        }

        $days = (int) $this->from->diffInDays($this->to) + 1;

        return new self($this->from->subDays($days), $this->from->subDay());
    }

    /**
     * The same dates one year earlier.
     */
    public function previousYear(): self
    {
        $to = $this->isWholeMonths() ? $this->to->subYearNoOverflow()->endOfMonth()->startOfDay() : $this->to->subYearNoOverflow();

        return new self($this->from->subYearNoOverflow(), $to);
    }

    /**
     * The period split into calendar months (or quarters of the financial year), clipped to the period.
     *
     * @return list<self>
     */
    public function split(string $interval): array
    {
        $step = $interval === 'quarterly' ? 3 : 1;
        $cursor = $interval === 'quarterly' ? $this->quarterStart($this->from) : $this->from->startOfMonth();
        $periods = [];

        while ($cursor->lessThanOrEqualTo($this->to) && count($periods) < 36) {
            $end = $cursor->addMonthsNoOverflow($step)->subDay();
            $start = $cursor->lessThan($this->from) ? $this->from : $cursor;
            $finish = $end->greaterThan($this->to) ? $this->to : $end;
            $label = $interval === 'quarterly'
                ? 'Q'.$this->quarterNumber($cursor).' '.$this->financialYearLabel($cursor)
                : $cursor->format('M Y');

            $periods[] = new self($start, $finish, $label);
            $cursor = $cursor->addMonthsNoOverflow($step);
        }

        return $periods;
    }

    /**
     * @return array{from: string, to: string, label: string}
     */
    public function toArray(): array
    {
        return ['from' => $this->fromDate(), 'to' => $this->toDate(), 'label' => $this->displayLabel()];
    }

    /**
     * Date presets for report filters, relative to today and the financial year.
     *
     * @return list<array{key: string, label: string, from: string, to: string}>
     */
    public static function presets(): array
    {
        $today = CarbonImmutable::today();
        $yearStart = self::financialYearStart($today);
        $quarterStart = (new self($today, $today))->quarterStart($today);

        return array_map(fn (array $preset): array => [
            'key' => $preset[0],
            'label' => $preset[1],
            'from' => $preset[2]->toDateString(),
            'to' => $preset[3]->toDateString(),
        ], [
            ['this_month', 'This month', $today->startOfMonth(), $today->endOfMonth()],
            ['last_month', 'Last month', $today->subMonthNoOverflow()->startOfMonth(), $today->subMonthNoOverflow()->endOfMonth()],
            ['this_quarter', 'This quarter', $quarterStart, $quarterStart->addMonthsNoOverflow(3)->subDay()],
            ['last_quarter', 'Last quarter', $quarterStart->subMonthsNoOverflow(3), $quarterStart->subDay()],
            ['this_year', 'This financial year', $yearStart, $yearStart->addYear()->subDay()],
            ['last_year', 'Last financial year', $yearStart->subYear(), $yearStart->subDay()],
        ]);
    }

    private function isWholeMonths(): bool
    {
        return $this->from->day === 1 && $this->to->isLastOfMonth();
    }

    private function monthSpan(): int
    {
        return (($this->to->year - $this->from->year) * 12) + $this->to->month - $this->from->month + 1;
    }

    private function quarterStart(CarbonImmutable $date): CarbonImmutable
    {
        $yearStart = self::financialYearStart($date);
        $monthsIn = (($date->year - $yearStart->year) * 12) + $date->month - $yearStart->month;

        return $yearStart->addMonthsNoOverflow(intdiv($monthsIn, 3) * 3);
    }

    private function quarterNumber(CarbonImmutable $quarterStart): int
    {
        $yearStart = self::financialYearStart($quarterStart);
        $monthsIn = (($quarterStart->year - $yearStart->year) * 12) + $quarterStart->month - $yearStart->month;

        return intdiv($monthsIn, 3) + 1;
    }

    private function financialYearLabel(CarbonImmutable $date): string
    {
        $yearStart = self::financialYearStart($date);

        return $yearStart->month === 1 ? (string) $yearStart->year : $yearStart->year.'/'.substr((string) ($yearStart->year + 1), 2);
    }
}
