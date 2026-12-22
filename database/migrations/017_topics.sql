CREATE TABLE topics (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 slug VARCHAR(100) NOT NULL UNIQUE,
 title VARCHAR(150) NOT NULL,
 description VARCHAR(500) NOT NULL DEFAULT ''
) ENGINE=InnoDB;
CREATE TABLE sense_topic_reviews (
 source_id VARCHAR(64) NOT NULL,sense_id BIGINT NOT NULL,
 editor_id BIGINT UNSIGNED NULL,reviewed_at DATETIME NOT NULL,
 PRIMARY KEY(source_id,sense_id),
 FOREIGN KEY(source_id,sense_id) REFERENCES word_senses(source_id,id) ON DELETE CASCADE,
 FOREIGN KEY(editor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE sense_topics (
 source_id VARCHAR(64) NOT NULL,sense_id BIGINT NOT NULL,topic_id BIGINT UNSIGNED NOT NULL,
 provenance VARCHAR(500) NOT NULL,editor_id BIGINT UNSIGNED NULL,updated_at DATETIME NOT NULL,
 PRIMARY KEY(source_id,sense_id,topic_id),
 FOREIGN KEY(source_id,sense_id) REFERENCES word_senses(source_id,id) ON DELETE CASCADE,
 FOREIGN KEY(topic_id) REFERENCES topics(id),
 FOREIGN KEY(editor_id) REFERENCES users(id) ON DELETE SET NULL,
 INDEX ix_topic_source(topic_id,source_id,sense_id)
) ENGINE=InnoDB;
