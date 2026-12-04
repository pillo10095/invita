#!/usr/bin/env php
<?php

/**
 * Database Setup Script for Invita
 * Complete database initialization: create DB, run schema, seed data
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

class DatabaseSetup
{
    private PDO $pdo;
    private string $dbName;
    
    public function __construct()
    {
        $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
        $dotenv->load();
        
        // Connect without database to create it
        $this->pdo = new PDO(
            "mysql:host={$_ENV['DB_HOST']};charset=utf8mb4",
            $_ENV['DB_USER'],
            $_ENV['DB_PASS'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
        
        $this->dbName = $_ENV['DB_NAME'] ?? 'invitaciones_saas';
    }
    
    public function createDatabase(): void
    {
        echo "🗄️  Creating database '{$this->dbName}'...\n";
        
        $this->pdo->exec("
            CREATE DATABASE IF NOT EXISTS `{$this->dbName}` 
            CHARACTER SET utf8mb4 
            COLLATE utf8mb4_unicode_ci
        ");
        
        $this->pdo->exec("USE `{$this->dbName}`");
        echo "✅ Database created/selected\n";
    }
    
    public function runSchema(): void
    {
        echo "\n📋 Running core schema...\n";
        
        $schemaFile = __DIR__ . '/01_create_database.sql';
        if (!file_exists($schemaFile)) {
            throw new RuntimeException("Schema file not found: {$schemaFile}");
        }
        
        $sql = file_get_contents($schemaFile);
        $statements = $this->splitSql($sql);
        
        $total = count($statements);
        $current = 0;
        
        echo "Running {$total} statements...\n";
        
        foreach ($statements as $stmt) {
            $stmt = trim($stmt);
            if ($stmt === '') continue;
            
            try {
                $this->pdo->exec($stmt);
            } catch (PDOException $e) {
                // Some statements might fail if already exist (like CREATE DATABASE)
                // but we continue for others
                if ($e->getCode() !== '42S01' && $e->getCode() !== '42000') {
                    echo "⚠️  Warning: " . $e->getMessage() . "\n";
                }
            }
        }
        
        echo "✅ Core schema completed\n";
    }
    
    public function runSeedData(): void
    {
        echo "\n🌱 Running seed data...\n";
        
        $seedFile = __DIR__ . '/02_seed_data.sql';
        if (!file_exists($seedFile)) {
            echo "⚠️  Seed file not found, skipping\n";
            return;
        }
        
        $sql = file_get_contents($seedFile);
        $statements = $this->splitSql($sql);
        
        $total = count($statements);
        $success = 0;
        $errors = 0;
        
        echo "Running {$total} seed statements...\n";
        
        foreach ($statements as $stmt) {
            $stmt = trim($stmt);
            if ($stmt === '') continue;
            
            try {
                $this->pdo->exec($stmt);
                $success++;
            } catch (PDOException $e) {
                // Some inserts might fail due to duplicates (ON DUPLICATE KEY)
                // but we count them as errors for visibility
                if (strpos($e->getMessage(), 'Duplicate entry') === false) {
                    echo "⚠️  Error: " . $e->getMessage() . "\n";
                }
                $errors++;
            }
        }
        
        echo "✅ Seed data completed: {$success} succeeded, {$errors} errors\n";
    }
    
    public function verifySetup(): void
    {
        echo "\n🔍 Verifying database setup...\n";
        
        $tables = [
            'usuarios',
            'plantillas',
            'ordenes',
            'eventos',
            'invitados',
            'fotos_evento',
            'actividades',
            'configuracion',
            'email_logs',
            'notificaciones',
            'cupones',
            'planes_suscripcion',
            'suscripciones',
            'pagos_suscripcion',
            'auditoria',
            'migrations'
        ];
        
        foreach ($tables as $table) {
            try {
                $count = $this->pdo->query("SELECT COUNT(*) as c FROM `{$table}`")->fetch()['c'];
                echo "  ✅ {$table}: {$count} records\n";
            } catch (PDOException $e) {
                echo "  ❌ {$table}: " . $e->getMessage() . "\n";
            }
        }
        
        // Check views
        $views = ['v_eventos_completos', 'v_invitados_rsvp', 'v_evento_stats', 'v_ordenes_completas'];
        foreach ($views as $view) {
            try {
                $count = $this->pdo->query("SELECT COUNT(*) as c FROM `{$view}`")->fetch()['c'];
                echo "  ✅ VIEW {$view}: {$count} records\n";
            } catch (PDOException $e) {
                echo "  ❌ VIEW {$view}: " . $e->getMessage() . "\n";
            }
        }
        
        echo "\n";
    }
    
    public function runMigrations(): void
    {
        echo "\n🔄 Running migrations...\n";
        
        // Include and run migration runner
        require_once __DIR__ . '/migrate.php';
        $runner = new MigrationRunner();
        $runner->runMigrations();
    }
    
    public function fullSetup(): void
    {
        echo str_repeat("=", 60) . "\n";
        echo "🚀 INVITA DATABASE SETUP\n";
        echo str_repeat("=", 60) . "\n\n";
        
        $startTime = microtime(true);
        
        try {
            $this->createDatabase();
            $this->runSchema();
            $this->runSeedData();
            $this->runMigrations();
            $this->verifySetup();
            
            $endTime = microtime(true);
            $duration = round($endTime - $startTime, 2);
            
            echo str_repeat("=", 60) . "\n";
            echo "🎉 SETUP COMPLETED SUCCESSFULLY!\n";
            echo "⏱️  Time: {$duration}s\n";
            echo str_repeat("=", 60) . "\n";
            
        } catch (Throwable $e) {
            echo "\n❌ SETUP FAILED: " . $e->getMessage() . "\n";
            echo $e->getTraceAsString() . "\n";
            exit(1);
        }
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
                    $i++;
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
        
        $buffer = trim($buffer);
        if ($buffer !== '') {
            $statements[] = $buffer;
        }
        
        return array_filter($statements, function($s) { return trim($s) !== ''; });
    }
}

// Run if called directly
if (php_sapi_name() === 'cli') {
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();
    
    $setup = new DatabaseSetup();
    $setup->fullSetup();
}