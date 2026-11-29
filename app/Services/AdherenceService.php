<?php
declare(strict_types=1);

namespace MedTrack\Services;

use DateTimeImmutable;
use DateTimeZone;
use PDO;

final class AdherenceService
{
    public function __construct(private readonly PDO $pdo, private readonly array $config)
    {
    }

    public static function percentage(int $taken, int $due): ?float
    {
        if ($due <= 0) {
            return null;
        }
        return round(min(max($taken, 0), $due) / $due * 100, 1);
    }

    public function summaryForPatient(int $patientId, ?int $doctorUserId = null): array
    {
        $timezone = new DateTimeZone((string) $this->config['timezone']);
        $today = new DateTimeImmutable('today', $timezone);
        $now = new DateTimeImmutable('now', $timezone);
        $from = $today->modify('-' . max(0, (int) $this->config['adherence_period_days'] - 1) . ' days');

        $doctorFilter = $doctorUserId === null
            ? ''
            : ' AND t.doctor_id = (SELECT id FROM doctors WHERE user_id = :doctor_user_id)';
        $statement = $this->pdo->prepare(
            "SELECT COUNT(s.id) AS due_count,
                    COALESCE(SUM(CASE WHEN ml.status = 'taken' THEN 1 ELSE 0 END), 0) AS taken_count,
                    COALESCE(SUM(CASE WHEN ml.status = 'skipped' THEN 1 ELSE 0 END), 0) AS skipped_count
             FROM medication_schedules s
             JOIN therapy_medications tm ON tm.id = s.therapy_medication_id
             JOIN therapies t ON t.id = tm.therapy_id
             LEFT JOIN medication_logs ml ON ml.schedule_id = s.id AND ml.patient_id = :log_patient_id
             WHERE t.patient_id = :patient_id AND t.status <> 'cancelled'
               AND s.schedule_date >= :from_date AND s.schedule_date <= :today
               AND s.schedule_date >= t.start_date
               AND (t.end_date IS NULL OR s.schedule_date <= t.end_date)
               AND (tm.start_date IS NULL OR s.schedule_date >= tm.start_date)
               AND (tm.end_date IS NULL OR s.schedule_date <= tm.end_date){$doctorFilter}
               AND (s.schedule_date < :today_time OR (s.schedule_date = :today_schedule AND s.schedule_time <= :current_time))"
        );
        $parameters = [
            'log_patient_id' => $patientId,
            'patient_id' => $patientId,
            'from_date' => $from->format('Y-m-d'),
            'today' => $today->format('Y-m-d'),
            'today_time' => $today->format('Y-m-d'),
            'today_schedule' => $today->format('Y-m-d'),
            'current_time' => $now->format('H:i:s'),
        ];
        if ($doctorUserId !== null) {
            $parameters['doctor_user_id'] = $doctorUserId;
        }
        $statement->execute($parameters);
        $row = $statement->fetch() ?: ['due_count' => 0, 'taken_count' => 0, 'skipped_count' => 0];
        $due = (int) $row['due_count'];
        $taken = (int) $row['taken_count'];

        return [
            'due_count' => $due,
            'taken_count' => $taken,
            'skipped_count' => (int) $row['skipped_count'],
            'pending_count' => max(0, $due - $taken - (int) $row['skipped_count']),
            'percentage' => self::percentage($taken, $due),
            'from_date' => $from->format('Y-m-d'),
            'to_date' => $today->format('Y-m-d'),
            'period_days' => (int) $this->config['adherence_period_days'],
        ];
    }

    public function summaryForDoctor(int $doctorUserId): array
    {
        $summaries = $this->summariesForDoctorPatients($doctorUserId);
        $due = array_sum(array_column($summaries, 'due_count'));
        $taken = array_sum(array_column($summaries, 'taken_count'));
        $skipped = array_sum(array_column($summaries, 'skipped_count'));
        $timezone = new DateTimeZone((string) $this->config['timezone']);
        $today = new DateTimeImmutable('today', $timezone);
        $from = $today->modify('-' . max(0, (int) $this->config['adherence_period_days'] - 1) . ' days');

        return [
            'due_count' => $due,
            'taken_count' => $taken,
            'skipped_count' => $skipped,
            'pending_count' => max(0, $due - $taken - $skipped),
            'percentage' => self::percentage($taken, $due),
            'from_date' => $from->format('Y-m-d'),
            'to_date' => $today->format('Y-m-d'),
            'period_days' => (int) $this->config['adherence_period_days'],
        ];
    }

    /**
     * Return current adherence metrics keyed by patient ID for this doctor's assignments.
     */
    public function summariesForDoctorPatients(int $doctorUserId): array
    {
        $timezone = new DateTimeZone((string) $this->config['timezone']);
        $today = new DateTimeImmutable('today', $timezone);
        $now = new DateTimeImmutable('now', $timezone);
        $from = $today->modify('-' . max(0, (int) $this->config['adherence_period_days'] - 1) . ' days');

        $statement = $this->pdo->prepare(
            "SELECT p.id AS patient_id,
                    COUNT(s.id) AS due_count,
                    COALESCE(SUM(CASE WHEN ml.status = 'taken' THEN 1 ELSE 0 END), 0) AS taken_count,
                    COALESCE(SUM(CASE WHEN ml.status = 'skipped' THEN 1 ELSE 0 END), 0) AS skipped_count
             FROM doctors d
             JOIN doctor_patients dp ON dp.doctor_id = d.id
             JOIN patients p ON p.id = dp.patient_id
             JOIN users pu ON pu.id = p.user_id AND pu.status = 'active'
             JOIN roles pr ON pr.id = pu.role_id AND pr.role_name = 'patient'
             LEFT JOIN therapies t ON t.patient_id = p.id AND t.doctor_id = d.id AND t.status <> 'cancelled'
             LEFT JOIN therapy_medications tm ON tm.therapy_id = t.id
             LEFT JOIN medication_schedules s ON s.therapy_medication_id = tm.id
                 AND s.schedule_date BETWEEN :from_date AND :today_date
                 AND s.schedule_date >= t.start_date
                 AND (t.end_date IS NULL OR s.schedule_date <= t.end_date)
                 AND s.schedule_date >= tm.start_date
                 AND (tm.end_date IS NULL OR s.schedule_date <= tm.end_date)
                 AND (s.schedule_date < :today_before OR (s.schedule_date = :today_equal AND s.schedule_time <= :current_time))
             LEFT JOIN medication_logs ml ON ml.schedule_id = s.id AND ml.patient_id = p.id
             WHERE d.user_id = :doctor_user_id
             GROUP BY p.id"
        );
        $statement->execute([
            'doctor_user_id' => $doctorUserId,
            'from_date' => $from->format('Y-m-d'),
            'today_date' => $today->format('Y-m-d'),
            'today_before' => $today->format('Y-m-d'),
            'today_equal' => $today->format('Y-m-d'),
            'current_time' => $now->format('H:i:s'),
        ]);
        $summaries = [];
        foreach ($statement->fetchAll() as $row) {
            $due = (int) $row['due_count'];
            $taken = (int) $row['taken_count'];
            $skipped = (int) $row['skipped_count'];
            $summaries[(int) $row['patient_id']] = [
                'patient_id' => (int) $row['patient_id'],
                'due_count' => $due,
                'taken_count' => $taken,
                'skipped_count' => $skipped,
                'pending_count' => max(0, $due - $taken - $skipped),
                'percentage' => self::percentage($taken, $due),
                'from_date' => $from->format('Y-m-d'),
                'to_date' => $today->format('Y-m-d'),
                'period_days' => (int) $this->config['adherence_period_days'],
            ];
        }
        return $summaries;
    }
}
