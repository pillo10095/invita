<?php

/**
 * Token Service - Genera tokens únicos URL-safe
 */

declare(strict_types=1);

namespace Invita\Service;

class TokenService
{
    /**
     * Genera token único de 64 caracteres (32 bytes = 64 hex chars)
     * URL-safe, cryptographically secure
     */
    public static function generateUniqueToken(int $bytes = 32): string
    {
        return bin2hex(random_bytes($bytes));
    }

    /**
     * Genera token corto para RSVP (16 chars = 8 bytes)
     */
    public static function generateRsvpToken(int $bytes = 8): string
    {
        return bin2hex(random_bytes($bytes));
    }

    /**
     * Genera token alfanumérico URL-safe (base64url)
     */
    public static function generateUrlSafeToken(int $bytes = 32): string
    {
        $token = base64_encode(random_bytes($bytes));
        // Hacer URL-safe: reemplazar + por -, / por _, quitar =
        return rtrim(strtr($token, '+/', '-_'), '=');
    }

    /**
     * Genera slug único para eventos
     */
    public static function generateEventSlug(string $title): string
    {
        $slug = strtolower(trim($title));
        $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
        $slug = preg_replace('/[\s-]+/', '-', $slug);
        $slug = trim($slug, '-');
        $slug = substr($slug, 0, 80);
        
        return $slug;
    }

    /**
     * Verifica si un token tiene formato válido (hex)
     */
    public static function isValidHexToken(string $token, int $expectedLength = 64): bool
    {
        return strlen($token) === $expectedLength && ctype_xdigit($token);
    }

    /**
     * Verifica si un token RSVP tiene formato válido
     */
    public static function isValidRsvpToken(string $token): bool
    {
        return self::isValidHexToken($token, 32); // 16 bytes = 32 hex chars
    }
}