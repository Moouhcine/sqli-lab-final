-- Bring an already initialized local lab volume in line with current fixtures.
-- The hex literals avoid client-side charset ambiguity in this one-time repair.
UPDATE products
SET name = CASE id
    WHEN 1 THEN CONVERT(0x436C61766965722064652064C3A96D6F6E7374726174696F6E USING utf8mb4)
    WHEN 2 THEN CONVERT(0xC3896372616E2064652064C3A96D6F6E7374726174696F6E USING utf8mb4)
    ELSE name
END
WHERE id IN (1, 2);

-- Existing MySQL volumes do not rerun database/init.sql automatically.
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'sqli_app'@'%';
GRANT SELECT ON `sqli\_lab`.* TO 'sqli_app'@'%';
