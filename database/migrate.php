<?php

/**
 * Database Migration Runner for Invita
 * Runs migration files in order and tracks applied migrations
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

class MigrationRunner
{
    private PDO $pdo;
    private string $migrationsPath;
    
    public function __construct()
    {
        $this->pdo = new PDO(
            "mysql:host={$_ENV['DB_HOST']};dbname={$_ENV['DB_NAME']};charset=utf8mb4",
            $_ENV['DB_USER'],
            $_ENV['DB_PASS'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        
        $this->migrationsPath = __DIR__ . '/migrations';
        
        // Create migrations table if not exists
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS `migrations` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `filename` VARCHAR(255) NOT NULL,
                `checksum` VARCHAR(64) NOT NULL,
                `executed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_filename` (`filename`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    }
    
    public function getPendingMigrations(): array
    {
        $files = glob($this->migrationsPath . '/*.sql');
        sort($files);
        
        $executed = $this->pdo->query("SELECT filename, checksum FROM migrations")->fetchAll(PDO::FETCH_KEY_PAIR);
        
        $pending = [];
        foreach ($files as $file) {
            $filename = basename($file);
            $checksum = hash_file('sha256', $file);
            
            if (!isset($executed[$filename])) {
                $pending[] = [
                    'filename' => $filename,
                    'filepath' => $file,
                    'checksum' => $checksum
                ];
            } elseif ($executed[$filename] !== $checksum) {
                throw new RuntimeException("Migration {$filename} has been modified after execution!");
            }
        }
        
        return $pending;
    }
    
    public function runMigrations(): void
    {
        $pending = $this->getPendingMigrations();
        
        if (empty($pending)) {
            echo "✅ No pending migrations\n";
            return;
        }
        
        echo "🔄 Running " . count($pending) . " migration(s)...\n\n";
        
        foreach ($pending as $migration) {
            echo "📄 Running: {$migration['filename']} ... ";
            
            $sql = file_get_contents($migration['filepath']);
            
            try {
                $this->pdo->beginTransaction();
                
                // Split by semicolon but respect delimiters
                $statements = $this->splitSql($sql);
                foreach ($statements as $stmt) {
                    $stmt = trim($stmt);
                    if ($stmt !== '') {
                        $this->pdo->exec($stmt);
                    }
                }
                
                // Record migration
                $stmt = $this->pdo->prepare(
                    "INSERT INTO migrations (filename, checksum) VALUES (?, ?)"
                );
                $stmt->execute([$migration['filename'], $migration['checksum']]);
                
                $this->pdo->commit();
                echo "✅\n";
            } catch (Throwable $e) {
                $this->pdo->rollBack();
                echo "❌ FAILED\n";
                echo "Error: " . $e->getMessage() . "\n";
                exit(1);
            }
        }
        
        echo "\n✅ All migrations completed successfully!\n";
    }
    
    private function splitSql(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $inString = false;
        $stringChar = '';
        $inComment = false;
        $commentType = '';
        $delimiter = ';';
        $i = 0;
        $len = strlen($sql);
        
        while ($i < $len) {
            $char = $sql[$i];
            $nextChar = ($i + 1 < $len) ? $sql[$i + 1] : '';
            
            // Handle DELIMITER command
            if (!$inString && !$inComment && strtolower(substr($sql, $i, 9)) === 'delimiter') {
                $i += 9;
                while ($i < $len && $sql[$i] === ' ') $i++;
                $newDelimiter = '';
                while ($i < $len && $sql[$i] !== "\n" && $sql[$i] !== "\r") {
                    $newDelimiter .= $sql[$i];
                    $i++;
                }
                $delimiter = trim($newDelimiter);
                continue;
            }
            
            // Handle comments
            if (!$inString) {
                if (!$inComment && $char === '-' && $nextChar === '-') {
                    $inComment = true;
                    $commentType = '--';
                } elseif (!$inComment && $char === '/' && $nextChar === '*') {
                    $inComment = true;
                    $commentType = '/*';
                } elseif ($inComment && $commentType === '--' && $char === "\n") {
                    $inComment = false;
                } elseif ($inComment && $commentType === '/*' && $char === '*' && $nextChar === '/') {
                    $inComment = false;
                    $i++; // Skip the '/'
                }
            }
            
            // Handle strings
            if (!$inComment && ($char === '"' || $char === "'" || $char === '`')) {
                if (!$inString) {
                    $inString = true;
                    $stringChar = $char;
                } elseif ($char === $stringChar && $sql[$i - 1] !== '\\') {
                    $inString = false;
                    $stringChar = '';
                }
            }
            
            // Handle delimiter
            if (!$inString && !$inComment && $char === $delimiter[0]) {
                $match = true;
                for ($j = 1; $j < strlen($delimiter); $j++) {
                    if ($i + $j >= $len || $sql[$i + $j] !== $delimiter[$j]) {
                        $match = false;
                        break;
                    }
                }
                if ($match) {
                    $statements[] = $buffer;
                    $buffer = '';
                    $i += strlen($delimiter) - 1;
                    continue;
                }
            }
            
            $buffer .= $char;
            $i++;
        }
        
        // Add remaining buffer
        $buffer = trim($buffer);
        if ($buffer !== '') {
            $statements[] = $buffer;
        }
        
        return array_filter($statements, function($s) { return trim($s) !== ''; });
    }
    
    public function status(): void
    {
        $pending = $this->getPendingMigrations();
        $executed = $this->pdo->query("SELECT filename, executed_at FROM migrations ORDER BY executed_at")->fetchAll();
        
        echo "\n📊 Migration Status\n";
        echo str_repeat("=", 60) . "\n";
        
        if (empty($executed) && empty($pending)) {
            echo "No migrations found.\n";
            return;
        }
        
        if (!empty($executed)) {
            echo "\n✅ Executed (" . count($executed) . "):\n";
            foreach ($executed as $m) {
                echo "  • {$m['filename']} - {$m['executed_at']}\n";
            }
        }
        
        if (!empty($pending)) {
            echo "\n⏳ Pending (" . count($pending) . "):\n";
            foreach ($pending as $m) {
                echo "  • {$m['filename']}\n";
            }
        }
        
        echo "\n";
    }
    
    public function rollback(int $steps = 1): void
    {
        $executed = $this->pdo->query(
            "SELECT filename FROM migrations ORDER BY executed_at DESC LIMIT {$steps}"
        )->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($executed)) {
            echo "Nothing to rollback\n";
            return;
        }
        
        echo "⚠️  Rolling back " . count($executed) . " migration(s)...\n";
        
        foreach ($executed as $filename) {
            echo "Rolling back: {$filename} ... ";
            
            // Find rollback file
            $rollbackFile = $this->migrationsPath . '/' . str_replace('.sql', '_rollback.sql', $filename);
            
            if (!file_exists($rollbackFile)) {
                echo "❌ No rollback file found\n";
                continue;
            }
            
            $sql = file_get_contents($rollbackFile);
            
            try {
                $this->pdo->beginTransaction();
                $statements = $this->splitSql($sql);
                foreach ($statements as $stmt) {
                    $stmt = trim($stmt);
                    if ($stmt !== '') {
                        $this->pdo->exec($stmt);
                    }
                }
                
                // Remove migration record
                $stmt = $this->pdo->prepare("DELETE FROM migrations WHERE filename = ?");
                $stmt->execute([$filename]);
                
                $this->pdo->commit();
                echo "✅\n";
            } catch (Throwable $e) {
                $this->pdo->rollBack();
                echo "❌ FAILED: " . $e->getMessage() . "\n";
            }
        }
        
        echo "\n✅ Rollback completed\n";
    }
}

// CLI Interface
$command = $argv[1] ?? 'migrate';
$runner = new MigrationRunner();

switch ($command) {
    case 'migrate':
        $runner->runMigrations();
        break;
    case 'status':
        $runner->status();
        break;
    case 'rollback':
        $steps = (int)($argv[2] ?? 1);
        $runner->rollback($steps);
        break;
    case 'create':
        $name = $argv[2] ?? '';
        if (empty($name)) {
            echo "Usage: php migrate.php create <migration_name>\n";
            exit(1);
        }
        $timestamp = date('Ymd_His');
        $filename = "{$timestamp}_{$name}.sql";
        $rollbackFilename = "{$timestamp}_{$name}_rollback.sql";
        
        $migrationsDir = __DIR__ . '/migrations';
        if (!is_dir($migrationsDir)) {
            mkdir($migrationsDir, 0755, true);
        }
        
        file_put_contents($migrationsDir . '/' . $filename, "-- Migration: {$name}\n-- Created: " . date('Y-m-d H:i:s') . "\n\n");
        file_put_contents($migrationsDir . '/' . $rollbackFilename, "-- Rollback: {$name}\n-- Created: " . date('Y-m-d H:i:s') . "\n\n");
        
        echo "Created:\n  {$filename}\n  {$rollbackFilename}\n";
        break;
    default:
        echo "Usage: php migrate.php [migrate|status|rollback [steps]|create <name>]\n";
        break;
}