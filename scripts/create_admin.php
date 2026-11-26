<?php
declare(strict_types=1);

define('MEDTRACK_ROOT', dirname(__DIR__));
require MEDTRACK_ROOT . '/app/Core/Environment.php';
\MedTrack\Core\Environment::load(MEDTRACK_ROOT . '/.env');
require MEDTRACK_ROOT . '/app/Core/Database.php';
require MEDTRACK_ROOT . '/app/Services/Validator.php';
require MEDTRACK_ROOT . '/app/Repositories/AuditLogRepository.php';

use MedTrack\Core\Database;
use MedTrack\Repositories\AuditLogRepository;
use MedTrack\Services\Validator;

$username = trim(getenv('MEDTRACK_INITIAL_ADMIN_USERNAME') ?: '');
$email = mb_strtolower(trim(getenv('MEDTRACK_INITIAL_ADMIN_EMAIL') ?: ''));
$fullName = trim(getenv('MEDTRACK_INITIAL_ADMIN_NAME') ?: '');
$password = getenv('MEDTRACK_INITIAL_ADMIN_PASSWORD') ?: '';

$errors = [
    Validator::username($username),
    Validator::email($email),
    Validator::text($fullName, 'Nama Admin', 150),
    Validator::password($password),
];
$errors = array_values(array_filter($errors));
if ($errors !== []) {
    fwrite(STDERR, "Set MEDTRACK_INITIAL_ADMIN_USERNAME, MEDTRACK_INITIAL_ADMIN_EMAIL, MEDTRACK_INITIAL_ADMIN_NAME, and a password of at least 12 characters in the environment.\n");
    exit(1);
}

try {
    $pdo = Database::connection();
    $statement = $pdo->query("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.role_name = 'admin'");
    if ((int) $statement->fetchColumn() > 0) {
        fwrite(STDERR, "An Admin account already exists. Use the Admin dashboard to manage accounts.\n");
        exit(1);
    }

    $roleStatement = $pdo->prepare("SELECT id FROM roles WHERE role_name = 'admin'");
    $roleStatement->execute();
    $roleId = $roleStatement->fetchColumn();
    if ($roleId === false) {
        fwrite(STDERR, "Roles are not initialized. Import database/medtrack.sql first.\n");
        exit(1);
    }

    $pdo->beginTransaction();
    try {
        $statement = $pdo->prepare(
            "INSERT INTO users (username, email, name, password_hash, role_id, status)
             VALUES (:username, :email, :full_name, :password_hash, :role_id, 'active')"
        );
        $statement->execute([
            'username' => $username,
            'email' => mb_strtolower($email),
            'full_name' => $fullName,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role_id' => (int) $roleId,
        ]);
        $userId = (int) $pdo->lastInsertId();
        (new AuditLogRepository($pdo))->record($userId, 'initial_admin_created', 'user', $userId, 'Initial Admin account created by CLI setup.');
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
    fwrite(STDOUT, "Initial Admin account created. Sign in at /login.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "Admin setup failed. Check database configuration and whether the username/email are already in use.\n");
    exit(1);
} finally {
    unset($password);
}
