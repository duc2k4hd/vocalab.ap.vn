CREATE TABLE IF NOT EXISTS learned_senses (
 user_id BIGINT UNSIGNED NOT NULL,source_id VARCHAR(64) NOT NULL,sense_id BIGINT NOT NULL,first_seen_at DATETIME NOT NULL,
 PRIMARY KEY(user_id,source_id,sense_id),INDEX ix_learned_date(user_id,first_seen_at),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,FOREIGN KEY(source_id,sense_id) REFERENCES word_senses(source_id,id)
) ENGINE=InnoDB;
CREATE INDEX ix_attempt_date ON exercise_attempts(created_at);
