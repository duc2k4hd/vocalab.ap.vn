CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(100) PRIMARY KEY, applied_at DATETIME NOT NULL);
CREATE TABLE IF NOT EXISTS users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, google_sub VARCHAR(255) UNIQUE, email VARCHAR(254) NOT NULL,
 email_verified BOOLEAN NOT NULL DEFAULT 0, name VARCHAR(100) NOT NULL, avatar VARCHAR(500), role VARCHAR(20) NOT NULL DEFAULT 'learner',
 blocked_reason VARCHAR(500), profile JSON NOT NULL, preferences JSON NOT NULL, onboarding_step INT NOT NULL DEFAULT 0,
 tour_version INT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, last_seen_at DATETIME,
 INDEX ix_email(email)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS dictionary_sources (
 id VARCHAR(64) PRIMARY KEY, commit_sha CHAR(40) NOT NULL, checksum CHAR(64) NOT NULL, file_size BIGINT NOT NULL,
 downloaded_at DATETIME NOT NULL, status VARCHAR(20) NOT NULL DEFAULT 'staging', checkpoints JSON NOT NULL,
 audit JSON, active BOOLEAN NOT NULL DEFAULT 0
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS words (
 source_id VARCHAR(64) NOT NULL, id BIGINT NOT NULL, word VARCHAR(500) COLLATE utf8mb4_bin NOT NULL,
 search_key VARCHAR(500) NOT NULL, lang_code VARCHAR(20), kind VARCHAR(30) NOT NULL, raw JSON NOT NULL,
 PRIMARY KEY(source_id,id), INDEX ix_word_search(source_id,search_key(180)),
 FOREIGN KEY(source_id) REFERENCES dictionary_sources(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS definitions (
 source_id VARCHAR(64) NOT NULL, id BIGINT NOT NULL, definition TEXT NOT NULL, pos VARCHAR(100), sub_pos VARCHAR(200),
 definition_lang VARCHAR(20), raw JSON NOT NULL, PRIMARY KEY(source_id,id), FULLTEXT ix_definition(definition),
 FOREIGN KEY(source_id) REFERENCES dictionary_sources(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS word_senses (
 source_id VARCHAR(64) NOT NULL,id BIGINT NOT NULL,word_id BIGINT NOT NULL,definition_id BIGINT NOT NULL,
 example TEXT, raw JSON NOT NULL, PRIMARY KEY(source_id,id),INDEX ix_sense_word(source_id,word_id), INDEX ix_sense_definition(source_id,definition_id),
 FOREIGN KEY(source_id,word_id) REFERENCES words(source_id,id), FOREIGN KEY(source_id,definition_id) REFERENCES definitions(source_id,id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS pronunciations (
 source_id VARCHAR(64) NOT NULL,id BIGINT NOT NULL,word_id BIGINT NOT NULL,ipa VARCHAR(1000) NOT NULL,region VARCHAR(100),raw JSON NOT NULL,
 PRIMARY KEY(source_id,id), INDEX ix_ipa_word(source_id,word_id),FOREIGN KEY(source_id,word_id) REFERENCES words(source_id,id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS import_errors (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,source_id VARCHAR(64) NOT NULL,table_name VARCHAR(40) NOT NULL,external_id BIGINT NOT NULL,
 reason VARCHAR(1000) NOT NULL,raw JSON NOT NULL,UNIQUE(source_id,table_name,external_id),FOREIGN KEY(source_id) REFERENCES dictionary_sources(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS sense_classifications (
 source_id VARCHAR(64) NOT NULL,sense_id BIGINT NOT NULL,cefr_level VARCHAR(10),level_source VARCHAR(200),confidence DECIMAL(5,4) NOT NULL DEFAULT 0,
 classification_method VARCHAR(30) NOT NULL,difficulty_score DECIMAL(8,3) NOT NULL,review_status VARCHAR(30) NOT NULL,
 classifier_version VARCHAR(40) NOT NULL,classified_at DATETIME NOT NULL,reason TEXT NOT NULL,rank_position BIGINT,
 PRIMARY KEY(source_id,sense_id),INDEX ix_rank(source_id,rank_position),FOREIGN KEY(source_id,sense_id) REFERENCES word_senses(source_id,id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS dictionary_overrides (
 source_id VARCHAR(64) NOT NULL,sense_id BIGINT NOT NULL,definition TEXT NOT NULL,reason VARCHAR(500) NOT NULL,editor_id BIGINT UNSIGNED,
 updated_at DATETIME NOT NULL,PRIMARY KEY(source_id,sense_id),FOREIGN KEY(source_id,sense_id) REFERENCES word_senses(source_id,id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS lessons (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,slug VARCHAR(100) NOT NULL,version INT NOT NULL DEFAULT 1,track VARCHAR(60) NOT NULL,
 level VARCHAR(30) NOT NULL,unit_number INT NOT NULL,position INT NOT NULL,title VARCHAR(200) NOT NULL,objective TEXT NOT NULL,
 status VARCHAR(20) NOT NULL DEFAULT 'draft',prerequisite_id BIGINT UNSIGNED,is_checkpoint BOOLEAN NOT NULL DEFAULT 0,
 UNIQUE(slug,version),FOREIGN KEY(prerequisite_id) REFERENCES lessons(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS lesson_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,lesson_id BIGINT UNSIGNED NOT NULL,source_id VARCHAR(64) NOT NULL,sense_id BIGINT NOT NULL,
 position INT NOT NULL,kind VARCHAR(30) NOT NULL,skill VARCHAR(30) NOT NULL,prompt TEXT NOT NULL,payload JSON NOT NULL,
 accepted_answers JSON NOT NULL,explanation TEXT NOT NULL,provenance VARCHAR(500) NOT NULL,
 UNIQUE(lesson_id,position),FOREIGN KEY(lesson_id) REFERENCES lessons(id),FOREIGN KEY(source_id,sense_id) REFERENCES word_senses(source_id,id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS study_sessions (
 id CHAR(36) PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,lesson_id BIGINT UNSIGNED NOT NULL,
 step INT NOT NULL DEFAULT 0,correct INT NOT NULL DEFAULT 0,status VARCHAR(20) NOT NULL DEFAULT 'in_progress',
 state_version INT NOT NULL DEFAULT 0,started_at DATETIME NOT NULL,completed_at DATETIME,
 INDEX ix_sessions(user_id,lesson_id,status),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,FOREIGN KEY(lesson_id) REFERENCES lessons(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS exercise_attempts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,event_id CHAR(36) NOT NULL UNIQUE,session_id CHAR(36) NOT NULL,item_id BIGINT UNSIGNED NOT NULL,
 answer TEXT NOT NULL,result JSON NOT NULL,created_at DATETIME NOT NULL,
 UNIQUE(session_id,item_id),FOREIGN KEY(session_id) REFERENCES study_sessions(id) ON DELETE CASCADE,FOREIGN KEY(item_id) REFERENCES lesson_items(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS user_lesson_progress (
 user_id BIGINT UNSIGNED NOT NULL,lesson_id BIGINT UNSIGNED NOT NULL,completed_at DATETIME NOT NULL,score INT NOT NULL,
 PRIMARY KEY(user_id,lesson_id),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,FOREIGN KEY(lesson_id) REFERENCES lessons(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS review_cards (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,source_id VARCHAR(64) NOT NULL,sense_id BIGINT NOT NULL,
 skill VARCHAR(30) NOT NULL,repetitions INT NOT NULL DEFAULT 0,ease DECIMAL(6,3) NOT NULL DEFAULT 2.5,
 interval_days INT NOT NULL DEFAULT 0,due_at DATETIME NOT NULL,state_version INT NOT NULL DEFAULT 0,lapses INT NOT NULL DEFAULT 0,
 UNIQUE(user_id,source_id,sense_id,skill),INDEX ix_due(user_id,due_at),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(source_id,sense_id) REFERENCES word_senses(source_id,id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS review_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,event_id CHAR(36) NOT NULL UNIQUE,user_id BIGINT UNSIGNED NOT NULL,card_id BIGINT UNSIGNED NOT NULL,
 rating INT NOT NULL,latency_ms INT NOT NULL,skill VARCHAR(30) NOT NULL,scheduler_version VARCHAR(30) NOT NULL,
 before_state JSON NOT NULL,after_state JSON NOT NULL,reviewed_at DATETIME NOT NULL,
 INDEX ix_review_user(user_id,reviewed_at),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,FOREIGN KEY(card_id) REFERENCES review_cards(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS daily_activity (
 user_id BIGINT UNSIGNED NOT NULL,study_day DATE NOT NULL,timezone VARCHAR(60) NOT NULL,attempts INT NOT NULL DEFAULT 0,
 reviews INT NOT NULL DEFAULT 0,lessons INT NOT NULL DEFAULT 0,seconds INT NOT NULL DEFAULT 0,
 PRIMARY KEY(user_id,study_day),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS personal_collections (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,name VARCHAR(100) NOT NULL,
 UNIQUE(user_id,name),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS saved_words (
 user_id BIGINT UNSIGNED NOT NULL,source_id VARCHAR(64) NOT NULL,sense_id BIGINT NOT NULL,collection_id BIGINT UNSIGNED,
 note TEXT NOT NULL,created_at DATETIME NOT NULL,PRIMARY KEY(user_id,source_id,sense_id),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,FOREIGN KEY(collection_id) REFERENCES personal_collections(id) ON DELETE SET NULL,
 FOREIGN KEY(source_id,sense_id) REFERENCES word_senses(source_id,id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS settings (name VARCHAR(100) PRIMARY KEY,value JSON NOT NULL,updated_at DATETIME NOT NULL);
CREATE TABLE IF NOT EXISTS jobs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,kind VARCHAR(60) NOT NULL,payload JSON NOT NULL,dedupe_key VARCHAR(200) UNIQUE,
 status VARCHAR(20) NOT NULL DEFAULT 'queued',attempts INT NOT NULL DEFAULT 0,available_at DATETIME NOT NULL,
 reserved_at DATETIME,last_error VARCHAR(500),INDEX ix_jobs(status,available_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS email_outbox (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,kind VARCHAR(50) NOT NULL,period_key VARCHAR(60) NOT NULL,
 status VARCHAR(20) NOT NULL DEFAULT 'queued',attempts INT NOT NULL DEFAULT 0,available_at DATETIME NOT NULL,sent_at DATETIME,
 message_id VARCHAR(200),last_error VARCHAR(500),UNIQUE(user_id,kind,period_key),INDEX ix_mail(status,available_at),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS unsubscribe_tokens (
 token_hash CHAR(64) PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,purpose VARCHAR(30) NOT NULL,created_at DATETIME NOT NULL,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS ai_requests (
 id CHAR(36) PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,purpose VARCHAR(50) NOT NULL,model VARCHAR(100) NOT NULL,
 status VARCHAR(20) NOT NULL,prompt_tokens INT,completion_tokens INT,estimated_cost DECIMAL(12,6),latency_ms INT,
 created_at DATETIME NOT NULL,INDEX ix_ai_quota(user_id,created_at),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS tutor_messages (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,role VARCHAR(20) NOT NULL,content TEXT NOT NULL,created_at DATETIME NOT NULL,
 INDEX ix_tutor(user_id,id),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS notifications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,title VARCHAR(200) NOT NULL,body TEXT NOT NULL,read_at DATETIME,created_at DATETIME NOT NULL,
 INDEX ix_notifications(user_id,id),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS content_reports (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,source_id VARCHAR(64) NOT NULL,sense_id BIGINT NOT NULL,
 category VARCHAR(40) NOT NULL,message TEXT NOT NULL,status VARCHAR(20) NOT NULL DEFAULT 'open',created_at DATETIME NOT NULL,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS audit_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,actor_id BIGINT UNSIGNED,action VARCHAR(100) NOT NULL,target VARCHAR(200) NOT NULL,
 changes JSON NOT NULL,request_id VARCHAR(40) NOT NULL,created_at DATETIME NOT NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS rate_limits (bucket VARCHAR(200) PRIMARY KEY,hits INT NOT NULL,expires_at DATETIME NOT NULL);
CREATE TABLE IF NOT EXISTS speaking_attempts (
 id CHAR(36) PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,reference_text VARCHAR(500) NOT NULL,path VARCHAR(200) NOT NULL,
 mime VARCHAR(80) NOT NULL,provider VARCHAR(50),result JSON,created_at DATETIME NOT NULL,expires_at DATETIME NOT NULL,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
