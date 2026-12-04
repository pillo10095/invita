<?php

/**
 * Mercado Pago configuration
 */

declare(strict_types=1);

namespace Invita\Config;

class MercadoPagoConfig
{
    public static function getAccessToken(): string
    {
        return $_ENV['MP_ACCESS_TOKEN'] ?? '';
    }

    public static function getPublicKey(): string
    {
        return $_ENV['MP_PUBLIC_KEY'] ?? '';
    }

    public static function getWebhookSecret(): string
    {
        return $_ENV['MP_WEBHOOK_SECRET'] ?? '';
    }

    public static function isSandbox(): bool
    {
        return str_starts_with(self::getAccessToken(), 'TEST-') || 
               str_starts_with(self::getAccessToken(), 'APP_USR-') === false;
    }

    public static function getBaseUrl(): string
    {
        return self::isSandbox() 
            ? 'https://api.mercadopago.com' 
            : 'https://api.mercadopago.com';
    }
}