CREATE TABLE offline_packs (
 id CHAR(36) PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 session_id CHAR(36) NOT NULL,
 base_step INT NOT NULL,
 base_version INT NOT NULL,
 item_ids JSON NOT NULL,
 manifest JSON NOT NULL,
 created_at DATETIME NOT NULL,
 expires_at DATETIME NOT NULL,
 revoked_at DATETIME NULL,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (session_id) REFERENCES study_sessions(id) ON DELETE CASCADE,
 INDEX ix_offline_owner_expiry(user_id,expires_at)
) ENGINE=InnoDB;
