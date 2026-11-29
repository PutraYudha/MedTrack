<?php
declare(strict_types=1);

return static function (callable $assert): void {
    $daily = \MedTrack\Services\ScheduleBuilder::build('2026-11-24', '2026-11-25', 'daily', [], ['08:00', '20:00'], 366);
    $assert(count($daily) === 4, 'Creates daily date and time combinations.');
    $assert($daily[0]['time'] === '08:00:00', 'Normalizes time for MySQL.');
    $weekly = \MedTrack\Services\ScheduleBuilder::build('2026-11-23', '2026-11-29', 'weekly', [1, 3, 5], ['09:00'], 366);
    $assert(count($weekly) === 3, 'Creates schedules only on selected weekdays.');
    $assert(\MedTrack\Services\ScheduleBuilder::build('2026-11-24', '2026-11-24', 'daily', [], ['08:00', '08:00'], 366) === [
        ['date' => '2026-11-24', 'time' => '08:00:00'],
    ], 'Avoids duplicate times in generated schedules.');

    $cases = [
        ['2026-11-23', '2026-11-29', 'weekly', [1, 8], ['09:00'], 'Rejects invalid weekday values.'],
        ['2026-11-24', '2026-11-24', 'daily', [], ['09:00', []], 'Rejects non-string schedule times.'],
        ['2026-02-31', '2026-03-01', 'daily', [], ['09:00'], 'Rejects impossible schedule dates.'],
        ['2026-11-24', '2027-12-01', 'daily', [], ['08:00'], 'Rejects date ranges beyond the configured limit.'],
    ];
    foreach ($cases as [$start, $end, $frequency, $days, $times, $message]) {
        try {
            \MedTrack\Services\ScheduleBuilder::build($start, $end, $frequency, $days, $times, 366);
            $assert(false, $message);
        } catch (InvalidArgumentException) {
            $assert(true, $message);
        }
    }
};
