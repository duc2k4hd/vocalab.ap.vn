CREATE TABLE curriculum_slug_versions (
 slug VARCHAR(100) PRIMARY KEY,
 last_version INT NOT NULL
) ENGINE=InnoDB;
INSERT INTO curriculum_slug_versions(slug,last_version)
SELECT slug,MAX(version) FROM lessons GROUP BY slug;
