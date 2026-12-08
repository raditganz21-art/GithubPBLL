-- Migrasi Non-Destruktif CompHub (Compatible MySQL 8.0+ / MariaDB 10.6+)
-- Menjaga seluruh data users, provider_profiles, categories, events, bookmarks tetap utuh.

-- 1. Penambahan kolom verifikasi kelembagaan pada provider_profiles
ALTER TABLE provider_profiles
    ADD COLUMN IF NOT EXISTS provider_type ENUM('kampus', 'organisasi', 'perusahaan') NOT NULL DEFAULT 'organisasi' AFTER organization_name,
    ADD COLUMN IF NOT EXISTS verification_document_path VARCHAR(255) NULL AFTER provider_type,
    ADD COLUMN IF NOT EXISTS verification_document_original_name VARCHAR(255) NULL AFTER verification_document_path,
    ADD COLUMN IF NOT EXISTS rejection_reason TEXT NULL AFTER verification_status,
    ADD COLUMN IF NOT EXISTS verified_at DATETIME NULL AFTER rejection_reason,
    ADD COLUMN IF NOT EXISTS verified_by BIGINT UNSIGNED NULL AFTER verified_at;

-- 2. Penambahan kolom topic & registration_status pada events (jika belum tersedia)
ALTER TABLE events
    ADD COLUMN IF NOT EXISTS topic VARCHAR(64) NOT NULL DEFAULT 'Umum/Lainnya' AFTER event_type,
    ADD COLUMN IF NOT EXISTS registration_status ENUM('open', 'upcoming', 'closed') NOT NULL DEFAULT 'open' AFTER registration_deadline;

-- 3. Tabel log pengiriman pengingat email Brevo (Idempotent & Anti-Duplikat)
CREATE TABLE IF NOT EXISTS bookmark_reminder_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bookmark_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    event_id BIGINT UNSIGNED NOT NULL,
    reminder_type ENUM('H-7', 'H-5', 'H-3', 'H-1') NOT NULL,
    target_deadline_date DATE NOT NULL,
    recipient_email VARCHAR(190) NOT NULL,
    status ENUM('sent', 'failed', 'skipped') NOT NULL DEFAULT 'sent',
    brevo_message_id VARCHAR(190) NULL,
    http_status_code SMALLINT NULL,
    error_message TEXT NULL,
    sent_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_bookmark_reminder_deadline (bookmark_id, reminder_type, target_deadline_date),
    INDEX idx_reminder_event_deadline (event_id, target_deadline_date),
    INDEX idx_reminder_user (user_id),
    CONSTRAINT fk_reminder_bookmark FOREIGN KEY (bookmark_id) REFERENCES bookmarks(id) ON DELETE CASCADE,
    CONSTRAINT fk_reminder_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_reminder_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel analitik kunjungan detail kegiatan (Total Page Views & Unique Visitors)
CREATE TABLE IF NOT EXISTS event_views (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    visitor_hash CHAR(64) NOT NULL,
    view_date DATE NOT NULL,
    viewed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_event_views_event (event_id, view_date),
    INDEX idx_event_views_unique (event_id, visitor_hash, view_date),
    INDEX idx_event_views_user (user_id),
    CONSTRAINT fk_event_views_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    CONSTRAINT fk_event_views_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;