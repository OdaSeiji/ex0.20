-- 2026-12-15 m_die_conditions: add 4 = Unusable (使用不可).
-- Only a condition value (shown as a badge). m_dies.is_disable is NOT used / changed (user decision 2026-12-15).
-- Order on production: run THIS file first, then git pull (die_condition_manage.html offers 使用不可 = 4).
-- Running it again does nothing (INSERT IGNORE on the primary key).

USE extrusion;

INSERT IGNORE INTO m_die_conditions (id, name) VALUES (4, 'Unusable');

-- Check: 1 Trial / 2 Mass Production Trial / 3 Mass Production / 4 Unusable
SELECT * FROM m_die_conditions ORDER BY id;
