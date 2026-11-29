<?php
declare(strict_types=1);

return static function (callable $assert): void {
    $router = new \MedTrack\Core\Router();
    $matcher = new ReflectionMethod($router, 'match');
    $matcher->setAccessible(true);
    $assert($matcher->invoke($router, '/doctor/patients/{patientId}', '/doctor/patients/42') === ['patientId' => '42'], 'Matches a parameterized route.');
    $assert($matcher->invoke($router, '/doctor/patients/{patientId}', '/doctor/patients/42/extra') === null, 'Rejects extra route segments.');
    $assert(\MedTrack\Services\AdherenceService::percentage(0, 0) === null, 'Returns no percentage when no schedule is due.');
    $assert(\MedTrack\Services\AdherenceService::percentage(2, 4) === 50.0, 'Calculates adherence percentage.');
    $assert(\MedTrack\Services\AdherenceService::percentage(16, 21) === 76.2, 'Rounds adherence to one decimal place.');
    $assert(\MedTrack\Services\AdherenceService::percentage(8, 4) === 100.0, 'Caps adherence percentage at 100.');
};
