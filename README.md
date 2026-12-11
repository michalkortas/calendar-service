# calendar-service
Calendar Service 

## Install
```
composer require michalkortas/calendar-service
```

## Nominal work time

`WorkCalendarService::getNominalWorkDaysForRange($from, $to)` includes both
local dates and ignores the time of day. A reversed range returns zero.
Saturday holidays reduce the nominal total. Use `HolidayService::countWorkingDays()`
when counting ordinary working days.

```php
use michalkortas\CalendarService\Services\WorkCalendarService;

$from = new DateTime('2026-12-21');
$to = new DateTime('2026-12-31');
$days = WorkCalendarService::getNominalWorkDaysForRange($from, $to); // 6
$hours = WorkCalendarService::getNominalWorkHours($from); // 160 for December
```

## Development (docker)

Install composer dependencies.

`
    docker compose run --rm app composer install --ignore-platform-reqs
`

## Tests (docker)

Run tests via PEST

`
    docker compose run --rm app
`
