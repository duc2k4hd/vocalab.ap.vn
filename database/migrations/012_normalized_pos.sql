ALTER TABLE definitions ADD COLUMN normalized_pos VARCHAR(40) NULL;
UPDATE definitions SET normalized_pos=CASE LOWER(pos)
 WHEN 'n' THEN 'noun' WHEN 'noun' THEN 'noun' WHEN 'name' THEN 'noun'
 WHEN 'v' THEN 'verb' WHEN 'verb' THEN 'verb' WHEN 'phrasal_verb' THEN 'verb'
 WHEN 'a' THEN 'adjective' WHEN 'adj' THEN 'adjective' WHEN 'adjective' THEN 'adjective'
 WHEN 'd' THEN 'adverb' WHEN 'adv' THEN 'adverb' WHEN 'adverb' THEN 'adverb'
 WHEN 'e' THEN 'preposition' WHEN 'c' THEN 'conjunction' WHEN 'p' THEN 'pronoun' WHEN 'pron' THEN 'pronoun'
 WHEN 'o' THEN 'interjection' WHEN 'm' THEN 'numeral' WHEN 'z' THEN 'affix' WHEN 'prefix' THEN 'affix'
 WHEN 's' THEN 'phrase' WHEN 'phrase' THEN 'phrase' WHEN 'idiom' THEN 'phrase'
 ELSE COALESCE(LOWER(pos),'other') END;
CREATE INDEX ix_normalized_pos ON definitions(source_id,normalized_pos,id);
