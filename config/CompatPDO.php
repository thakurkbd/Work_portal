<?php
/**
 * Lightweight PostgreSQL compatibility wrapper over PDO.
 * Translates common MySQL idioms (backticks, SHOW COLUMNS/TABLES, CURDATE,
 * DATE_FORMAT, DATE_SUB/ADD, ON DUPLICATE KEY UPDATE, INSERT IGNORE,
 * lastInsertId without sequence name, etc.) when DB_DRIVER=pgsql.
 */
class CompatPDO extends PDO
{
    private const UPSERT_CONFLICT_MAP = [
        'about_page_settings' => 'setting_key',
        'attendance' => 'user_id, attendance_date',
        'attendance_holidays' => 'holiday_date',
        'blog_page_settings' => 'setting_key',
        'blog_settings' => 'setting_key',
        'careers_page_settings' => 'setting_key',
        'contact_page_settings' => 'setting_key',
        'faq_page_settings' => 'setting_key',
        'footer_settings' => 'setting_key',
        'homepage_settings' => 'setting_key',
        'homepage_theme' => 'setting_key',
        'sidebar_groups' => 'group_key',
        'sidebar_settings' => 'setting_key',
        'site_settings' => 'setting_key',
        'system_settings' => 'setting_key',
        'user_dashboard_settings' => 'user_id',
    ];

    public function __construct(string $dsn, ?string $username = null, ?string $password = null, ?array $options = null)
    {
        parent::__construct($dsn, $username, $password, $options ?? []);
    }

    public function lastInsertId(?string $name = null): string|false
    {
        if ($name !== null && $name !== '') {
            return parent::lastInsertId($name);
        }
        try {
            $val = parent::query('SELECT LASTVAL()')->fetchColumn();
            return $val !== false ? (string)$val : '0';
        } catch (Throwable $e) {
            return '0';
        }
    }

    #[\ReturnTypeWillChange]
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $query = self::translateSql($query);
        return parent::prepare($query, $options);
    }

    #[\ReturnTypeWillChange]
    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        $query = self::translateSql($query);
        if ($fetchMode === null) {
            return parent::query($query);
        }
        return parent::query($query, $fetchMode, ...$fetchModeArgs);
    }

    public function exec(string $statement): int|false
    {
        $statement = self::translateSql($statement);
        return parent::exec($statement);
    }

    /**
     * Translate MySQL-specific syntax into PostgreSQL-compatible SQL
     * without touching single-quoted string literals unless explicitly handled.
     */
    public static function translateSql(string $sql): string
    {
        $trimmed = trim($sql);

        // 1. SHOW COLUMNS / SHOW TABLES
        if (preg_match('/^SHOW\s+(?:FULL\s+)?COLUMNS\s+FROM\s+`?([a-zA-Z0-9_]+)`?$/i', $trimmed, $m)) {
            $tbl = strtolower($m[1]);
            return "SELECT column_name AS \"Field\", data_type AS \"Type\", is_nullable AS \"Null\", '' AS \"Key\", column_default AS \"Default\", '' AS \"Extra\" FROM information_schema.columns WHERE table_schema = 'public' AND table_name = '{$tbl}' ORDER BY ordinal_position";
        }
        if (preg_match('/^SHOW\s+TABLES\s+LIKE\s+(.+)$/i', $trimmed, $m)) {
            return "SELECT tablename FROM pg_tables WHERE schemaname = 'public' AND tablename LIKE " . $m[1];
        }
        if (preg_match('/^SHOW\s+TABLES$/i', $trimmed)) {
            return "SELECT tablename FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename";
        }

        // 2. CREATE TABLE IF NOT EXISTS (auto-setup scripts)
        if (preg_match('/^CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?([a-zA-Z0-9_]+)`?/i', $trimmed)) {
            $ddl = str_replace('`', '', $sql);
            $ddl = preg_replace('/\bBIGINT(?:\(\d+\))?\s+(?:UNSIGNED\s+)?(?:NOT\s+NULL\s+)?AUTO_INCREMENT\s+PRIMARY\s+KEY/i', 'BIGSERIAL PRIMARY KEY', $ddl);
            $ddl = preg_replace('/\bINT(?:EGER)?(?:\(\d+\))?\s+(?:UNSIGNED\s+)?(?:NOT\s+NULL\s+)?AUTO_INCREMENT\s+PRIMARY\s+KEY/i', 'SERIAL PRIMARY KEY', $ddl);
            $ddl = preg_replace('/\bBIGINT(?:\(\d+\))?\s+(?:UNSIGNED\s+)?NOT\s+NULL\s+AUTO_INCREMENT/i', 'BIGSERIAL NOT NULL', $ddl);
            $ddl = preg_replace('/\bINT(?:EGER)?(?:\(\d+\))?\s+(?:UNSIGNED\s+)?NOT\s+NULL\s+AUTO_INCREMENT/i', 'SERIAL NOT NULL', $ddl);
            $ddl = preg_replace('/\bTINYINT(?:\(\d+\))?/i', 'SMALLINT', $ddl);
            $ddl = preg_replace('/\b(?:BIG)?INT\(\d+\)/i', 'INTEGER', $ddl);
            $ddl = preg_replace('/\b(?:LONGTEXT|MEDIUMTEXT|TINYTEXT)\b/i', 'TEXT', $ddl);
            $ddl = preg_replace('/\bDATETIME\b/i', 'TIMESTAMP', $ddl);
            $ddl = preg_replace('/\bON\s+UPDATE\s+CURRENT_TIMESTAMP(?:\(\))?/i', '', $ddl);
            $ddl = preg_replace('/\)\s*ENGINE\s*=.*$/is', ')', $ddl);
            return $ddl;
        }

        // Split by single-quoted strings so string literals remain untouched
        $parts = preg_split("/('(?:\\\\'|''|[^'])*')/", $sql, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return $sql;
        }

        $isInsertIgnore = false;
        for ($i = 0, $n = count($parts); $i < $n; $i++) {
            if ($i % 2 === 1) {
                continue;
            }
            $seg = $parts[$i];

            // Strip MySQL backticks
            $seg = str_replace('`', '', $seg);

            // CURDATE() -> CURRENT_DATE
            $seg = preg_replace('/\bCURDATE\s*\(\s*\)/i', 'CURRENT_DATE', $seg);

            // DATE_SUB / DATE_ADD
            $seg = preg_replace(
                '/\bDATE_SUB\s*\(\s*NOW\s*\(\s*\)\s*,\s*INTERVAL\s+([^\s\)]+)\s+(DAY|HOUR|MINUTE|MONTH|YEAR|SECOND|WEEK)S?\s*\)/i',
                "(NOW() - ($1 || ' $2')::interval)",
                $seg
            );
            $seg = preg_replace(
                '/\bDATE_SUB\s*\(\s*CURRENT_DATE\s*,\s*INTERVAL\s+([^\s\)]+)\s+(DAY|MONTH|YEAR|WEEK)S?\s*\)/i',
                "(CURRENT_DATE - ($1 || ' $2')::interval)::date",
                $seg
            );
            $seg = preg_replace(
                '/\bDATE_SUB\s*\(\s*\?\s*,\s*INTERVAL\s+([^\s\)]+)\s+(DAY|MONTH|YEAR|WEEK)S?\s*\)/i',
                "(?::date - ($1 || ' $2')::interval)::date",
                $seg
            );
            $seg = preg_replace(
                '/\bDATE_ADD\s*\(\s*CURRENT_DATE\s*,\s*INTERVAL\s+([^\s\)]+)\s+(DAY|MONTH|YEAR|WEEK)S?\s*\)/i',
                "(CURRENT_DATE + ($1 || ' $2')::interval)::date",
                $seg
            );
            $seg = preg_replace(
                '/\bDATE_ADD\s*\(\s*NOW\s*\(\s*\)\s*,\s*INTERVAL\s+([^\s\)]+)\s+(DAY|HOUR|MINUTE|MONTH|YEAR|SECOND|WEEK)S?\s*\)/i',
                "(NOW() + ($1 || ' $2')::interval)",
                $seg
            );

            // DATE(x), YEAR(x), MONTH(x), HOUR(x) — supports nested parentheses
            $seg = preg_replace('/\bDATE\s*(\((?:[^()]++|(?-1))*\))/i', '($1::date)', $seg);
            $seg = preg_replace('/\bYEAR\s*(\((?:[^()]++|(?-1))*\))/i', 'EXTRACT(YEAR FROM $1::timestamp)::int', $seg);
            $seg = preg_replace('/\bMONTH\s*(\((?:[^()]++|(?-1))*\))/i', 'EXTRACT(MONTH FROM $1::timestamp)::int', $seg);
            $seg = preg_replace('/\bHOUR\s*(\((?:[^()]++|(?-1))*\))/i', 'EXTRACT(HOUR FROM $1::timestamp)::int', $seg);

            // TIMESTAMPDIFF(HOUR, a, b)
            $seg = preg_replace(
                '/\bTIMESTAMPDIFF\s*\(\s*HOUR\s*,\s*([^,]+)\s*,\s*([^)]+)\s*\)/i',
                '(EXTRACT(EPOCH FROM (($2)::timestamp - ($1)::timestamp)) / 3600.0)',
                $seg
            );

            // INSERT IGNORE INTO
            if (preg_match('/\bINSERT\s+IGNORE\s+INTO\b/i', $seg)) {
                $seg = preg_replace('/\bINSERT\s+IGNORE\s+INTO\b/i', 'INSERT INTO', $seg);
                $isInsertIgnore = true;
            }

            $parts[$i] = $seg;
        }

        $translated = implode('', $parts);

        if ($isInsertIgnore && !preg_match('/\bON\s+CONFLICT\b/i', $translated)) {
            $translated = preg_replace('/\s*;?\s*$/', '', $translated) . ' ON CONFLICT DO NOTHING';
        }

        // DATE_FORMAT(expr, '%Y-%m') -> TO_CHAR(expr, 'YYYY-MM')
        $translated = preg_replace_callback(
            '/\bDATE_FORMAT\s*\(\s*([^,]+)\s*,\s*\'([^\']+)\'\s*\)/i',
            function ($m) {
                $fmt = strtr($m[2], [
                    '%Y' => 'YYYY',
                    '%m' => 'MM',
                    '%d' => 'DD',
                    '%b' => 'Mon',
                    '%M' => 'Month',
                    '%a' => 'Dy',
                    '%W' => 'Day',
                    '%H' => 'HH24',
                    '%i' => 'MI',
                    '%s' => 'SS',
                ]);
                return "TO_CHAR({$m[1]}, '{$fmt}')";
            },
            $translated
        );

        // Clean zero-date equality checks that fail in PostgreSQL timestamp/date parsing
        $translated = preg_replace(
            '/\b[a-zA-Z0-9_.]+\s*=\s*\'0000-00-00(?:\s+00:00:00)?\'/i',
            'FALSE',
            $translated
        );

        // ORDER BY FIELD(col, 'A', 'B', ...)
        $translated = preg_replace_callback(
            '/\bFIELD\s*\(\s*([a-zA-Z0-9_.]+)\s*,\s*([^\)]+)\)/i',
            function ($m) {
                $col = $m[1];
                $items = array_map('trim', explode(',', $m[2]));
                $cases = [];
                foreach ($items as $idx => $val) {
                    $cases[] = "WHEN {$col} = {$val} THEN " . ($idx + 1);
                }
                return '(CASE ' . implode(' ', $cases) . ' ELSE 999 END)';
            },
            $translated
        );

        // INSERT INTO <table> (...) VALUES (...) ON DUPLICATE KEY UPDATE ...
        if (preg_match('/\bON\s+DUPLICATE\s+KEY\s+UPDATE\b/i', $translated)
            && preg_match('/^\s*INSERT\s+INTO\s+([a-zA-Z0-9_]+)\s*\(/i', $translated, $tm)) {
            $tbl = strtolower($tm[1]);
            $conflictCols = self::UPSERT_CONFLICT_MAP[$tbl] ?? 'id';
            $translated = preg_replace_callback(
                '/\bON\s+DUPLICATE\s+KEY\s+UPDATE\s+(.*)$/is',
                function ($m) use ($conflictCols) {
                    $updateBody = preg_replace('/\bVALUES\s*\(\s*([a-zA-Z0-9_]+)\s*\)/i', 'EXCLUDED.$1', $m[1]);
                    return "ON CONFLICT ({$conflictCols}) DO UPDATE SET {$updateBody}";
                },
                $translated
            );
        }

        return $translated;
    }
}
