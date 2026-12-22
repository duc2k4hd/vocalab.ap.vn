-- Display metadata correction only; source records, answers and progress are unchanged.
UPDATE lesson_items SET payload=JSON_SET(payload,'$.usage_label','đại từ chủ ngữ')
WHERE kind='introduce' AND JSON_UNQUOTE(JSON_EXTRACT(payload,'$.word'))='I';
UPDATE lesson_items SET payload=JSON_SET(payload,'$.usage_label','danh từ · cái bàn')
WHERE kind='introduce' AND JSON_UNQUOTE(JSON_EXTRACT(payload,'$.word'))='table';
