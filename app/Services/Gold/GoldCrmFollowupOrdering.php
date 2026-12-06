<?php

namespace App\Services\Gold;

use App\Models\Gold\GoldCrmFollowup;
use Carbon\Carbon;
use Illuminate\Support\Collection;

final class GoldCrmFollowupOrdering
{
    /**
     * Sort one-time dates and recurring Jalali anniversaries by their next
     * calendar occurrence, so both types appear in one chronological list.
     *
     * @param  Collection<int, GoldCrmFollowup>  $followups
     * @return Collection<int, GoldCrmFollowup>
     */
    public function sort(Collection $followups): Collection
    {
        $today = now();
        [$jalaliYear, $jalaliMonth, $jalaliDay] = gregorian_to_jalali(
            $today->year,
            $today->month,
            $today->day,
        );

        return $followups
            ->sortBy(function (GoldCrmFollowup $followup) use ($today, $jalaliYear, $jalaliMonth, $jalaliDay): string {
                $date = null;

                if ($followup->recurs_annually && $followup->event_month && $followup->event_day) {
                    $month = (int) $followup->event_month;
                    $day = (int) $followup->event_day;
                    $hasPassedThisYear = $month < (int) $jalaliMonth
                        || ($month === (int) $jalaliMonth && $day < (int) $jalaliDay);
                    $eventYear = (int) $jalaliYear + ($hasPassedThisYear ? 1 : 0);

                    [$year, $gregorianMonth, $gregorianDay] = jalali_to_gregorian($eventYear, $month, $day);
                    $date = Carbon::createFromDate(
                        (int) $year,
                        (int) $gregorianMonth,
                        (int) $gregorianDay,
                        $today->getTimezone(),
                    );
                } elseif ($followup->due_date) {
                    $date = $followup->due_date;
                }

                return sprintf(
                    '%s-%020d',
                    $date?->format('Y-m-d') ?? '9999-12-31',
                    (int) $followup->id,
                );
            })
            ->values();
    }
}
