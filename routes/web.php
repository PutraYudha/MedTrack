<?php
declare(strict_types=1);

use MedTrack\Controllers\AdminController;
use MedTrack\Controllers\AuthController;
use MedTrack\Controllers\DoctorController;
use MedTrack\Controllers\HomeController;
use MedTrack\Controllers\HealthController;
use MedTrack\Controllers\PatientController;
use MedTrack\Controllers\ProfileController;
use MedTrack\Core\Router;

$router = new Router();
$home = new HomeController();
$health = new HealthController();
$auth = new AuthController();
$admin = new AdminController();
$doctor = new DoctorController();
$patient = new PatientController();
$profile = new ProfileController();

$router->get('/', [$home, 'index']);
$router->get('/health', [$health, 'status']);
$router->get('/login', [$auth, 'showLogin']);
$router->post('/login', [$auth, 'login']);
$router->get('/forgot-password', [$auth, 'showForgotPassword']);
$router->post('/forgot-password', [$auth, 'requestPasswordReset']);
$router->get('/reset-password', [$auth, 'showResetPassword']);
$router->post('/reset-password', [$auth, 'resetPassword']);
$router->post('/logout', [$auth, 'logout']);
$router->get('/profile', [$profile, 'show'], ['admin', 'doctor', 'patient']);

$router->get('/admin', [$admin, 'dashboard'], ['admin']);
$router->get('/admin/users', [$admin, 'users'], ['admin']);
$router->get('/admin/medications', [$admin, 'medications'], ['admin']);
$router->post('/admin/medications', [$admin, 'storeMedication'], ['admin']);
$router->post('/admin/medications/{medicationId}', [$admin, 'updateMedication'], ['admin']);
$router->get('/admin/roles', [$admin, 'roles'], ['admin']);
$router->get('/admin/users/create', [$admin, 'createUserForm'], ['admin']);
$router->post('/admin/users', [$admin, 'storeUser'], ['admin']);
$router->get('/admin/users/{userId}/edit', [$admin, 'editUserForm'], ['admin']);
$router->post('/admin/users/{userId}', [$admin, 'updateUser'], ['admin']);
$router->post('/admin/users/{userId}/status', [$admin, 'updateUserStatus'], ['admin']);
$router->get('/admin/assignments', [$admin, 'assignments'], ['admin']);
$router->post('/admin/assignments', [$admin, 'storeAssignment'], ['admin']);
$router->post('/admin/assignments/{assignmentId}/revoke', [$admin, 'revokeAssignment'], ['admin']);
$router->get('/admin/audit-logs', [$admin, 'auditLogs'], ['admin']);
$router->get('/admin/audit-logs.csv', [$admin, 'exportAuditLogs'], ['admin']);

$router->get('/doctor', [$doctor, 'dashboard'], ['doctor']);
$router->get('/doctor/patients', [$doctor, 'patients'], ['doctor']);
$router->get('/doctor/reports/adherence.csv', [$doctor, 'exportAdherence'], ['doctor']);
$router->get('/doctor/patients/{patientId}', [$doctor, 'patientDetail'], ['doctor']);
$router->get('/doctor/therapies/create', [$doctor, 'createTherapyForm'], ['doctor']);
$router->post('/doctor/therapies', [$doctor, 'storeTherapy'], ['doctor']);
$router->get('/doctor/therapies/{therapyId}', [$doctor, 'therapyDetail'], ['doctor']);
$router->post('/doctor/therapies/{therapyId}', [$doctor, 'updateTherapy'], ['doctor']);
$router->post('/doctor/therapies/{therapyId}/medications', [$doctor, 'addMedication'], ['doctor']);
$router->post('/doctor/therapies/{therapyId}/medications/{therapyMedicationId}/schedules', [$doctor, 'addSchedules'], ['doctor']);

$router->get('/patient', [$patient, 'dashboard'], ['patient']);
$router->get('/patient/schedules', [$patient, 'schedules'], ['patient']);
$router->post('/patient/schedules/{scheduleId}/confirm', [$patient, 'confirmSchedule'], ['patient']);
$router->get('/patient/history', [$patient, 'therapyHistory'], ['patient']);
$router->get('/patient/profile', [$profile, 'show'], ['patient']);

return $router;
