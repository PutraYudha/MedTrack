<?php
declare(strict_types=1);

namespace MedTrack\Controllers;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use MedTrack\Core\Database;
use MedTrack\Core\Logger;
use MedTrack\Core\Request;
use MedTrack\Core\Response;
use MedTrack\Core\View;
use MedTrack\Repositories\AuditLogRepository;
use MedTrack\Repositories\DoctorRepository;
use MedTrack\Repositories\MedicationRepository;
use MedTrack\Repositories\PatientRepository;
use MedTrack\Repositories\ScheduleRepository;
use MedTrack\Repositories\TherapyRepository;
use MedTrack\Services\AdherenceService;
use MedTrack\Services\ScheduleBuilder;
use MedTrack\Services\Validator;
use Throwable;

final class DoctorController
{
    public function dashboard(): void
    {
        $pdo = Database::connection();
        $doctor = $this->requireDoctor($pdo);
        $patients = (new PatientRepository($pdo))->listForDoctor((int) $doctor['user_id']);
        $config = require MEDTRACK_ROOT . '/config/app.php';
        $adherenceService = new AdherenceService($pdo, $config);
        $statement = $pdo->prepare(
            "SELECT COUNT(*) FROM therapies t
             JOIN doctor_patients dp ON dp.patient_id = t.patient_id AND dp.doctor_id = t.doctor_id
             JOIN patients p ON p.id = t.patient_id
             JOIN users pu ON pu.id = p.user_id
             WHERE t.doctor_id = :doctor_id AND t.status = 'active' AND pu.status = 'active'"
        );
        $statement->execute(['doctor_id' => $doctor['id']]);

        View::render('doctor/dashboard', [
            'doctor' => $doctor,
            'patients' => $patients,
            'activeTherapies' => (int) $statement->fetchColumn(),
            'adherence' => $adherenceService->summaryForDoctor((int) $doctor['user_id']),
            'patientAdherence' => $adherenceService->summariesForDoctorPatients((int) $doctor['user_id']),
        ]);
    }

    public function patients(): void
    {
        $pdo = Database::connection();
        $doctor = $this->requireDoctor($pdo);
        $adherence = new AdherenceService($pdo, require MEDTRACK_ROOT . '/config/app.php');
        View::render('doctor/patients', [
            'patients' => (new PatientRepository($pdo))->listForDoctor((int) $doctor['user_id']),
            'patientAdherence' => $adherence->summariesForDoctorPatients((int) $doctor['user_id']),
        ]);
    }

    public function exportAdherence(): void
    {
        $pdo = Database::connection();
        $doctor = $this->requireDoctor($pdo);
        $config = require MEDTRACK_ROOT . '/config/app.php';
        $patients = (new PatientRepository($pdo))->listForDoctor((int) $doctor['user_id']);
        $summaries = (new AdherenceService($pdo, $config))->summariesForDoctorPatients((int) $doctor['user_id']);
        $rows = [];
        foreach (array_slice($patients, 0, (int) $config['export_max_rows']) as $patient) {
            $summary = $summaries[(int) $patient['id']] ?? [];
            $rows[] = [
                $patient['patient_code'], $patient['full_name'], $summary['from_date'] ?? '', $summary['to_date'] ?? '',
                $summary['due_count'] ?? 0, $summary['taken_count'] ?? 0, $summary['skipped_count'] ?? 0,
                $summary['pending_count'] ?? 0,
                ($summary['percentage'] ?? null) === null ? 'Belum ada data' : number_format((float) $summary['percentage'], 1, '.', '') . '%',
            ];
        }
        Response::csv('medtrack-laporan-kepatuhan.csv', [
            'Kode pasien', 'Nama pasien', 'Periode mulai', 'Periode akhir', 'Jadwal jatuh tempo',
            'Dikonfirmasi', 'Dilewati', 'Belum dikonfirmasi', 'Kepatuhan',
        ], $rows);
    }

    public function patientDetail(string $patientId): void
    {
        $pdo = Database::connection();
        $doctor = $this->requireDoctor($pdo);
        $patient = (new PatientRepository($pdo))->findAssignedToDoctor((int) $patientId, (int) $doctor['user_id']);
        if ($patient === null) {
            Response::setStatus(404);
            View::render('public/error', ['title' => 'Pasien tidak ditemukan', 'message' => 'Pasien tidak tersedia dalam daftar tugas kamu.']);
            return;
        }

        View::render('doctor/patient-detail', [
            'patient' => $patient,
            'therapies' => (new TherapyRepository($pdo))->forDoctorPatient((int) $patient['id'], (int) $doctor['user_id']),
            'adherence' => (new AdherenceService($pdo, require MEDTRACK_ROOT . '/config/app.php'))->summaryForPatient((int) $patient['id'], (int) $doctor['user_id']),
            'logs' => (new ScheduleRepository($pdo))->recentLogsForPatient((int) $patient['id'], 12),
        ]);
    }

    public function createTherapyForm(): void
    {
        $pdo = Database::connection();
        $doctor = $this->requireDoctor($pdo);
        $patientId = filter_var(Request::current()->query('patient_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $patient = $patientId === false ? null : (new PatientRepository($pdo))->findAssignedToDoctor((int) $patientId, (int) $doctor['user_id']);
        if ($patient === null) {
            flash('error', 'Pilih pasien yang ditugaskan kepada kamu.');
            redirect('/doctor/patients');
        }
        View::render('doctor/therapy-form', ['patient' => $patient, 'therapy' => null]);
    }

    public function storeTherapy(): void
    {
        $pdo = Database::connection();
        $doctor = $this->requireDoctor($pdo);
        $patientId = filter_var(Request::current()->post('patient_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $patient = $patientId === false ? null : (new PatientRepository($pdo))->findAssignedToDoctor((int) $patientId, (int) $doctor['user_id']);
        if ($patient === null) {
            flash('error', 'Pasien tidak ditemukan dalam daftar tugas kamu.');
            redirect('/doctor/patients');
        }

        $data = $this->validatedTherapyData(Request::current()->postData(), false);
        if (isset($data['error'])) {
            flash('error', $data['error']);
            redirect('/doctor/therapies/create?patient_id=' . $patient['id']);
        }

        try {
            $pdo->beginTransaction();
            $therapyId = (new TherapyRepository($pdo))->create((int) $patient['id'], (int) $doctor['id'], $data);
            (new AuditLogRepository($pdo))->record((int) $doctor['user_id'], 'therapy_created', 'therapy', $therapyId, 'Therapy created for an assigned patient.');
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Logger::error('Therapy creation failed.', ['exception' => get_class($exception), 'code' => $exception->getCode()]);
            flash('error', 'Terapi belum dapat dibuat. Coba lagi.');
            redirect('/doctor/patients/' . $patient['id']);
        }
        flash('success', 'Terapi berhasil dibuat. Tambahkan obat dan jadwal konsumsi.');
        redirect('/doctor/therapies/' . $therapyId);
    }

    public function therapyDetail(string $therapyId): void
    {
        $pdo = Database::connection();
        $doctor = $this->requireDoctor($pdo);
        $therapy = (new TherapyRepository($pdo))->findForDoctor((int) $therapyId, (int) $doctor['user_id']);
        if ($therapy === null) {
            Response::setStatus(404);
            View::render('public/error', ['title' => 'Terapi tidak ditemukan', 'message' => 'Terapi tidak tersedia untuk pasien yang ditugaskan.']);
            return;
        }

        $medicationRepository = new MedicationRepository($pdo);
        $medications = $medicationRepository->forTherapy((int) $therapy['id']);
        $catalogMedications = $medicationRepository->catalog();
        foreach ($medications as &$medication) {
            $medication['schedules'] = $medicationRepository->schedulesForTherapyMedication((int) $medication['therapy_medication_id']);
        }
        unset($medication);
        View::render('doctor/therapy-detail', [
            'therapy' => $therapy,
            'medications' => $medications,
            'catalogMedications' => $catalogMedications,
        ]);
    }

    public function updateTherapy(string $therapyId): void
    {
        $pdo = Database::connection();
        $doctor = $this->requireDoctor($pdo);
        $therapyRepository = new TherapyRepository($pdo);
        $therapy = $therapyRepository->findForDoctor((int) $therapyId, (int) $doctor['user_id']);
        if ($therapy === null) {
            flash('error', 'Terapi tidak ditemukan.');
            redirect('/doctor/patients');
        }
        $data = $this->validatedTherapyData(Request::current()->postData(), true);
        if (isset($data['error'])) {
            flash('error', $data['error']);
            redirect('/doctor/therapies/' . $therapyId);
        }

        try {
            $pdo->beginTransaction();
            if ($therapyRepository->hasChildDataOutsideRange((int) $therapyId, $data['start_date'], $data['end_date'])) {
                $pdo->rollBack();
                flash('error', 'Rentang terapi tidak dapat mempersempit periode obat atau jadwal yang sudah tersimpan. Buat terapi baru untuk perubahan regimen.');
                redirect('/doctor/therapies/' . $therapyId);
            }
            $therapyRepository->update((int) $therapyId, (int) $doctor['user_id'], $data);
            (new AuditLogRepository($pdo))->record((int) $doctor['user_id'], 'therapy_updated', 'therapy', (int) $therapyId, 'Therapy information updated; clinical field values are omitted from the audit description.');
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Logger::error('Therapy update failed.', ['exception' => get_class($exception), 'code' => $exception->getCode()]);
            flash('error', 'Informasi terapi belum dapat diperbarui. Coba lagi.');
            redirect('/doctor/therapies/' . $therapyId);
        }
        flash('success', 'Informasi terapi berhasil diperbarui.');
        redirect('/doctor/therapies/' . $therapyId);
    }

    public function addMedication(string $therapyId): void
    {
        $pdo = Database::connection();
        $doctor = $this->requireDoctor($pdo);
        $therapy = (new TherapyRepository($pdo))->findForDoctor((int) $therapyId, (int) $doctor['user_id']);
        if ($therapy === null) {
            flash('error', 'Terapi tidak ditemukan.');
            redirect('/doctor/patients');
        }
        if ($therapy['status'] !== 'active' || ($therapy['end_date'] !== null && $therapy['end_date'] < date('Y-m-d'))) {
            flash('info', 'Obat hanya dapat ditambahkan ke terapi yang aktif.');
            redirect('/doctor/therapies/' . $therapyId);
        }

        $medicationId = filter_var(Request::current()->post('medication_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $data = [
            'dosage' => is_string(Request::current()->post('dosage')) ? trim(Request::current()->post('dosage')) : '',
            'instructions' => is_string(Request::current()->post('instructions')) ? trim(Request::current()->post('instructions')) : '',
            'frequency' => is_string(Request::current()->post('frequency')) ? Request::current()->post('frequency') : '',
            'start_date' => is_string(Request::current()->post('start_date')) ? Request::current()->post('start_date') : '',
            'end_date' => is_string(Request::current()->post('end_date')) ? Request::current()->post('end_date') : '',
        ];
        $errors = [
            $medicationId === false ? 'Pilih obat dari katalog.' : null,
            Validator::text($data['dosage'], 'Dosis', 100),
            Validator::text($data['instructions'], 'Instruksi penggunaan', 2000, false),
            Validator::oneOf($data['frequency'], ['daily', 'weekly'], 'Frekuensi'),
            Validator::date($data['start_date'], 'Tanggal mulai'),
            Validator::date($data['end_date'], 'Tanggal selesai', false),
        ];
        $error = $this->firstError($errors);
        if ($error === null && $data['start_date'] < date('Y-m-d')) {
            $error = 'Tanggal mulai penggunaan obat tidak boleh berada di masa lalu.';
        }
        if ($error === null && $data['start_date'] < $therapy['start_date']) {
            $error = 'Tanggal mulai obat harus berada dalam periode terapi.';
        }
        if ($error === null && $data['end_date'] !== '' && $data['end_date'] < $data['start_date']) {
            $error = 'Tanggal selesai harus sama atau setelah tanggal mulai.';
        }
        if ($error === null && $therapy['end_date'] !== null
            && ($data['start_date'] > $therapy['end_date'] || ($data['end_date'] !== '' && $data['end_date'] > $therapy['end_date']))) {
            $error = 'Periode penggunaan obat harus berada di dalam periode terapi.';
        }
        if ($error !== null) {
            flash('error', $error);
            redirect('/doctor/therapies/' . $therapyId);
        }

        $data['end_date'] = $data['end_date'] ?: null;
        try {
            $pdo->beginTransaction();
            $therapyMedicationId = (new MedicationRepository($pdo))->addToTherapy((int) $therapy['id'], (int) $medicationId, $data);
            (new AuditLogRepository($pdo))->record((int) $doctor['user_id'], 'medication_added', 'therapy_medication', $therapyMedicationId, 'Medication from the master catalog added to an authorized therapy.');
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Logger::error('Medication could not be attached to therapy.', ['exception' => get_class($exception), 'code' => $exception->getCode()]);
            flash('error', 'Obat belum dapat ditambahkan. Pastikan obat masih tersedia di katalog.');
            redirect('/doctor/therapies/' . $therapyId);
        }
        flash('success', 'Obat berhasil ditambahkan. Atur jadwal konsumsi berikutnya.');
        redirect('/doctor/therapies/' . $therapyId);
    }

    public function addSchedules(string $therapyId, string $therapyMedicationId): void
    {
        $pdo = Database::connection();
        $doctor = $this->requireDoctor($pdo);
        $therapy = (new TherapyRepository($pdo))->findForDoctor((int) $therapyId, (int) $doctor['user_id']);
        $medications = new MedicationRepository($pdo);
        $medicationId = (int) $therapyMedicationId;
        $medicationPlan = $therapy === null ? null : $medications->findForTherapy($medicationId, (int) $therapy['id']);
        if ($therapy === null || $therapy['status'] !== 'active'
            || ($therapy['end_date'] !== null && $therapy['end_date'] < date('Y-m-d'))
            || $medicationPlan === null) {
            flash('error', 'Obat terapi tidak ditemukan.');
            redirect('/doctor/patients');
        }

        $startDate = is_string(Request::current()->post('start_date')) ? Request::current()->post('start_date') : '';
        $endDate = is_string(Request::current()->post('end_date')) ? Request::current()->post('end_date') : '';
        if (Validator::date($startDate, 'Tanggal mulai') !== null || Validator::date($endDate, 'Tanggal akhir') !== null) {
            flash('error', 'Rentang tanggal jadwal tidak valid.');
            redirect('/doctor/therapies/' . $therapyId);
        }
        if ($endDate < $startDate || $startDate < date('Y-m-d') || $startDate < $therapy['start_date']
            || $startDate < $medicationPlan['start_date']
            || ($therapy['end_date'] !== null && $endDate > $therapy['end_date'])
            || ($medicationPlan['end_date'] !== null && $endDate > $medicationPlan['end_date'])) {
            flash('error', 'Jadwal harus berada di dalam periode terapi dan penggunaan obat.');
            redirect('/doctor/therapies/' . $therapyId);
        }

        $frequencyValue = Request::current()->post('frequency');
        $frequency = is_string($frequencyValue) ? $frequencyValue : '';
        if (Validator::oneOf($frequency, ['daily', 'weekly'], 'Frekuensi') !== null) {
            flash('error', 'Pilih frekuensi jadwal yang valid.');
            redirect('/doctor/therapies/' . $therapyId);
        }
        $weekdaysValue = Request::current()->post('weekdays');
        $weekdays = is_array($weekdaysValue) ? $weekdaysValue : [];
        $submittedTimes = Request::current()->post('times');
        if (!is_array($submittedTimes)) {
            flash('error', 'Daftar waktu jadwal tidak valid.');
            redirect('/doctor/therapies/' . $therapyId);
        }
        $times = [];
        foreach ($submittedTimes as $time) {
            if (!is_string($time)) {
                flash('error', 'Format salah satu waktu jadwal tidak valid.');
                redirect('/doctor/therapies/' . $therapyId);
            }
            $time = trim($time);
            if ($time !== '') {
                $times[] = $time;
            }
        }
        try {
            $config = require MEDTRACK_ROOT . '/config/app.php';
            if (count($times) > (int) $config['max_daily_schedule_times']) {
                throw new InvalidArgumentException('Jumlah waktu konsumsi melebihi batas ' . $config['max_daily_schedule_times'] . '.');
            }
            $schedules = ScheduleBuilder::build($startDate, $endDate, $frequency, $weekdays, $times, (int) $config['schedule_generation_limit_days']);
            if ($schedules === []) {
                throw new InvalidArgumentException('Jadwal tidak berisi tanggal yang dipilih.');
            }
            $frequencyTimes = array_values(array_unique(array_map('trim', $times)));
            sort($frequencyTimes, SORT_STRING);
            $frequencyLabel = 'daily@' . implode(',', $frequencyTimes);
            if ($frequency === 'weekly') {
                $frequencyDays = array_values(array_unique(array_filter(
                    array_map('intval', $weekdays),
                    static fn (int $day): bool => $day >= 1 && $day <= 7
                )));
                sort($frequencyDays, SORT_NUMERIC);
                $frequencyLabel = 'weekly:' . implode(',', $frequencyDays) . '@' . implode(',', $frequencyTimes);
            }
            $pdo->beginTransaction();
            $created = (new ScheduleRepository($pdo))->createMany(
                $medicationId,
                $schedules,
                $frequencyLabel
            );
            if ($created > 0) {
                (new AuditLogRepository($pdo))->record((int) $doctor['user_id'], 'schedule_created', 'therapy_medication', $medicationId, 'Medication schedule rows created: ' . $created . '.');
            }
            $pdo->commit();
            flash('success', $created > 0 ? "{$created} jadwal berhasil dibuat." : 'Jadwal tersebut sudah tersedia.');
        } catch (InvalidArgumentException $exception) {
            flash('error', $exception->getMessage());
        } catch (Throwable $exception) {
            Logger::error('Schedule creation failed.', ['exception' => get_class($exception), 'code' => $exception->getCode()]);
            flash('error', 'Jadwal belum dapat disimpan. Coba lagi.');
        }
        redirect('/doctor/therapies/' . $therapyId);
    }

    private function requireDoctor(\PDO $pdo): array
    {
        $doctor = (new DoctorRepository($pdo))->findForUser((int) current_user_id());
        if ($doctor === null) {
            Response::setStatus(403);
            View::render('public/error', ['title' => 'Profil dokter tidak tersedia', 'message' => 'Hubungi Admin untuk memeriksa profil akun dokter.']);
            exit;
        }
        return $doctor;
    }

    private function validatedTherapyData(array $input, bool $includeStatus): array
    {
        $data = [
            'therapy_name' => is_string($input['therapy_name'] ?? null) ? trim($input['therapy_name']) : '',
            'description' => is_string($input['description'] ?? null) ? trim($input['description']) : '',
            'start_date' => is_string($input['start_date'] ?? null) ? $input['start_date'] : '',
            'end_date' => is_string($input['end_date'] ?? null) ? $input['end_date'] : '',
            'status' => is_string($input['status'] ?? null) ? $input['status'] : 'active',
        ];
        $errors = [
            Validator::text($data['therapy_name'], 'Nama terapi', 150),
            Validator::text($data['description'], 'Keterangan', 2000, false),
            Validator::date($data['start_date'], 'Tanggal mulai'),
            Validator::date($data['end_date'], 'Tanggal selesai', false),
        ];
        $error = $this->firstError($errors);
        if ($error !== null) {
            return ['error' => $error];
        }
        if ($data['end_date'] !== '' && $data['end_date'] < $data['start_date']) {
            return ['error' => 'Tanggal selesai harus sama atau setelah tanggal mulai.'];
        }
        if ($data['end_date'] !== '' && $data['end_date'] < date('Y-m-d') && $data['status'] === 'active') {
            return ['error' => 'Terapi dengan tanggal selesai yang sudah lewat harus ditandai selesai atau dibatalkan.'];
        }
        if ($includeStatus && Validator::oneOf($data['status'], ['active', 'completed', 'cancelled'], 'Status terapi') !== null) {
            return ['error' => 'Pilih status terapi yang valid.'];
        }
        $data['end_date'] = $data['end_date'] ?: null;
        return $data;
    }

    private function firstError(array $errors): ?string
    {
        foreach ($errors as $error) {
            if ($error !== null) {
                return $error;
            }
        }
        return null;
    }
}
