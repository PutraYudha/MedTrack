<?php
declare(strict_types=1);

namespace MedTrack\Controllers;

use MedTrack\Core\Database;
use MedTrack\Core\Logger;
use MedTrack\Core\Request;
use MedTrack\Core\Response;
use MedTrack\Core\View;
use MedTrack\Repositories\AssignmentRepository;
use MedTrack\Repositories\AuditLogRepository;
use MedTrack\Repositories\DoctorRepository;
use MedTrack\Repositories\MedicationRepository;
use MedTrack\Repositories\PatientRepository;
use MedTrack\Repositories\UserRepository;
use MedTrack\Services\Validator;
use PDO;
use Throwable;

final class AdminController
{
    public function dashboard(): void
    {
        $pdo = Database::connection();
        $counts = $pdo->query(
            "SELECT r.role_name, COUNT(u.id) AS total,
                    SUM(CASE WHEN u.status = 'active' THEN 1 ELSE 0 END) AS active_total
             FROM roles r LEFT JOIN users u ON u.role_id = r.id
             GROUP BY r.id, r.role_name ORDER BY r.id"
        )->fetchAll();
        View::render('admin/dashboard', [
            'counts' => $counts,
            'recentLogs' => (new AuditLogRepository($pdo))->recent(8),
        ]);
    }

    public function users(): void
    {
        View::render('admin/users', ['users' => (new UserRepository(Database::connection()))->all()]);
    }

    public function roles(): void
    {
        $roles = Database::connection()->query(
            'SELECT role_name, description, created_at FROM roles ORDER BY id'
        )->fetchAll();
        View::render('admin/roles', ['roles' => $roles]);
    }

    public function medications(): void
    {
        View::render('admin/medications', [
            'medications' => (new MedicationRepository(Database::connection()))->catalog(),
        ]);
    }

    public function storeMedication(): void
    {
        $data = $this->validatedMedicationData(Request::current()->postData());
        if (isset($data['errors'])) {
            flash('error', implode(' ', $data['errors']));
            redirect('/admin/medications');
        }

        $pdo = Database::connection();
        $medications = new MedicationRepository($pdo);
        if ($medications->catalogNameExists($data['medication_name'])) {
            flash('error', 'Nama obat sudah ada di katalog. Pilih atau ubah data obat yang tersedia.');
            redirect('/admin/medications');
        }

        try {
            $pdo->beginTransaction();
            $medicationId = $medications->createCatalog($data);
            (new AuditLogRepository($pdo))->record(current_user_id(), 'medication_catalog_created', 'medication', $medicationId, 'Medication catalog entry added.');
            $pdo->commit();
            flash('success', 'Data obat berhasil ditambahkan ke katalog.');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Logger::error('Medication catalog creation failed.', ['exception' => get_class($exception), 'code' => $exception->getCode()]);
            flash('error', 'Data obat belum dapat ditambahkan. Periksa kembali nama obat.');
        }
        redirect('/admin/medications');
    }

    public function updateMedication(string $medicationId): void
    {
        $id = filter_var($medicationId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            flash('error', 'Data obat tidak ditemukan.');
            redirect('/admin/medications');
        }

        $pdo = Database::connection();
        $medications = new MedicationRepository($pdo);
        if ($medications->findCatalogById((int) $id) === null) {
            flash('error', 'Data obat tidak ditemukan.');
            redirect('/admin/medications');
        }

        $data = $this->validatedMedicationData(Request::current()->postData());
        if (isset($data['errors'])) {
            flash('error', implode(' ', $data['errors']));
            redirect('/admin/medications');
        }
        if ($medications->catalogNameExists($data['medication_name'], (int) $id)) {
            flash('error', 'Nama obat sudah digunakan oleh data katalog lain.');
            redirect('/admin/medications');
        }

        try {
            $pdo->beginTransaction();
            $medications->updateCatalog((int) $id, $data);
            (new AuditLogRepository($pdo))->record(current_user_id(), 'medication_catalog_updated', 'medication', (int) $id, 'Medication catalog entry updated.');
            $pdo->commit();
            flash('success', 'Data obat berhasil diperbarui.');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Logger::error('Medication catalog update failed.', ['exception' => get_class($exception), 'code' => $exception->getCode()]);
            flash('error', 'Data obat belum dapat diperbarui.');
        }
        redirect('/admin/medications');
    }

    public function createUserForm(): void
    {
        View::render('admin/user-form', ['user' => null, 'formTitle' => 'Tambah akun']);
    }

    public function editUserForm(string $userId): void
    {
        $user = (new UserRepository(Database::connection()))->findById((int) $userId);
        if ($user === null) {
            Response::setStatus(404);
            View::render('public/error', ['title' => 'Akun tidak ditemukan', 'message' => 'Akun yang dipilih tidak tersedia.']);
            return;
        }
        View::render('admin/user-form', ['user' => $user, 'formTitle' => 'Ubah akun']);
    }

    public function storeUser(): void
    {
        $pdo = Database::connection();
        $data = $this->validatedUserData(Request::current()->postData(), true);
        if (isset($data['errors'])) {
            flash('error', implode(' ', $data['errors']));
            redirect('/admin/users/create');
        }

        $users = new UserRepository($pdo);
        if ($users->usernameOrEmailExists($data['username'], $data['email'])) {
            flash('error', 'Username atau email sudah digunakan.');
            redirect('/admin/users/create');
        }

        try {
            $pdo->beginTransaction();
            $userId = $users->create($data);
            (new AuditLogRepository($pdo))->record(current_user_id(), 'user_created', 'user', $userId, 'Account created with role ' . $data['role_name'] . '.');
            $pdo->commit();
            flash('success', 'Akun berhasil dibuat.');
            redirect('/admin/users');
        } catch (Throwable $exception) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Logger::error('Account creation failed.', ['exception' => get_class($exception), 'code' => $exception->getCode()]);
            flash('error', 'Akun belum dapat dibuat. Periksa apakah kode pasien/dokter sudah digunakan.');
            redirect('/admin/users/create');
        }
    }

    public function updateUser(string $userId): void
    {
        $pdo = Database::connection();
        $id = (int) $userId;
        $users = new UserRepository($pdo);
        $existingUser = $users->findById($id);
        if ($existingUser === null) {
            flash('error', 'Akun tidak ditemukan.');
            redirect('/admin/users');
        }

        $data = $this->validatedUserData(Request::current()->postData(), false);
        if (isset($data['errors'])) {
            flash('error', implode(' ', $data['errors']));
            redirect('/admin/users/' . $id . '/edit');
        }
        if ($users->usernameOrEmailExists($data['username'], $data['email'], $id)) {
            flash('error', 'Username atau email sudah digunakan akun lain.');
            redirect('/admin/users/' . $id . '/edit');
        }

        $newPasswordValue = Request::current()->post('new_password');
        $newPassword = is_string($newPasswordValue) ? $newPasswordValue : '';
        if ($newPassword !== '' && Validator::password($newPassword) !== null) {
            flash('error', Validator::password($newPassword));
            redirect('/admin/users/' . $id . '/edit');
        }

        try {
            $pdo->beginTransaction();
            $users->update($id, $data);
            if ($newPassword !== '') {
                $users->updatePassword($id, password_hash($newPassword, PASSWORD_DEFAULT));
            }
            $roleChanged = $existingUser['role_name'] !== $data['role_name'];
            (new AuditLogRepository($pdo))->record(
                current_user_id(),
                $roleChanged ? 'user_role_changed' : 'user_updated',
                'user',
                $id,
                $roleChanged
                    ? 'Role changed from ' . $existingUser['role_name'] . ' to ' . $data['role_name'] . '.'
                    : 'Account information updated.'
            );
            $pdo->commit();
            flash('success', 'Informasi akun berhasil diperbarui.');
            redirect('/admin/users');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Logger::error('Account update failed.', ['exception' => get_class($exception), 'code' => $exception->getCode()]);
            flash('error', 'Informasi akun belum dapat diperbarui. Periksa kembali data dan kode profil.');
            redirect('/admin/users/' . $id . '/edit');
        }
    }

    public function updateUserStatus(string $userId): void
    {
        $id = (int) $userId;
        $statusValue = Request::current()->post('status');
        $status = is_string($statusValue) ? $statusValue : '';
        if ($id === current_user_id() && $status === 'inactive') {
            flash('error', 'Kamu tidak dapat menonaktifkan akun yang sedang digunakan.');
            redirect('/admin/users');
        }
        if (!in_array($status, ['active', 'inactive'], true)) {
            flash('error', 'Status akun tidak valid.');
            redirect('/admin/users');
        }

        try {
            $pdo = Database::connection();
            $pdo->beginTransaction();
            (new UserRepository($pdo))->setStatus($id, $status);
            (new AuditLogRepository($pdo))->record(current_user_id(), 'user_status_changed', 'user', $id, 'Account status changed to ' . $status . '.');
            $pdo->commit();
            flash('success', 'Status akun berhasil diperbarui.');
        } catch (Throwable $exception) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($exception->getMessage() !== 'Setidaknya satu akun Admin aktif harus tersedia.') {
                Logger::error('Account status update failed.', ['exception' => get_class($exception), 'code' => $exception->getCode()]);
            }
            flash('error', $exception->getMessage() === 'Setidaknya satu akun Admin aktif harus tersedia.'
                ? $exception->getMessage()
                : 'Status akun belum dapat diperbarui.');
        }
        redirect('/admin/users');
    }

    public function assignments(): void
    {
        $pdo = Database::connection();
        View::render('admin/assignments', [
            'doctors' => (new DoctorRepository($pdo))->allForAssignment(),
            'patients' => (new PatientRepository($pdo))->allForAssignment(),
            'assignments' => (new AssignmentRepository($pdo))->all(),
        ]);
    }

    public function storeAssignment(): void
    {
        $doctorId = filter_var(Request::current()->post('doctor_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $patientId = filter_var(Request::current()->post('patient_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($doctorId === false || $patientId === false) {
            flash('error', 'Pilih dokter dan pasien yang valid.');
            redirect('/admin/assignments');
        }

        try {
            $pdo = Database::connection();
            $pdo->beginTransaction();
            $assignmentId = (new AssignmentRepository($pdo))->assign(
                (int) $doctorId,
                (int) $patientId,
                (int) current_user_id()
            );
            if ($assignmentId !== null) {
                (new AuditLogRepository($pdo))->record(current_user_id(), 'patient_assigned', 'doctor_patient', $assignmentId, 'Doctor-patient access assignment created.');
            }
            $pdo->commit();
            flash($assignmentId !== null ? 'success' : 'info', $assignmentId !== null
                ? 'Penugasan dokter dan pasien berhasil dibuat.'
                : 'Penugasan tersebut sudah tersedia.');
        } catch (Throwable $exception) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Logger::error('Doctor-patient assignment failed.', ['exception' => get_class($exception), 'code' => $exception->getCode()]);
            flash('error', 'Penugasan belum dapat dibuat. Pastikan akun dokter dan pasien aktif.');
        }
        redirect('/admin/assignments');
    }

    public function revokeAssignment(string $assignmentId): void
    {
        $id = filter_var($assignmentId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            flash('error', 'Penugasan tidak ditemukan.');
            redirect('/admin/assignments');
        }

        try {
            $pdo = Database::connection();
            $pdo->beginTransaction();
            if ((new AssignmentRepository($pdo))->revoke((int) $id)) {
                (new AuditLogRepository($pdo))->record(current_user_id(), 'patient_assignment_revoked', 'doctor_patient', (int) $id, 'Doctor-patient access assignment revoked.');
                $revoked = true;
            } else {
                $revoked = false;
            }
            $pdo->commit();
            flash($revoked ? 'success' : 'info', $revoked
                ? 'Akses dokter ke pasien berhasil dicabut. Riwayat terapi tetap tersimpan.'
                : 'Penugasan tersebut sudah tidak aktif.');
        } catch (Throwable $exception) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Logger::error('Doctor-patient assignment revocation failed.', ['exception' => get_class($exception), 'code' => $exception->getCode()]);
            flash('error', 'Akses dokter belum dapat dicabut.');
        }
        redirect('/admin/assignments');
    }

    public function auditLogs(): void
    {
        View::render('admin/audit-logs', [
            'logs' => (new AuditLogRepository(Database::connection()))->recent(150),
        ]);
    }

    public function exportAuditLogs(): void
    {
        $request = Request::current();
        $rawSearch = $request->query('q', '');
        $rawFrom = $request->query('from');
        $rawTo = $request->query('to');
        if (!is_string($rawSearch) || ($rawFrom !== null && !is_string($rawFrom)) || ($rawTo !== null && !is_string($rawTo))) {
            Response::setStatus(400);
            View::render('public/error', ['title' => 'Filter tidak valid', 'message' => 'Periksa filter laporan, lalu coba kembali.']);
            return;
        }
        $search = trim($rawSearch);
        $fromDate = $rawFrom === '' ? null : $rawFrom;
        $toDate = $rawTo === '' ? null : $rawTo;
        foreach ([$fromDate, $toDate] as $date) {
            if ($date !== null && Validator::date($date, 'Tanggal') !== null) {
                Response::setStatus(400);
                View::render('public/error', ['title' => 'Filter tanggal tidak valid', 'message' => 'Pilih rentang tanggal yang benar, lalu coba kembali.']);
                return;
            }
        }
        if ($fromDate !== null && $toDate !== null && $fromDate > $toDate) {
            Response::setStatus(400);
            View::render('public/error', ['title' => 'Rentang tanggal tidak valid', 'message' => 'Tanggal awal harus sama atau sebelum tanggal akhir.']);
            return;
        }

        $config = require MEDTRACK_ROOT . '/config/app.php';
        $logs = (new AuditLogRepository(Database::connection()))->exportRows(
            $search === '' ? null : mb_substr($search, 0, 120),
            $fromDate,
            $toDate,
            (int) $config['export_max_rows']
        );
        Response::csv('medtrack-audit-log.csv', [
            'Waktu', 'Pelaku', 'Aktivitas', 'Jenis objek', 'ID objek', 'Keterangan', 'Alamat IP',
        ], array_map(static fn (array $log): array => [
            $log['created_at'], $log['actor_name'], $log['action'], $log['entity_type'],
            $log['entity_id'], $log['description'], $log['ip_address'],
        ], $logs));
    }

    private function validatedUserData(array $input, bool $includePassword): array
    {
        $errors = [];
        $data = [
            'username' => is_string($input['username'] ?? null) ? trim($input['username']) : '',
            'email' => is_string($input['email'] ?? null) ? mb_strtolower(trim($input['email'])) : '',
            'full_name' => is_string($input['full_name'] ?? null) ? trim($input['full_name']) : '',
            'role_name' => is_string($input['role_name'] ?? null) ? $input['role_name'] : '',
            'patient_code' => is_string($input['patient_code'] ?? null) ? trim($input['patient_code']) : '',
            'doctor_code' => is_string($input['doctor_code'] ?? null) ? trim($input['doctor_code']) : '',
            'birth_date' => is_string($input['birth_date'] ?? null) ? $input['birth_date'] : '',
            'gender' => is_string($input['gender'] ?? null) ? $input['gender'] : '',
        ];

        foreach ([Validator::username($data['username']), Validator::email($data['email']), Validator::text($data['full_name'], 'Nama lengkap', 150)] as $error) {
            if ($error !== null) {
                $errors[] = $error;
            }
        }
        if (Validator::oneOf($data['role_name'], ['admin', 'doctor', 'patient'], 'Role') !== null) {
            $errors[] = 'Pilih role yang valid.';
        }

        if ($includePassword) {
            $password = is_string($input['password'] ?? null) ? $input['password'] : '';
            $passwordError = Validator::password($password);
            if ($passwordError !== null) {
                $errors[] = $passwordError;
            } else {
                $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            }
        }

        if ($data['role_name'] === 'patient') {
            if (!preg_match('/\A[a-zA-Z0-9-]{3,50}\z/', $data['patient_code'])) {
                $errors[] = 'Kode pasien harus terdiri dari 3–50 huruf, angka, atau tanda hubung.';
            }
            if ($data['birth_date'] !== '' && Validator::date($data['birth_date'], 'Tanggal lahir') !== null) {
                $errors[] = 'Tanggal lahir tidak valid.';
            } elseif ($data['birth_date'] !== '' && $data['birth_date'] > date('Y-m-d')) {
                $errors[] = 'Tanggal lahir tidak boleh berada di masa depan.';
            }
            if (!in_array($data['gender'], ['', 'Laki-laki', 'Perempuan', 'Lainnya'], true)) {
                $errors[] = 'Pilihan jenis kelamin tidak valid.';
            }
        }
        if ($data['role_name'] === 'doctor' && !preg_match('/\A[a-zA-Z0-9-]{3,50}\z/', $data['doctor_code'])) {
            $errors[] = 'Kode dokter harus terdiri dari 3–50 huruf, angka, atau tanda hubung.';
        }

        if ($errors !== []) {
            return ['errors' => $errors];
        }
        return $data;
    }

    private function validatedMedicationData(array $input): array
    {
        $data = [
            'medication_name' => is_string($input['medication_name'] ?? null) ? trim($input['medication_name']) : '',
            'description' => is_string($input['description'] ?? null) ? trim($input['description']) : '',
        ];
        $errors = array_values(array_filter([
            Validator::text($data['medication_name'], 'Nama obat', 150),
            Validator::text($data['description'], 'Deskripsi obat', 1000, false),
        ]));

        return $errors === [] ? $data : ['errors' => $errors];
    }
}
