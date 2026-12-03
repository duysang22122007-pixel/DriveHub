<?php

declare(strict_types=1);

use App\Core\Environment;

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This command must be run from the command line.\n");
    exit(1);
}

$basePath = dirname(__DIR__);
require_once $basePath . '/app/Helpers/functions.php';

spl_autoload_register(static function (string $class) use ($basePath): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $file = $basePath . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

Environment::load($basePath . '/.env');
$databaseConfig = require $basePath . '/config/database.php';

$targetDb = 'autocare_hub_new';
$dropExisting = false;

foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--fresh') {
        $dropExisting = true;
        continue;
    }
    if (str_starts_with($arg, '--db=')) {
        $targetDb = substr($arg, 5);
        continue;
    }
    if (!str_starts_with($arg, '-')) {
        $targetDb = $arg;
    }
}

if (!preg_match('/\A[a-zA-Z0-9_]{1,64}\z/', $targetDb)) {
    fwrite(STDERR, "Invalid database name '{$targetDb}'. Use only letters, numbers, and underscores (max 64 chars).\n");
    exit(1);
}

$sqlFile = $basePath . '/database/create_new_database.sql';
if (!is_file($sqlFile)) {
    fwrite(STDERR, "SQL file not found: {$sqlFile}\n");
    exit(1);
}

$rawSql = file_get_contents($sqlFile);
if ($rawSql === false) {
    fwrite(STDERR, "Unable to read SQL file: {$sqlFile}\n");
    exit(1);
}

try {
    $dsn = sprintf(
        'mysql:host=%s;port=%d;charset=utf8mb4',
        $databaseConfig['host'],
        $databaseConfig['port']
    );
    $pdo = new PDO($dsn, (string) $databaseConfig['username'], (string) $databaseConfig['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    if ($dropExisting) {
        echo "Dropping existing database '{$targetDb}' (--fresh)...\n";
        $pdo->exec("DROP DATABASE IF EXISTS `{$targetDb}`");
    }

    $sql = str_replace('`autocare_hub_new`', "`{$targetDb}`", $rawSql);

    echo "Creating and seeding database '{$targetDb}'...\n";
    $statements = splitSqlStatements($sql);
    foreach ($statements as $statement) {
        $pdo->exec($statement);
    }

    $pdo->exec("USE `{$targetDb}`");
    $tableCount = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = " . $pdo->quote($targetDb)
    )->fetchColumn();
    $servicesCount = (int) $pdo->query('SELECT COUNT(*) FROM `services`')->fetchColumn();
    $faqsCount = (int) $pdo->query('SELECT COUNT(*) FROM `faqs`')->fetchColumn();
    $brandsCount = (int) $pdo->query('SELECT COUNT(*) FROM `vehicle_brands`')->fetchColumn();

    echo "\n============================================\n";
    echo "SUCCESS: Database '{$targetDb}' is ready!\n";
    echo " - Tables: {$tableCount}\n";
    echo " - Vehicle brands: {$brandsCount}\n";
    echo " - Services: {$servicesCount}\n";
    echo " - FAQs: {$faqsCount}\n";
    echo "============================================\n";
    echo "Next steps:\n";
    echo " 1. Set DB_NAME={$targetDb} in .env (if different from autocare_hub).\n";
    echo " 2. Create an admin account: php bin/create-admin.php\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'ERROR: ' . $e->getMessage() . "\n");
    exit(1);
}

/**
 * Split a SQL script into individual executable statements while respecting string literals and comments.
 *
 * @return list<string>
 */
function splitSqlStatements(string $sql): array
{
    $statements = [];
    $buffer = '';
    $length = strlen($sql);
    $inSingleQuote = false;
    $inDoubleQuote = false;
    $inBacktick = false;
    $inLineComment = false;
    $inBlockComment = false;

    for ($i = 0; $i < $length; $i++) {
        $char = $sql[$i];
        $next = $i + 1 < $length ? $sql[$i + 1] : '';

        if ($inLineComment) {
            if ($char === "\n") {
                $inLineComment = false;
            }
            continue;
        }

        if ($inBlockComment) {
            if ($char === '*' && $next === '/') {
                $inBlockComment = false;
                $i++;
            }
            continue;
        }

        if (!$inSingleQuote && !$inDoubleQuote && !$inBacktick) {
            if ($char === '-' && $next === '-' && ($i + 2 >= $length || $sql[$i + 2] === ' ' || $sql[$i + 2] === "\t" || $sql[$i + 2] === "\r" || $sql[$i + 2] === "\n")) {
                $inLineComment = true;
                $i++;
                continue;
            }
            if ($char === '#') {
                $inLineComment = true;
                continue;
            }
            if ($char === '/' && $next === '*') {
                $inBlockComment = true;
                $i++;
                continue;
            }
        }

        if ($char === "'" && !$inDoubleQuote && !$inBacktick) {
            if ($inSingleQuote && $next === "'") {
                $buffer .= "''";
                $i++;
                continue;
            }
            $inSingleQuote = !$inSingleQuote;
        } elseif ($char === '"' && !$inSingleQuote && !$inBacktick) {
            $inDoubleQuote = !$inDoubleQuote;
        } elseif ($char === '`' && !$inSingleQuote && !$inDoubleQuote) {
            $inBacktick = !$inBacktick;
        } elseif ($char === '\\' && ($inSingleQuote || $inDoubleQuote) && $next !== '') {
            $buffer .= $char . $next;
            $i++;
            continue;
        }

        if ($char === ';' && !$inSingleQuote && !$inDoubleQuote && !$inBacktick) {
            $trimmed = trim($buffer);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $buffer = '';
            continue;
        }

        $buffer .= $char;
    }

    $trimmed = trim($buffer);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }

    return $statements;
}
