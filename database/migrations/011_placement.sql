CREATE TABLE IF NOT EXISTS placement_sessions (
 id CHAR(36) PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,step INT NOT NULL DEFAULT 0,correct INT NOT NULL DEFAULT 0,
 state_version INT NOT NULL DEFAULT 0,status VARCHAR(20) NOT NULL DEFAULT 'in_progress',items JSON NOT NULL,result JSON,
 started_at DATETIME NOT NULL,completed_at DATETIME,INDEX ix_placement_user(user_id,started_at),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS placement_attempts (
 event_id CHAR(36) PRIMARY KEY,session_id CHAR(36) NOT NULL,item_index INT NOT NULL,answer VARCHAR(500) NOT NULL,
 correct BOOLEAN NOT NULL,created_at DATETIME NOT NULL,UNIQUE(session_id,item_index),
 FOREIGN KEY(session_id) REFERENCES placement_sessions(id) ON DELETE CASCADE
) ENGINE=InnoDB;
