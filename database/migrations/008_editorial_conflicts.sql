CREATE TABLE IF NOT EXISTS editorial_conflicts (
 old_source VARCHAR(64) NOT NULL,new_source VARCHAR(64) NOT NULL,sense_id BIGINT NOT NULL,
 reason VARCHAR(500) NOT NULL,status VARCHAR(20) NOT NULL DEFAULT 'open',created_at DATETIME NOT NULL,
 PRIMARY KEY(old_source,new_source,sense_id),FOREIGN KEY(new_source) REFERENCES dictionary_sources(id)
) ENGINE=InnoDB;
