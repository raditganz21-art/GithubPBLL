-- Migrasi Non-Destruktif CompHub (PostgreSQL)
-- Mempertahankan seluruh data users, provider_profiles, categories, events, bookmarks

-- 1. Kolom verifikasi kelembagaan pada provider_profiles
ALTER TABLE provider_profiles
    ADD COLUMN IF NOT EXISTS provider_type VARCHAR(32) NOT NULL DEFAULT 'organisasi',
    ADD COLUMN IF NOT EXISTS verification_document_path VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS verification_document_original_name VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS rejection_reason TEXT NULL,
    ADD COLUMN IF NOT EXISTS verified_at TIMESTAMPTZ NULL,
    ADD COLUMN IF NOT EXISTS verified_by BIGINT NULL;

-- 2. Tabel log pengingat email Brevo (Idempotent & Anti-Duplikat)
CREATE TABLE IF NOT EXISTS bookmark_reminder_logs (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    event_id BIGINT NOT NULL REFERENCES events(id) ON DELETE CASCADE,
    reminder_type VARCHAR(10) NOT NULL CHECK (reminder_type IN ('H-7', 'H-5', 'H-3', 'H-1')),
    target_deadline_date DATE NOT NULL,
    recipient_email VARCHAR(190) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'sent' CHECK (status IN ('sent', 'failed', 'skipped')),
    brevo_message_id VARCHAR(190) NULL,
    http_status_code SMALLINT NULL,
    error_message TEXT NULL,
    sent_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT uq_user_event_reminder_deadline UNIQUE (user_id, event_id, reminder_type, target_deadline_date)
);

CREATE INDEX IF NOT EXISTS idx_reminder_event_deadline
    ON bookmark_reminder_logs (event_id, target_deadline_date);

-- 3. Tabel pencatatan kunjungan & klik detail kegiatan
CREATE TABLE IF NOT EXISTS event_views (
    id BIGSERIAL PRIMARY KEY,
    event_id BIGINT NOT NULL REFERENCES events(id) ON DELETE CASCADE,
    user_id BIGINT NULL REFERENCES users(id) ON DELETE SET NULL,
    visitor_hash CHAR(64) NOT NULL,
    view_date DATE NOT NULL,
    viewed_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE INDEX IF NOT EXISTS idx_event_views_event_date
    ON event_views (event_id, view_date);

CREATE INDEX IF NOT EXISTS idx_event_views_unique_hash
    ON event_views (event_id, visitor_hash, view_date);