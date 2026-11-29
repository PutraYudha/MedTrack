<?php
declare(strict_types=1);

define('MEDTRACK_ROOT', dirname(__DIR__));

require MEDTRACK_ROOT . '/app/Core/Environment.php';
\MedTrack\Core\Environment::load(MEDTRACK_ROOT . '/.env');
require MEDTRACK_ROOT . '/app/Core/Database.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'MedTrack\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $file = MEDTRACK_ROOT . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

use MedTrack\Core\Database;
use MedTrack\Repositories\AssignmentRepository;
use MedTrack\Repositories\AuditLogRepository;
use MedTrack\Repositories\MedicationRepository;
use MedTrack\Repositories\ScheduleRepository;
use MedTrack\Repositories\TherapyRepository;
use MedTrack\Repositories\UserRepository;
use MedTrack\Services\ScheduleBuilder;
use MedTrack\Services\Validator;

const DEMO_MEDICATION_NAME = 'DEMO - Item Simulasi MedTrack';
const DEMO_THERAPY_NAME = 'DEMO - Latihan Pemantauan';
const DEMO_NOTICE = 'Data simulasi untuk demonstrasi aplikasi. Bukan instruksi atau catatan konsumsi nyata.';
const DEMO_SCHEDULE_TIMES = ['06:00', '23:30'];

/** @return array<string, mixed>|null */
function findDemoAccount(PDO $pdo, array $account, string $roleName): ?array
{
    $statement = $pdo->prepare(
        'SELECT u.id, u.username, u.email, u.name, u.status, r.role_name
         FROM users u JOIN roles r ON r.id = u.role_id
         WHERE u.username = :username OR u.email = :email
         LIMIT 1'
    );
    $statement->execute(['username' => $account['username'], 'email' => $account['email']]);
    $existing = $statement->fetch();
    if ($existing === false) {
        return null;
    }

    if ($existing['username'] !== $account['username']
        || $existing['email'] !== $account['email']
        || $existing['role_name'] !== $roleName) {
        throw new RuntimeException('Demo account identifiers are already used by another account.');
    }
    if ($existing['status'] !== 'active') {
        throw new RuntimeException('A demo account exists but is inactive. Activate it from the Admin dashboard first.');
    }

    return $existing;
}

function createDemoAccount(PDO $pdo, UserRepository $users, array $account): array
{
    $existing = findDemoAccount($pdo, $account, $account['role_name']);
    if ($existing !== null) {
        $profileTable = $account['role_name'] === 'doctor' ? 'doctors' : 'patients';
        $profileStatement = $pdo->prepare("SELECT id FROM {$profileTable} WHERE user_id = :user_id LIMIT 1");
        $profileStatement->execute(['user_id' => $existing['id']]);
        $profileId = $profileStatement->fetchColumn();
        if ($profileId === false) {
            throw new RuntimeException('A demo account is missing its required role profile.');
        }

        return [
            'user_id' => (int) $existing['id'],
            'profile_id' => (int) $profileId,
            'created' => false,
            'password' => null,
            'username' => $existing['username'],
        ];
    }

    $password = rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');
    $validationErrors = array_filter([
        Validator::username($account['username']),
        Validator::email($account['email']),
        Validator::text($account['full_name'], 'Nama akun demo', 150),
        Validator::password($password),
    ]);
    if ($validationErrors !== []) {
        throw new RuntimeException('Demo account configuration failed validation.');
    }

    $userId = $users->create([
        'username' => $account['username'],
        'email' => $account['email'],
        'full_name' => $account['full_name'],
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'role_name' => $account['role_name'],
        'doctor_code' => $account['doctor_code'] ?? null,
        'patient_code' => $account['patient_code'] ?? null,
        'birth_date' => $account['birth_date'] ?? null,
        'gender' => $account['gender'] ?? null,
    ]);

    $profileTable = $account['role_name'] === 'doctor' ? 'doctors' : 'patients';
    $profileStatement = $pdo->prepare("SELECT id FROM {$profileTable} WHERE user_id = :user_id LIMIT 1");
    $profileStatement->execute(['user_id' => $userId]);
    $profileId = $profileStatement->fetchColumn();
    if ($profileId === false) {
        throw new RuntimeException('Could not create the demo account profile.');
    }

    return [
        'user_id' => $userId,
        'profile_id' => (int) $profileId,
        'created' => true,
        'password' => $password,
        'username' => $account['username'],
    ];
}

$newPasswords = [];

try {
    $pdo = Database::connection();
    $config = require MEDTRACK_ROOT . '/config/app.php';
    $timezone = new DateTimeZone((string) $config['timezone']);
    $today = new DateTimeImmutable('today', $timezone);
    $startDate = $today->modify('-7 days')->format('Y-m-d');
    $endDate = $today->modify('+14 days')->format('Y-m-d');

    $pdo->beginTransaction();
    $adminStatement = $pdo->query(
        "SELECT u.id, u.username FROM users u JOIN roles r ON r.id = u.role_id
         WHERE r.role_name = 'admin' AND u.status = 'active' ORDER BY u.id LIMIT 1"
    );
    $admin = $adminStatement->fetch();
    if ($admin === false) {
        throw new RuntimeException('An active Admin account is required to prepare the demo.');
    }
    $adminUserId = (int) $admin['id'];

    $users = new UserRepository($pdo);
    $doctor = createDemoAccount($pdo, $users, [
        'username' => 'demo.dokter',
        'email' => 'demo.dokter@medtrack.test',
        'full_name' => 'Dokter Demo',
        'role_name' => 'doctor',
        'doctor_code' => 'DOK-DEMO-001',
    ]);
    if ($doctor['created']) {
        $newPasswords['Dokter'] = $doctor['password'];
    }

    $patient = createDemoAccount($pdo, $users, [
        'username' => 'demo.pasien',
        'email' => 'demo.pasien@medtrack.test',
        'full_name' => 'Pasien Demo',
        'role_name' => 'patient',
        'patient_code' => 'PAS-DEMO-001',
        'birth_date' => '1998-01-01',
        'gender' => 'Tidak disebutkan',
    ]);
    if ($patient['created']) {
        $newPasswords['Pasien'] = $patient['password'];
    }

    $audit = new AuditLogRepository($pdo);
    foreach ([['Dokter', $doctor], ['Pasien', $patient]] as [$roleLabel, $account]) {
        if ($account['created']) {
            $audit->record($adminUserId, 'demo_account_created', 'user', $account['user_id'], "Created the {$roleLabel} demo account.");
        }
    }

    $assignmentRepository = new AssignmentRepository($pdo);
    $assignmentId = $assignmentRepository->assign($doctor['profile_id'], $patient['profile_id'], $adminUserId);
    if ($assignmentId !== null) {
        $audit->record($adminUserId, 'demo_assignment_created', 'doctor_patient', $assignmentId, 'Assigned the demo Doctor to the demo Patient.');
    }

    $medications = new MedicationRepository($pdo);
    $medicationStatement = $pdo->prepare('SELECT id FROM medications WHERE medication_name = :name ORDER BY id LIMIT 1');
    $medicationStatement->execute(['name' => DEMO_MEDICATION_NAME]);
    $medicationId = $medicationStatement->fetchColumn();
    if ($medicationId === false) {
        $medicationId = $medications->createCatalog([
            'medication_name' => DEMO_MEDICATION_NAME,
            'description' => DEMO_NOTICE,
        ]);
        $audit->record($adminUserId, 'demo_medication_created', 'medication', (int) $medicationId, 'Added the clearly labeled demo catalog item.');
    }
    $medicationId = (int) $medicationId;

    $therapyStatement = $pdo->prepare(
        'SELECT id, status FROM therapies
         WHERE patient_id = :patient_id AND doctor_id = :doctor_id AND therapy_name = :therapy_name
         ORDER BY id LIMIT 1'
    );
    $therapyStatement->execute([
        'patient_id' => $patient['profile_id'],
        'doctor_id' => $doctor['profile_id'],
        'therapy_name' => DEMO_THERAPY_NAME,
    ]);
    $therapy = $therapyStatement->fetch();
    if ($therapy !== false && $therapy['status'] !== 'active') {
        throw new RuntimeException('The demo therapy exists but is not active. Review its status before reseeding.');
    }

    $therapies = new TherapyRepository($pdo);
    $therapyCreated = $therapy === false;
    $therapyId = $therapyCreated
        ? $therapies->create($patient['profile_id'], $doctor['profile_id'], [
            'therapy_name' => DEMO_THERAPY_NAME,
            'description' => DEMO_NOTICE,
            'start_date' => $startDate,
            'end_date' => '',
        ])
        : (int) $therapy['id'];
    if ($therapyCreated) {
        $audit->record($adminUserId, 'demo_therapy_created', 'therapy', $therapyId, 'Created the demo therapy and schedule exercise.');
    }

    $therapyMedicationStatement = $pdo->prepare(
        'SELECT id FROM therapy_medications WHERE therapy_id = :therapy_id AND medication_id = :medication_id ORDER BY id LIMIT 1'
    );
    $therapyMedicationStatement->execute(['therapy_id' => $therapyId, 'medication_id' => $medicationId]);
    $therapyMedicationId = $therapyMedicationStatement->fetchColumn();
    if ($therapyMedicationId === false) {
        $therapyMedicationId = $medications->addToTherapy($therapyId, $medicationId, [
            'dosage' => 'Simulasi',
            'instructions' => DEMO_NOTICE,
            'frequency' => 'daily',
            'start_date' => $startDate,
            'end_date' => '',
        ]);
    }
    $therapyMedicationId = (int) $therapyMedicationId;

    $scheduleRows = ScheduleBuilder::build($startDate, $endDate, 'daily', [], DEMO_SCHEDULE_TIMES, 366);
    (new ScheduleRepository($pdo))->createMany($therapyMedicationId, $scheduleRows, 'daily@' . implode(',', DEMO_SCHEDULE_TIMES));

    $scheduleStatement = $pdo->prepare(
        'SELECT id, schedule_date, schedule_time FROM medication_schedules
         WHERE therapy_medication_id = :therapy_medication_id
           AND schedule_date BETWEEN :start_date AND :end_date
         ORDER BY schedule_date, schedule_time'
    );
    $scheduleStatement->execute([
        'therapy_medication_id' => $therapyMedicationId,
        'start_date' => $startDate,
        'end_date' => $endDate,
    ]);
    $insertLog = $pdo->prepare(
        'INSERT IGNORE INTO medication_logs (schedule_id, patient_id, status, confirmed_at, notes)
         VALUES (:schedule_id, :patient_id, :status, :confirmed_at, :notes)'
    );
    foreach ($scheduleStatement->fetchAll() as $schedule) {
        $scheduleDate = new DateTimeImmutable($schedule['schedule_date'], $timezone);
        if ($scheduleDate >= $today) {
            continue;
        }

        $daysAgo = (int) $scheduleDate->diff($today)->days;
        $timeIndex = $schedule['schedule_time'] === '06:00:00' ? 0 : 1;
        $status = ($daysAgo + $timeIndex) % 5 === 0 ? 'skipped' : 'taken';
        $confirmedAt = new DateTimeImmutable($schedule['schedule_date'] . ' ' . $schedule['schedule_time'], $timezone)
            ->add(new DateInterval('PT10M'));
        $insertLog->execute([
            'schedule_id' => (int) $schedule['id'],
            'patient_id' => $patient['profile_id'],
            'status' => $status,
            'confirmed_at' => $confirmedAt->format('Y-m-d H:i:s'),
            'notes' => DEMO_NOTICE,
        ]);
    }

    $pdo->commit();

    fwrite(STDOUT, "Data demo MedTrack berhasil disiapkan.\n");
    fwrite(STDOUT, 'Admin tersedia: ' . $admin['username'] . " (password tidak diubah).\n");
    foreach ([['Dokter', $doctor], ['Pasien', $patient]] as [$roleLabel, $account]) {
        fwrite(STDOUT, "{$roleLabel}: {$account['username']} — " . ($account['created'] ? 'akun baru' : 'akun demo sudah ada') . "\n");
        if ($account['created']) {
            fwrite(STDOUT, "Password {$roleLabel}: {$newPasswords[$roleLabel]}\n");
        }
    }
    fwrite(STDOUT, "Isi demo: penugasan, item katalog simulasi, terapi, jadwal, riwayat campuran, dan audit log.\n");
    fwrite(STDOUT, "Simpan password baru sekarang; skrip hanya menampilkannya saat akun pertama dibuat.\n");
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Gagal menyiapkan data demo. Periksa konfigurasi database dan konflik username/email/kode demo. Tidak ada perubahan parsial yang disimpan.\n");
    exit(1);
} finally {
    foreach ($newPasswords as &$password) {
        $password = '';
    }
    unset($password);
}
