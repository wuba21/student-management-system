<?php

namespace Tests\Unit;

use App\Http\Helpers\CalendarHelper;
use Tests\TestCase;

class CalendarHelperTest extends TestCase
{
    public function test_it_formats_gregorian_and_ethiopian_dates_in_english()
    {
        $this->assertSame(
            '08 Mar 2026 G.C. / 29 Yekatit 2018 E.C.',
            CalendarHelper::formatDual('2026-03-08', 'en')
        );
    }

    public function test_it_formats_ethiopian_months_in_amharic()
    {
        $this->assertSame(
            '08 Mar 2026 G.C. / 29 የካቲት 2018 ዓ.ም.',
            CalendarHelper::formatDual('2026-03-08', 'am')
        );
    }
}
