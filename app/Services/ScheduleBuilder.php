<?php
declare(strict_types=1);

namespace MedTrack\Services;

use DateInterval;
use DatePeriod;
use DateTimeImmutable;
use InvalidArgumentException;

final class ScheduleBuilder
{
    public static function build(
        string $startDate,
        string $endDate,
        string $frequency,
        array $weekdays,
        array $times,
        int $maximumDays
    ): array {
        if (Validator::date($startDate, 'Tanggal mulai') !== null
            || Validator::date($endDate, 'Tanggal akhir') !== null) {
            throw new InvalidArgumentException('Format tanggal jadwal tidak valid.');
        }

        $start = new DateTimeImmutable($startDate);
        $end = new DateTimeImmutable($endDate);
        if ($end < $start) {
            throw new InvalidArgumentException('Tanggal akhir jadwal harus sama atau setelah tanggal mulai.');
        }
        if ((int) $start->diff($end)->days + 1 > $maximumDays) {
            throw new InvalidArgumentException("Rentang jadwal maksimal {$maximumDays} hari.");
        }
        if (!in_array($frequency, ['daily', 'weekly'], true)) {
            throw new InvalidArgumentException('Frekuensi jadwal tidak valid.');
        }

        $validWeekdays = [];
        foreach ($weekdays as $weekday) {
            if ((!is_int($weekday) && (!is_string($weekday) || !preg_match('/\A[1-7]\z/', $weekday)))
                || (int) $weekday < 1 || (int) $weekday > 7) {
                throw new InvalidArgumentException('Pilihan hari jadwal mingguan tidak valid.');
            }
            $validWeekdays[] = (int) $weekday;
        }
        $validWeekdays = array_values(array_unique($validWeekdays));
        if ($frequency === 'weekly' && $validWeekdays === []) {
            throw new InvalidArgumentException('Pilih setidaknya satu hari untuk jadwal mingguan.');
        }

        $validTimes = [];
        foreach ($times as $time) {
            if (Validator::time($time) !== null) {
                throw new InvalidArgumentException('Salah satu waktu konsumsi tidak valid.');
            }
            $validTimes[] = $time . ':00';
        }
        $validTimes = array_values(array_unique($validTimes));
        if ($validTimes === []) {
            throw new InvalidArgumentException('Masukkan setidaknya satu waktu konsumsi.');
        }

        $schedules = [];
        $period = new DatePeriod($start, new DateInterval('P1D'), $end->modify('+1 day'));
        foreach ($period as $date) {
            if ($frequency === 'weekly' && !in_array((int) $date->format('N'), $validWeekdays, true)) {
                continue;
            }
            foreach ($validTimes as $time) {
                $schedules[] = ['date' => $date->format('Y-m-d'), 'time' => $time];
            }
        }

        return $schedules;
    }
}
