<?php

namespace Tests\Unit\Gold;

use App\Models\Gold\GoldCrmFollowup;
use App\Services\Gold\GoldCrmFollowupOrdering;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class GoldCrmFollowupOrderingTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_one_time_and_annual_followups_are_sorted_by_their_next_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-04 10:00:00', 'Asia/Tehran'));

        $annualDateStillAhead = new GoldCrmFollowup([
            'id' => 1,
            'recurs_annually' => true,
            'event_month' => 9,
            'event_day' => 20,
        ]);
        $oneTimeDate = new GoldCrmFollowup([
            'id' => 2,
            'recurs_annually' => false,
            'due_date' => '2026-12-08',
        ]);
        $annualDateAlreadyPassed = new GoldCrmFollowup([
            'id' => 3,
            'recurs_annually' => true,
            'event_month' => 9,
            'event_day' => 10,
        ]);

        $sorted = (new GoldCrmFollowupOrdering())->sort(collect([
            $annualDateAlreadyPassed,
            $annualDateStillAhead,
            $oneTimeDate,
        ]));

        $this->assertSame([2, 1, 3], $sorted->pluck('id')->all());
    }
}
