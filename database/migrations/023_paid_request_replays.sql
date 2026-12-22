CREATE TABLE IF NOT EXISTS paid_request_replays (
 user_id BIGINT UNSIGNED NOT NULL,
 event_id CHAR(36) NOT NULL,
 purpose VARCHAR(40) NOT NULL,
 input_hash CHAR(64) NOT NULL,
 status VARCHAR(20) NOT NULL DEFAULT 'processing',
 response JSON,
 created_at DATETIME NOT NULL,
 PRIMARY KEY(user_id,event_id),
 INDEX ix_paid_replay_created(created_at),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
