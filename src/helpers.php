<?php

/**
 * Helper functions globales
 */

declare(strict_types=1);

/**
 * Formatear moneda MXN
 */
function formatMXN(float $amount): string
{
    return '$' . number_format($amount, 2, '.', ',') . ' MXN';
}

/**
 * Generar slug URL-friendly
 */
function slugify(string $text, int $maxLength = 80): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    $text = trim($text, '-');
    return substr($text, 0, $maxLength);
}

/**
 * Sanitizar HTML output
 */
function e(string $string): string
{
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Redireccionar con mensaje flash
 */
function redirectWithMessage(string $url, string $message, string $type = 'success'): never
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = $type;
    header('Location: ' . $url);
    exit;
}

/**
 * Generar CSRF token
 */
function csrfToken(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verificar CSRF token
 */
function verifyCsrfToken(string $token): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Formatear fecha en español
 */
function formatDateES(string $date, string $format = 'd \d\e F \d\e Y'): string
{
    $dt = new DateTime($date);
    $months = [
        1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
        5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
        9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre'
    ];
    
    $day = (int)$dt->format('j');
    $month = $months[(int)$dt->format('n')];
    $year = $dt->format('Y');
    
    return "{$day} de {$month} de {$year}";
}

/**
 * Formatear hora
 */
function formatTime(string $time): string
{
    $dt = new DateTime($time);
    return $dt->format('H:i');
}

/**
 * Verificar si es AJAX
 */
function isAjax(): bool
{
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Obtener IP real del cliente
 */
function getClientIp(): string
{
    $keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
    
    foreach ($keys as $key) {
        if (!empty($_SERVER[$key])) {
            $ips = explode(',', $_SERVER[$key]);
            return trim($ips[0]);
        }
    }
    return 'unknown';
}

/**
 * Validar email
 */
function isValidEmail(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validar teléfono mexicano
 */
function isValidMexicanPhone(string $phone): bool
{
    // Limpiar
    $phone = preg_replace('/[^0-9]/', '', $phone);
    
    // 10 dígitos (celular) o 10 dígitos (fijo con lada)
    return preg_match('/^[0-9]{10}$/', $phone) === 1;
}

/**
 * Formatear teléfono mexicano para display
 */
function formatMexicanPhone(string $phone): string
{
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($phone) === 10) {
        return substr($phone, 0, 2) . ' ' . substr($phone, 2, 4) . ' ' . substr($phone, 6, 4);
    }
    return $phone;
}

/**
 * Generar nombre de archivo único
 */
function uniqueFilename(string $originalName): string
{
    $ext = pathinfo($originalName, PATHINFO_EXTENSION);
    $name = pathinfo($originalName, PATHINFO_FILENAME);
    $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $name);
    return $safeName . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
}

/**
 * Calcular edad desde fecha de nacimiento
 */
function calculateAge(string $birthDate): int
{
    $birth = new DateTime($birthDate);
    $today = new DateTime();
    return $today->diff($birth)->y;
}

/**
 * Verificar si una fecha es futura
 */
function isFutureDate(string $date): bool
{
    $dateObj = new DateTime($date);
    $today = new DateTime();
    $today->setTime(0, 0, 0);
    return $dateObj > $today;
}

/**
 * Obtener diferencia de tiempo legible
 */
function timeAgo(string $date): string
{
    $created = new DateTime($date);
    $now = new DateTime();
    $diff = $now->diff(new DateTime($date));
    
    if ($diff->y > 0) return $diff->y . ' año' . ($diff->y > 1 ? 's' : '') . ' atrás';
    if ($diff->m > 0) return $diff->m . ' mes' . ($diff->m > 1 ? 'es' : '') . ' atrás';
    if ($diff->d > 0) return $diff->d . ' día' . ($diff->d > 1 ? 's' : '') . ' atrás';
    if ($diff->h > 0) return $diff->h . ' hora' . ($diff->h > 1 ? 's' : '') . ' atrás';
    if ($diff->i > 0) return $diff->i . ' minuto' . ($diff->i > 1 ? 's' : '') . ' atrás';
    return 'Hace unos segundos';
}

/**
 * Generar color aleatorio pastel
 */
function randomPastelColor(): string
{
    $r = rand(180, 230);
    $g = rand(180, 230);
    $b = rand(180, 230);
    return sprintf('#%02x%02x%02x', $r, $g, $b);
}

/**
 * Truncar texto con elipsis
 */
function truncate(string $text, int $length = 100, string $suffix = '...'): string
{
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    return mb_substr($text, 0, $length - mb_strlen($suffix)) . $suffix;
}

/**
 * Verificar si una solicitud es HTTPS
 */
function isHttps(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on') {
        return true;
    }
    return false;
}

/**
 * Obtener URL base de la aplicación
 */
function appUrl(string $path = ''): string
{
    $base = $_ENV['APP_URL'] ?? (isHttps() ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'];
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

/**
 * Formatear bytes a formato legible
 */
function formatBytes(int $bytes, int $precision = 2): string
{
    if ($bytes === 0) return '0 Bytes';
    
    $units = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
    $i = floor(log($bytes) / log(1024));
    $i = min($i, count($units) - 1);
    
    return round($bytes / pow(1024, $i), $precision) . ' ' . $units[$i];
}