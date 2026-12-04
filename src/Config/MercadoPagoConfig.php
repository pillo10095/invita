<?php

/**
 * Mercado Pago Configuration
 */

declare(strict_types=1);

namespace Invita\Config;

class MercadoPagoConfig
{
    /**
     * Get Mercado Pago Access Token from environment
     */
    public static function getAccessToken(): string
    {
        return $_ENV['MP_ACCESS_TOKEN'] ?? '';
    }

    /**
     * Get Mercado Pago Public Key from environment
     */
    public static function getPublicKey(): string
    {
        return $_ENV['MP_PUBLIC_KEY'] ?? '';
    }

    /**
     * Get Mercado Pago Webhook Secret from environment
     */
    public static function getWebhookSecret(): string
    {
        return $_ENV['MP_WEBHOOK_SECRET'] ?? '';
    }

    /**
     * Get Mercado Pago Base URL
     */
    public static function getBaseUrl(): string
    {
        // Production: https://api.mercadopago.com
        // Sandbox: https://api.mercadopago.com (same, but with sandbox credentials)
        return 'https://api.mercadopago.com';
    }

    /**
     * Check if we're in sandbox mode
     */
    public static function isSandbox(): bool
    {
        $token = self::getAccessToken();
        return str_starts_with($token, 'TEST-') || str_starts_with($token, 'APP_USR-TEST');
    }
}