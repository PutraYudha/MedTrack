-- Align an existing 001+002 installation with Tahap 3 SQL Schema MedTrack.
-- Run once with a database administrator after backing up the database.

UPDATE users u
JOIN patients p ON p.user_id = u.id
SET u.full_name = p.full_name
WHERE p.full_name <> '';

UPDATE users u
JOIN doctors d ON d.user_id = u.id
SET u.full_name = d.full_name
WHERE d.full_name <> '';

UPDATE roles SET role_name = 'doctor' WHERE role_name = 'dokter';
UPDATE roles SET role_name = 'patient' WHERE role_name = 'pasien';
UPDATE roles SET description = 'Administrator sistem' WHERE role_name = 'admin';
UPDATE roles SET description = 'Dokter yang mengelola terapi pasien' WHERE role_name = 'doctor';
UPDATE roles SET description = 'Pasien yang memantau jadwal dan konfirmasi konsumsi obat' WHERE role_name = 'patient';

ALTER TABLE roles
    MODIFY created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE users
    CHANGE COLUMN full_name name VARCHAR(150) NOT NULL AFTER role_id,
    MODIFY email VARCHAR(150) NOT NULL AFTER name,
    MODIFY username VARCHAR(50) NOT NULL AFTER email,
    MODIFY password_hash VARCHAR(255) NOT NULL AFTER username,
    MODIFY status ENUM('active', 'inactive') NOT NULL DEFAULT 'active' AFTER password_hash,
    MODIFY created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    MODIFY updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

ALTER TABLE doctors
    DROP COLUMN full_name,
    MODIFY doctor_code VARCHAR(50) NOT NULL,
    MODIFY created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE patients
    DROP COLUMN full_name,
    CHANGE COLUMN birth_date date_of_birth DATE NULL,
    MODIFY patient_code VARCHAR(50) NOT NULL,
    MODIFY created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE doctor_patients
    MODIFY assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE medications
    MODIFY created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE therapies
    CHANGE COLUMN description notes TEXT NULL,
    MODIFY created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    MODIFY updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    DROP INDEX idx_therapies_patient_dates,
    DROP INDEX idx_therapies_doctor_status,
    ADD INDEX idx_therapies_patient_status (patient_id, status),
    ADD INDEX idx_therapies_doctor (doctor_id);

UPDATE therapy_medications tm
JOIN therapies t ON t.id = tm.therapy_id
SET tm.frequency = COALESCE(tm.frequency, 'custom'),
    tm.start_date = COALESCE(tm.start_date, t.start_date);

ALTER TABLE therapy_medications
    MODIFY frequency VARCHAR(100) NOT NULL,
    MODIFY start_date DATE NOT NULL,
    MODIFY created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ADD INDEX idx_therapy_medications_medication (medication_id);

ALTER TABLE medication_schedules
    MODIFY created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE medication_logs
    MODIFY confirmed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    DROP COLUMN created_at;

ALTER TABLE audit_logs
    MODIFY created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    DROP INDEX idx_audit_created_at,
    DROP INDEX idx_audit_user,
    ADD INDEX idx_audit_logs_user_time (user_id, created_at),
    ADD INDEX idx_audit_logs_entity (entity_type, entity_id),
    ADD INDEX idx_audit_logs_created_at (created_at);

-- Login failures expire quickly; rate limiting moves to private filesystem storage.
DROP TABLE login_attempts;
