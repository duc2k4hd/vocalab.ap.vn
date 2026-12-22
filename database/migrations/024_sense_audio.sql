CREATE TABLE IF NOT EXISTS sense_audio_mappings (
 source_id VARCHAR(64) NOT NULL,
 sense_id BIGINT NOT NULL,
 accent CHAR(2) NOT NULL,
 voice VARCHAR(100) NOT NULL,
 spoken_text VARCHAR(300) NOT NULL,
 ipa VARCHAR(100) NOT NULL DEFAULT '',
 review_note VARCHAR(500) NOT NULL,
 approved BOOLEAN NOT NULL DEFAULT 0,
 editor_id BIGINT UNSIGNED,
 updated_at DATETIME NOT NULL,
 PRIMARY KEY(source_id,sense_id,accent),
 FOREIGN KEY(source_id,sense_id) REFERENCES word_senses(source_id,id),
 FOREIGN KEY(editor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS tts_daily_usage (
 usage_day DATE PRIMARY KEY,
 requests INT UNSIGNED NOT NULL DEFAULT 0,
 characters INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;
