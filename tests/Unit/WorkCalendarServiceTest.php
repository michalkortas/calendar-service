<?php

use michalkortas\CalendarService\Domain\CalendarEvent;
use michalkortas\CalendarService\Domain\MonthlyRecurring;
use michalkortas\CalendarService\Services\WorkCalendarService;

it('returns nominal work days in month', function () {
    expect(WorkCalendarService::getNominalWorkDays(new DateTime('01-01-2020')))->toBe(21)
        ->and(WorkCalendarService::getNominalWorkDays(new DateTime('01-02-2020')))->toBe(20)
        ->and(WorkCalendarService::getNominalWorkDays(new DateTime('01-03-2020')))->toBe(22)
        ->and(WorkCalendarService::getNominalWorkDays(new DateTime('01-04-2020')))->toBe(21)
        ->and(WorkCalendarService::getNominalWorkDays(new DateTime('01-05-2020')))->toBe(20)
        ->and(WorkCalendarService::getNominalWorkDays(new DateTime('01-06-2020')))->toBe(21)
        ->and(WorkCalendarService::getNominalWorkDays(new DateTime('01-07-2020')))->toBe(23)
        ->and(WorkCalendarService::getNominalWorkDays(new DateTime('01-08-2020')))->toBe(20)
        ->and(WorkCalendarService::getNominalWorkDays(new DateTime('01-09-2020')))->toBe(22)
        ->and(WorkCalendarService::getNominalWorkDays(new DateTime('01-10-2020')))->toBe(22)
        ->and(WorkCalendarService::getNominalWorkDays(new DateTime('01-11-2020')))->toBe(20)
        ->and(WorkCalendarService::getNominalWorkDays(new DateTime('01-12-2020')))->toBe(21)
        ->and(WorkCalendarService::getNominalWorkDays(new DateTime('01-12-2025')))->toBe(20);
});

it('returns nominal work hours in month', function () {
    expect(WorkCalendarService::getNominalWorkHours(new DateTime('01-01-2020')))->toBe(168)
        ->and(WorkCalendarService::getNominalWorkHours(new DateTime('01-02-2020')))->toBe(160)
        ->and(WorkCalendarService::getNominalWorkHours(new DateTime('01-03-2020')))->toBe(176)
        ->and(WorkCalendarService::getNominalWorkHours(new DateTime('01-04-2020')))->toBe(168)
        ->and(WorkCalendarService::getNominalWorkHours(new DateTime('01-05-2020')))->toBe(160)
        ->and(WorkCalendarService::getNominalWorkHours(new DateTime('01-06-2020')))->toBe(168)
        ->and(WorkCalendarService::getNominalWorkHours(new DateTime('01-07-2020')))->toBe(184)
        ->and(WorkCalendarService::getNominalWorkHours(new DateTime('01-08-2020')))->toBe(160)
        ->and(WorkCalendarService::getNominalWorkHours(new DateTime('01-09-2020')))->toBe(176)
        ->and(WorkCalendarService::getNominalWorkHours(new DateTime('01-10-2020')))->toBe(176)
        ->and(WorkCalendarService::getNominalWorkHours(new DateTime('01-11-2020')))->toBe(160)
        ->and(WorkCalendarService::getNominalWorkHours(new DateTime('01-12-2020')))->toBe(168)
        ->and(WorkCalendarService::getNominalWorkHours(new DateTime('01-12-2025')))->toBe(160);
});

it('checks night shift hours', function() {
    expect(WorkCalendarService::hasNightShiftHours([
        'start' => '03:30:00',
        'stop' => '06:00:00',
    ]))->toBeTrue()
        ->and(WorkCalendarService::hasNightShiftHours([
            'start' => '22:00:00',
            'stop' => '06:00:00',
        ]))->toBeTrue()
        ->and(WorkCalendarService::hasNightShiftHours([
            'start' => '22:00:00',
            'stop' => '04:00:00',
        ]))->toBeTrue()
        ->and(WorkCalendarService::hasNightShiftHours([
            'start' => '20:00:00',
            'stop' => '04:00:00',
        ]))->toBeTrue()
        ->and(WorkCalendarService::hasNightShiftHours([
            'start' => '04:00:00',
            'stop' => '09:00:00',
        ]))->toBeTrue()
        ->and(WorkCalendarService::hasNightShiftHours([
            'start' => '20:00:00',
            'stop' => '18:00:00',
        ]))->toBeTrue()
        ->and(WorkCalendarService::hasNightShiftHours([
            'start' => '20:00:00',
            'stop' => '20:00:00',
        ]))->toBeFalse()
        ->and(WorkCalendarService::hasNightShiftHours([
            'start' => '23:00:00',
            'stop' => '23:00:00',
        ]))->toBeTrue()
        ->and(WorkCalendarService::hasNightShiftHours([
            'start' => '06:00:00',
            'stop' => '14:00:00',
        ]))->toBeFalse()
        ->and(WorkCalendarService::hasNightShiftHours([
            'start' => '18:00:00',
            'stop' => '22:00:00',
        ]))->toBeFalse()
        ->and(WorkCalendarService::hasNightShiftHours([
            "start" => "02:00:00",
            "stop" => "05:45:00"
        ]))->toBeTrue()
        ->and(WorkCalendarService::hasNightShiftHours([
            "start" => "02:00:00",
            "stop" => "06:00:00"
        ]))->toBeTrue()
        ->and(WorkCalendarService::hasNightShiftHours([
            "start" => "22:30:00",
            "stop" => "23:30:00"
        ]))->toBeTrue();

});

it('includes a holiday on the first day regardless of the time and timezone', function (string $time, string $zone) {
    $date = new DateTime('2027-05-15 '.$time, new DateTimeZone($zone));
    $original = clone $date;

    expect(WorkCalendarService::getNominalWorkHours($date))->toBe(144)
        ->and(WorkCalendarService::getNominalWorkDays($date))->toBe(18)
        ->and($date)->toEqual($original);
})->with([
    ['00:00:00', 'UTC'],
    ['12:00:00', 'Europe/Warsaw'],
    ['23:59:59', 'UTC'],
    ['00:00:00', 'America/New_York'],
]);

it('counts nominal days in the inclusive date range', function (string $start, string $end, int $days) {
    $from = new DateTime($start);
    $to = new DateTime($end);
    $originalFrom = clone $from;
    $originalTo = clone $to;

    expect(WorkCalendarService::getNominalWorkDaysForRange($from, $to))->toBe($days)
        ->and($from)->toEqual($originalFrom)
        ->and($to)->toEqual($originalTo);
})->with([
    'end of month before a working day' => ['2026-11-01', '2026-11-30 23:59:59', 20],
    'Christmas on Saturday' => ['2026-12-01', '2026-12-31', 20],
    'holiday inside employment' => ['2026-12-21', '2026-12-31', 6],
    'holiday before employment' => ['2026-12-27', '2026-12-31', 4],
    'holiday on first day' => ['2026-12-26 12:00', '2026-12-31', 3],
    'holiday on last day' => ['2026-12-21', '2026-12-26', 2],
    'holiday only' => ['2026-12-26', '2026-12-26', 0],
    'Sunday holiday' => ['2027-12-01', '2027-12-31', 21],
    'two calendar years' => ['2026-12-28', '2027-01-08', 8],
    'one working day' => ['2026-12-21 17:00', '2026-12-21 08:00', 1],
    'empty range' => ['2026-12-29', '2026-12-28', 0],
]);
