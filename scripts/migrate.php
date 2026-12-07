<?php
/**
 * Automated Supabase / PostgreSQL Migration Runner
 *
 * Usage:
 *   php scripts/migrate.php
 *
 * Reads DATABASE_URL / SUPABASE_DB_URL from environment or local .env file.
 * 1. Creates `schema_migrations` tracking table if missing.
 * 2. If base `users` table does not exist, runs `work_portal_postgres.sql`.
 * 3. Applies any pending `migrations/*.sql` files in lexical order.
 */

$rootDir = dirname(__DIR__);

// Load .env if present (gitignored local secrets)
$envFile = $rootDir . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $k = trim($k);
        $v = trim($v, " \t\n\r\0\x0B\"'");
        if ($k !== '' && getenv($k) === false) {
            putenv("$k=$v");
            $_ENV[$k] = $v;
        }
    }
}

$dbUrl = getenv('SUPABASE_DB_URL') ?: getenv('POSTGRES_URL') ?: getenv('DATABASE_URL');
if (!$dbUrl || !preg_match('#^postgres(?:ql)?://#i', $dbUrl)) {
    fwrite(STDERR, "ERROR: SUPABASE_DB_URL or DATABASE_URL (postgresql://...) is not set.\n");
    fwrite(STDERR, "Set it in .env locally or as a GitHub Actions secret.\n");
    exit(1);
}

$parts = parse_url($dbUrl);
if (!$parts || empty($parts['host'])) {
    fwrite(STDERR, "ERROR: Invalid PostgreSQL connection URL.\n");
    exit(1);
}

$host = $parts['host'];
$port = $parts['port'] ?? 5432;
$user = isset($parts['user']) ? urldecode($parts['user']) : 'postgres';
$pass = isset($parts['pass']) ? urldecode($parts['pass']) : '';
$dbName = isset($parts['path']) && $parts['path'] !== '/' ? ltrim($parts['path'], '/') : 'postgres';
$sslMode = getenv('DB_SSL_MODE') ?: 'require';

$dsn = "pgsql:host={$host};port={$port};dbname={$dbName};sslmode={$sslMode}";
$pdo = new PDO($dsn, $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

echo "Connected to PostgreSQL ({$host}:{$port}/{$dbName}).\n";

$pdo->exec("
    CREATE TABLE IF NOT EXISTS schema_migrations (
        version VARCHAR(255) PRIMARY KEY,
        applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    )
");

/**
 * Split PostgreSQL script into individual statements, respecting
 * single-quoted strings, E'...' strings, $$...$$ dollar quotes, and -- comments.
 */
function splitPgStatements(string $sql): array {
    $stmts = [];
    $buf = '';
    $len = strlen($sql);
    $inStr = false;
    $inDollar = false;
    $dollarTag = '';
    $inLineComment = false;
    $inBlockComment = false;

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

        if ($inLineComment) {
            if ($ch === "\n") {
                $inLineComment = false;
                $buf .= $ch;
            }
            continue;
        }
        if ($inBlockComment) {
            if ($ch === '*' && $next === '/') {
                $inBlockComment = false;
                $i++;
            }
            continue;
        }
        if ($inDollar) {
            if ($ch === '$' && substr($sql, $i, strlen($dollarTag)) === $dollarTag) {
                $buf .= $dollarTag;
                $i += strlen($dollarTag) - 1;
                $inDollar = false;
                $dollarTag = '';
            } else {
                $buf .= $ch;
            }
            continue;
        }
        if ($inStr) {
            $buf .= $ch;
            if ($ch === '\\' && $i + 1 < $len) {
                $buf .= $sql[$i + 1];
                $i++;
            } elseif ($ch === "'") {
                if ($next === "'") {
                    $buf .= "'";
                    $i++;
                } else {
                    $inStr = false;
                }
            }
            continue;
        }

        if ($ch === '-' && $next === '-') {
            $inLineComment = true;
            $i++;
            continue;
        }
        if ($ch === '/' && $next === '*') {
            $inBlockComment = true;
            $i++;
            continue;
        }
        if ($ch === "'") {
            $inStr = true;
            $buf .= $ch;
            continue;
        }
        if ($ch === '$' && preg_match('/^\$[a-zA-Z0-9_]*\$/', substr($sql, $i, 32), $dm)) {
            $dollarTag = $dm[0];
            $inDollar = true;
            $buf .= $dollarTag;
            $i += strlen($dollarTag) - 1;
            continue;
        }
        if ($ch === ';') {
            $t = trim($buf);
            if ($t !== '') {
                $stmts[] = $t;
            }
            $buf = '';
            continue;
        }
        $buf .= $ch;
    }

    $t = trim($buf);
    if ($t !== '') {
        $stmts[] = $t;
    }
    return $stmts;
}

function runSqlFile(PDO $pdo, string $filePath): void {
    $sql = file_get_contents($filePath);
    if ($sql === false) {
        throw new RuntimeException("Cannot read SQL file: {$filePath}");
    }
    $stmts = splitPgStatements($sql);
    $pdo->beginTransaction();
    try {
        foreach ($stmts as $idx => $stmt) {
            $upper = strtoupper(ltrim($stmt));
            if ($upper === 'BEGIN' || $upper === 'COMMIT' || $upper === 'START TRANSACTION') {
                continue;
            }
            try {
                $pdo->exec($stmt);
            } catch (Throwable $e) {
                $preview = substr(preg_replace('/\s+/', ' ', $stmt), 0, 140);
                throw new RuntimeException("Statement #" . ($idx + 1) . " failed ({$preview}): " . $e->getMessage(), 0, $e);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

// 1. Bootstrap initial schema if `users` table does not exist yet
$hasUsers = (bool)$pdo->query("SELECT to_regclass('public.users')")->fetchColumn();
$baseFile = $rootDir . '/work_portal_postgres.sql';
if (!$hasUsers && is_file($baseFile)) {
    echo "Base tables not found. Importing work_portal_postgres.sql...\n";
    runSqlFile($pdo, $baseFile);
    $pdo->prepare("INSERT INTO schema_migrations (version) VALUES (?) ON CONFLICT DO NOTHING")
        ->execute(['000_work_portal_postgres.sql']);
    echo "Initial schema & seed data imported successfully.\n";
} else {
    echo "Base tables already present (skipping work_portal_postgres.sql).\n";
}

// 2. Apply incremental migrations in migrations/*.sql
$migrationsDir = $rootDir . '/migrations';
if (is_dir($migrationsDir)) {
    $files = glob($migrationsDir . '/*.sql') ?: [];
    sort($files, SORT_STRING);

    $applied = $pdo->query("SELECT version FROM schema_migrations")->fetchAll(PDO::FETCH_COLUMN);
    $appliedMap = array_flip($applied);

    $pendingCount = 0;
    foreach ($files as $file) {
        $version = basename($file);
        if (isset($appliedMap[$version])) {
            continue;
        }
        echo "Applying migration: {$version}...\n";
        runSqlFile($pdo, $file);
        $pdo->prepare("INSERT INTO schema_migrations (version) VALUES (?)")->execute([$version]);
        $pendingCount++;
        echo "Applied {$version}.\n";
    }

    if ($pendingCount === 0) {
        echo "All migrations are up to date.\n";
    }
}
