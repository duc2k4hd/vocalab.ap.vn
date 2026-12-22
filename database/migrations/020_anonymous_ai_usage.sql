ALTER TABLE ai_requests DROP FOREIGN KEY ai_requests_ibfk_1;
ALTER TABLE ai_requests MODIFY COLUMN user_id BIGINT UNSIGNED NULL;
ALTER TABLE ai_requests ADD CONSTRAINT fk_ai_usage_user
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL;
