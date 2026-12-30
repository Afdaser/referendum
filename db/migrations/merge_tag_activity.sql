-- Виконати один раз під час оновлення, перед редагуванням шаблонів.
ALTER TABLE tag_static_text MODIFY content MEDIUMTEXT NULL;
UPDATE tag_static_text
SET content = CONCAT_WS(CHAR(10), NULLIF(content, ''), latest_activity_template),
    latest_activity_template = NULL
WHERE TRIM(latest_activity_template) <> '';
ALTER TABLE tag_static_text DROP COLUMN latest_activity_template;
