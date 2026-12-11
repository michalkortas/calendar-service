<?php

namespace michalkortas\CalendarService\Services;

use DateTime;

class WorkCalendarService
{
    const WORK_DAYS_IN_WEEK = 5;

    public static function getNominalWorkDays(DateTime $dateTime)
    {
        return self::getNominalWorkDaysForRange(
            (clone $dateTime)->modify('first day of this month'),
            (clone $dateTime)->modify('last day of this month')
        );
    }

    /**
     * Both local calendar dates are inclusive. An empty range has no nominal days.
     */
    public static function getNominalWorkDaysForRange(DateTime $from, DateTime $to): int
    {
        // Preserve the supplied calendar dates, independent of clock time and DST.
        $utc = new \DateTimeZone('UTC');
        $start = new DateTime($from->format('Y-m-d'), $utc);
        $end = new DateTime($to->format('Y-m-d'), $utc);
        if ($start > $end) {
            return 0;
        }

        $days = HolidayService::countWorkingDays($start, $end);

        // Weekday holidays were already excluded. Saturday holidays also reduce the nominal total.
        $saturday = HolidayService::isSaturday($start) ? $start : $start->modify('next saturday');
        while ($saturday <= $end) {
            if (HolidayService::isHoliday($saturday)) {
                $days--;
            }
            $saturday->modify('+1 week');
        }

        return max(0, $days);
    }

    public static function getNominalWorkHours(DateTime $dateTime, int $dailyHours = 8)
    {
        return self::getNominalWorkDays($dateTime) * $dailyHours;
    }

    /**
     * @throws \Exception
     */
    public static function hasNightShiftHours(array $array)
    {
        $range = array_values($array);

        $startTimeHour = explode(':', $range[0])[0];
        $stopTimeHour = explode(':', $range[1])[0];

        $date = (new \DateTime())->format('Y-m-d');

        if($startTimeHour >= 22 && $stopTimeHour >= 22 ) {
            $date = (new \DateTime('-1 day'))->format('Y-m-d');
        }

        $startTime = new \DateTime($date . ' ' . $range[0]);
        $stopTime = new \DateTime($date . ' ' . $range[1]);


        $startShift = (new \DateTime())->modify('-1 day')->setTime(22, 0);
        $stopShift = (new \DateTime())->setTime(6, 0);

        if($startTime > $stopTime) {
            $newDate = (new \DateTime('-1 day'))->format('Y-m-d');
            $startTime = new \DateTime($newDate . ' ' . $range[0]);
        }

        return (($startShift >= $startTime && $startShift <= $stopTime) ||
            ($stopShift > $startTime && $stopShift <= $stopTime) ||
            ($startTime >= $startShift && $startTime < $stopShift) ||
            ($stopTime >= $startShift && $stopTime <= $stopShift)
        );
    }
}
