<?php

namespace App\Http\Helpers;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use IntlDateFormatter;
use InvalidArgumentException;
use RuntimeException;

class CalendarHelper
{
    public static function formatDual($value, $locale = null)
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (!class_exists(IntlDateFormatter::class)) {
            throw new RuntimeException('The PHP intl extension is required for Ethiopian calendar dates.');
        }

        $timezone = config('app.timezone', 'Africa/Addis_Ababa');
        $timezoneObject = new DateTimeZone($timezone);

        if ($value instanceof DateTimeInterface) {
            $date = new DateTimeImmutable('@'.$value->getTimestamp());
        } elseif (is_string($value)) {
            $date = new DateTimeImmutable($value, $timezoneObject);
        } else {
            throw new InvalidArgumentException('Date value must be a string or DateTimeInterface.');
        }

        $date = $date->setTimezone($timezoneObject);
        $locale = $locale ?: app()->getLocale();

        if (!in_array($locale, ['en', 'am'], true)) {
            throw new InvalidArgumentException('Unsupported calendar locale: '.$locale);
        }

        $gregorianFormatter = new IntlDateFormatter(
            'en_ET',
            IntlDateFormatter::NONE,
            IntlDateFormatter::NONE,
            $timezone,
            IntlDateFormatter::GREGORIAN,
            'dd MMM yyyy'
        );
        $ethiopianLocale = $locale === 'am' ? 'am_ET@calendar=ethiopic' : 'en_ET@calendar=ethiopic';
        $ethiopianFormatter = new IntlDateFormatter(
            $ethiopianLocale,
            IntlDateFormatter::NONE,
            IntlDateFormatter::NONE,
            $timezone,
            IntlDateFormatter::TRADITIONAL,
            'd MMMM y'
        );

        $timestamp = $date->getTimestamp();
        $gregorianDate = $gregorianFormatter->format($timestamp);
        $ethiopianDate = $ethiopianFormatter->format($timestamp);

        if ($gregorianDate === false || $ethiopianDate === false) {
            throw new RuntimeException('Unable to format the requested date.');
        }

        $ethiopianEra = $locale === 'am' ? 'ዓ.ም.' : 'E.C.';

        return $gregorianDate.' G.C. / '.$ethiopianDate.' '.$ethiopianEra;
    }
}
