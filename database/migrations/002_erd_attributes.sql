-- Add ERD attributes while preserving data created with migration 001.

ALTER TABLE roles
    ADD COLUMN description VARCHAR(255) NULL AFTER role_name,
    ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER description;

UPDATE roles
SET description = CASE role_name
    WHEN 'admin' THEN 'Mengelola akun, akses, dan audit log.'
    WHEN 'dokter' THEN 'Mengelola terapi dan jadwal pasien yang ditugaskan.'
    WHEN 'pasien' THEN 'Melihat jadwal dan mengirim konfirmasi konsumsi.'
    ELSE role_name
END
WHERE description IS NULL;

ALTER TABLE doctors
    ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER full_name;

ALTER TABLE doctor_patients
    ADD COLUMN assigned_by BIGINT UNSIGNED NULL AFTER assigned_at,
    ADD KEY idx_assignments_assigned_by (assigned_by),
    ADD CONSTRAINT fk_assignments_assigned_by FOREIGN KEY (assigned_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL;

ALTER TABLE therapy_medications
    ADD COLUMN frequency VARCHAR(100) NULL AFTER instructions,
    ADD COLUMN start_date DATE NULL AFTER frequency,
    ADD COLUMN end_date DATE NULL AFTER start_date,
    ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER end_date,
    ADD CONSTRAINT chk_therapy_medication_dates
        CHECK (start_date IS NULL OR end_date IS NULL OR end_date >= start_date);

ALTER TABLE medication_logs
    ADD COLUMN notes VARCHAR(500) NULL AFTER confirmed_at;
