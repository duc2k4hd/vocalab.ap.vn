ALTER TABLE study_sessions ADD COLUMN selected_items JSON NULL;
INSERT IGNORE INTO learned_senses(user_id,source_id,sense_id,first_seen_at)
 SELECT s.user_id,i.source_id,i.sense_id,MIN(a.created_at)
 FROM exercise_attempts a JOIN study_sessions s ON s.id=a.session_id JOIN lesson_items i ON i.id=a.item_id
 GROUP BY s.user_id,i.source_id,i.sense_id;
