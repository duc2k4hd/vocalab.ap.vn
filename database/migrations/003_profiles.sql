CREATE TABLE IF NOT EXISTS vocabulary_profiles (
 source VARCHAR(150) NOT NULL,source_version CHAR(40) NOT NULL,headword VARCHAR(300) COLLATE utf8mb4_bin NOT NULL,
 pos VARCHAR(40) NOT NULL,cefr_level VARCHAR(10) NOT NULL,granularity VARCHAR(30) NOT NULL DEFAULT 'headword_pos',
 PRIMARY KEY(source_version,headword,pos),INDEX ix_profile(headword,pos)
) ENGINE=InnoDB;
