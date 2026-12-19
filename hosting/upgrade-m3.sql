-- Upgrade an existing M2 database once, after backup.
ALTER TABLE media
 ADD author_id BIGINT UNSIGNED NULL,
 ADD kind VARCHAR(16) NULL,
 ADD name VARCHAR(255) NULL,
 ADD mime VARCHAR(255) NULL,
 ADD bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
 ADD thumb VARCHAR(255) NULL,
 ADD youtube VARCHAR(11) NULL,
 ADD description VARCHAR(500) NULL,
 ADD transcript TEXT NULL,
 ADD permission VARCHAR(255) NULL,
 ADD expires DATE NULL,
 ADD revoked_at TIMESTAMP NULL,
 ADD revoked_by BIGINT UNSIGNED NULL,
 ADD created_at TIMESTAMP NULL,
 ADD CONSTRAINT media_author_id_foreign FOREIGN KEY (author_id) REFERENCES users(id),
 ADD CONSTRAINT media_revoked_by_foreign FOREIGN KEY (revoked_by) REFERENCES users(id),
 ADD INDEX media_school_id_kind_id_index (school_id,kind,id);

CREATE TABLE revision_media (
 revision_id BIGINT UNSIGNED NOT NULL,
 media_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY (revision_id,media_id),
 INDEX revision_media_media_id_revision_id_index (media_id,revision_id),
 CONSTRAINT revision_media_revision_id_foreign FOREIGN KEY (revision_id) REFERENCES revisions(id) ON DELETE CASCADE,
 CONSTRAINT revision_media_media_id_foreign FOREIGN KEY (media_id) REFERENCES media(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO migrations (migration,batch) VALUES ('2026_12_20_000002_media_library',2);
