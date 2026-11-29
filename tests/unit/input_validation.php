<?php
declare(strict_types=1);

return static function (callable $assert): void {
    $assert(\MedTrack\Services\Validator::username('patient-01') === null, 'Accepts a valid username.');
    $assert(\MedTrack\Services\Validator::username('x<script>') !== null, 'Rejects unsafe username characters.');
    $assert(\MedTrack\Services\Validator::email('not-an-email') !== null, 'Rejects malformed email.');
    $assert(\MedTrack\Services\Validator::email(str_repeat('b', 60) . '@' . str_repeat('d', 40) . '.example') === null, 'Accepts valid long email addresses.');
    $assert(\MedTrack\Services\Validator::password('short') !== null, 'Rejects a short password.');
    $assert(\MedTrack\Services\Validator::password('a-longer-demo-password') === null, 'Accepts a sufficiently long password.');
    $assert(\MedTrack\Services\Validator::date('2026-02-31', 'Date') !== null, 'Rejects an impossible calendar date.');
    $assert(\MedTrack\Services\Validator::time('25:90') !== null, 'Rejects invalid time.');
    $assert(\MedTrack\Services\Validator::text(str_repeat('n', 501), 'Note', 500, false) !== null, 'Rejects long confirmation notes.');
    $assert(e('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;', 'Encodes HTML output.');
    $assert(display_datetime('2026-11-26 08:05:00') === '26 Nov 2026, 08:05', 'Displays confirmation time.');
    $assert(display_frequency('daily') === 'Setiap hari', 'Displays daily schedules in Indonesian.');
    $assert(display_frequency('weekly') === 'Hari tertentu setiap minggu', 'Displays the initial weekly schedule pattern.');
    $assert(display_frequency('weekly:1,3,5') === 'Setiap minggu: Senin, Rabu, Jumat', 'Displays selected weekdays.');
    $assert(display_frequency('weekly:1,3,5@08:00,20:00') === 'Setiap minggu: Senin, Rabu, Jumat · pukul 08:00, 20:00', 'Displays weekdays and times.');
};
