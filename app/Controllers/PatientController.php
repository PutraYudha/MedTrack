<?php
declare(strict_types=1);

namespace MedTrack\Controllers;

use DateTimeImmutable;
use DateTimeZone;
use MedTrack\Core\Database;
use MedTrack\Core\Logger;
use MedTrack\Core\Request;
use MedTrack\Core\Response;
use MedTrack\Core\View;
use MedTrack\Repositories\AuditLogRepository;
use MedTrack\Repositories\MedicationRepository;
use MedTrack\Repositories\PatientRepository;
use MedTrack\Repositories\ScheduleRepository;
use MedTrack\Repositories\TherapyRepository;
use MedTrack\Repositories\UserRepository;
use MedTrack\Services\AdherenceService;
use MedTrack\Services\Validator;
use Throwable;

final class PatientController
{
    public function dashboard(): void
    {
        $pdo = Database::connection();
        $patient = $this->requirePatient($pdo);
        $config = require MEDTRACK_ROOT . '/config/app.php';
        $timezone = new DateTimeZone((string) $config['timezone']);
        $today = new DateTimeImmutable('today', $timezone);
        $now = new DateTimeImmutable('now', $timezone);
        $from = $today->modify('-' . max(0, (int) $config['adherence_period_days'] - 1) . ' days');
        $to = $today->modify('+7 days');
        $schedules = (new ScheduleRepository($pdo))->forPatient((int) $patient['id'], $from->format('Y-m-d'), $to->format('Y-m-d'));
        $todayScheduleStats = ['scheduled_count' => 0, 'confirmed_count' => 0, 'pending_due_count' => 0];
        foreach ($schedules as $schedule) {
            if ($schedule['schedule_date'] !== $today->format('Y-m-d')) {
                continue;
            }

            $todayScheduleStats['scheduled_count']++;
            if ($schedule['log_status'] !== null) {
                $todayScheduleStats['confirmed_count']++;
                continue;
            }

            $scheduledAt = new DateTimeImmutable($schedule['schedule_date'] . ' ' . $schedule['schedule_time'], $timezone);
            if ($scheduledAt <= $now) {
                $todayScheduleStats['pending_due_count']++;
            }
        }
        $therapies = (new TherapyRepository($pdo))->forPatient((int) $patient['id']);
        $activeTherapyCount = count(array_filter(
            $therapies,
            static fn (array $therapy): bool => $therapy['status'] === 'active'
        ));

        View::render('patient/dashboard', [
            'patient' => $patient,
            'adherence' => (new AdherenceService($pdo, $config))->summaryForPatient((int) $patient['id']),
            'schedules' => $schedules,
            'todayScheduleStats' => $todayScheduleStats,
            'activeTherapyCount' => $activeTherapyCount,
            'recentLogs' => (new ScheduleRepository($pdo))->recentLogsForPatient((int) $patient['id'], 8),
        ]);
    }

    public function schedules(): void
    {
        $pdo = Database::connection();
        $patient = $this->requirePatient($pdo);
        $timezone = new DateTimeZone((string) (require MEDTRACK_ROOT . '/config/app.php')['timezone']);
        $today = new DateTimeImmutable('today', $timezone);
        $from = $today->modify('-30 days');
        $to = $today->modify('+30 days');
        View::render('patient/schedules', [
            'schedules' => (new ScheduleRepository($pdo))->forPatient((int) $patient['id'], $from->format('Y-m-d'), $to->format('Y-m-d')),
        ]);
    }

    public function confirmSchedule(string $scheduleId): void
    {
        $pdo = Database::connection();
        $patient = $this->requirePatient($pdo);
        $statusValue = Request::current()->post('status');
        $status = is_string($statusValue) ? $statusValue : '';
        if (Validator::oneOf($status, ['taken', 'skipped'], 'Status konsumsi') !== null) {
            flash('error', 'Pilih konfirmasi yang valid.');
            redirect('/patient/schedules');
        }
        $notes = Request::current()->post('notes', '');
        if (!is_string($notes) || Validator::text($notes, 'Catatan', 500, false) !== null) {
            flash('error', 'Catatan tidak valid atau terlalu panjang.');
            redirect('/patient/schedules');
        }
        $notes = trim($notes) ?: null;

        $timezone = new DateTimeZone((string) (require MEDTRACK_ROOT . '/config/app.php')['timezone']);
        $now = new DateTimeImmutable('now', $timezone);
        try {
            $pdo->beginTransaction();
            $confirmed = (new ScheduleRepository($pdo))->confirmForPatient(
                (int) $scheduleId,
                (int) $patient['id'],
                $status,
                $notes,
                $now
            );
            if (!$confirmed) {
                $pdo->rollBack();
                flash('info', 'Jadwal sudah dikonfirmasi, belum jatuh tempo, atau tidak tersedia.');
                redirect('/patient/schedules');
            }

            (new AuditLogRepository($pdo))->record(
                (int) $patient['user_id'],
                'medication_confirmed',
                'schedule',
                (int) $scheduleId,
                'Patient submitted a ' . $status . ' medication schedule confirmation.'
            );
            $pdo->commit();
            flash('success', 'Konfirmasi konsumsi berhasil disimpan.');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Logger::error('Patient schedule confirmation failed.', ['exception' => get_class($exception), 'code' => $exception->getCode()]);
            flash('error', 'Konfirmasi belum dapat disimpan. Coba lagi.');
        }
        redirect('/patient/schedules');
    }

    public function therapyHistory(): void
    {
        $pdo = Database::connection();
        $patient = $this->requirePatient($pdo);
        $therapies = (new TherapyRepository($pdo))->forPatient((int) $patient['id']);
        $medicationRepository = new MedicationRepository($pdo);
        foreach ($therapies as &$therapy) {
            $therapy['medications'] = $medicationRepository->forTherapy((int) $therapy['id']);
            foreach ($therapy['medications'] as &$medication) {
                $medication['schedules'] = $medicationRepository->schedulesForTherapyMedication((int) $medication['therapy_medication_id'], 20);
            }
            unset($medication);
        }
        unset($therapy);
        View::render('patient/history', [
            'therapies' => $therapies,
            'logs' => (new ScheduleRepository($pdo))->recentLogsForPatient((int) $patient['id'], 50),
        ]);
    }

    public function profile(): void
    {
        $pdo = Database::connection();
        $this->requirePatient($pdo);
        $user = (new UserRepository($pdo))->findById((int) current_user_id());
        View::render('profile/show', ['user' => $user]);
    }

    private function requirePatient(\PDO $pdo): array
    {
        $patient = (new PatientRepository($pdo))->findForUser((int) current_user_id());
        if ($patient === null) {
            Response::setStatus(403);
            View::render('public/error', ['title' => 'Profil pasien tidak tersedia', 'message' => 'Hubungi Admin untuk memeriksa profil akun pasien.']);
            exit;
        }
        return $patient;
    }
}
