<?php

/**
 * Mercado Pago Service
 */

declare(strict_types=1);

namespace Invita\Service;

use Invita\Config\MercadoPagoConfig;
use MercadoPago\Client\Preference\PreferenceClient;
use MercadoPago\MercadoPagoConfig as MPConfig;

class MercadoPagoService
{
    private PreferenceClient $client;

    public function __construct()
    {
        MPConfig::setAccessToken(MercadoPagoConfig::getAccessToken());
        $this->client = new PreferenceClient();
    }

    /**
     * Crear preferencia de pago (Checkout Pro)
     */
    public function createPreference(array $data): array
    {
        try {
            $preference = $this->client->create($data);
            return [
                'success' => true,
                'preference_id' => $preference->id,
                'init_point' => $preference->init_point,
                'sandbox_init_point' => $preference->sandbox_init_point,
            ];
        } catch (\Exception $e) {
            error_log("MercadoPago create preference error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Obtener información de una preferencia
     */
    public function getPreference(string $preferenceId): array
    {
        try {
            $preference = $this->client->get($preferenceId);
            return [
                'success' => true,
                'data' => $preference
            ];
        } catch (\Exception $e) {
            error_log("MercadoPago get preference error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Verificar firma de webhook
     */
    public function verifyWebhookSignature(string $payload, string $signature, string $requestId): bool
    {
        $secret = MercadoPagoConfig::getWebhookSecret();
        if (empty($secret)) {
            return false;
        }

        // Mercado Pago usa HMAC SHA256
        // La firma viene en header x-signature: t=timestamp,v1=hash
        // Formato: "t=1234567890,v1=abcdef..."
        
        $parts = [];
        foreach (explode(',', $signature) as $part) {
            $part = trim($part);
            if (strpos($part, '=') === false) {
                continue; // Skip malformed parts
            }
            [$key, $value] = explode('=', $part, 2);
            $parts[trim($key)] = trim($value);
        }

        if (!isset($parts['t'], $parts['v1'])) {
            return false;
        }

        $timestamp = $parts['t'];
        $receivedHash = $parts['v1'];

        // Verificar que el timestamp sea numérico
        if (!ctype_digit($timestamp)) {
            return false;
        }

        // Verificar que el timestamp no sea muy viejo (5 minutos)
        if (abs(time() - (int)$timestamp) > 300) {
            return false;
        }

        // Calcular hash esperado: HMAC_SHA256(timestamp + "." + payload, secret)
        $manifest = "{$timestamp}.{$payload}";
        $expectedHash = hash_hmac('sha256', $manifest, $secret);

        return hash_equals($expectedHash, $receivedHash);
    }

    /**
     * Procesar notificación de webhook
     */
    public function processWebhook(array $notification): array
    {
        $topic = $notification['topic'] ?? '';
        $resourceId = $notification['resource_id'] ?? '';

        if ($topic === 'payment' && $resourceId) {
            // Obtener detalles del pago
            $paymentInfo = $this->getPaymentDetails($resourceId);
            return [
                'type' => 'payment',
                'payment_id' => $resourceId,
                'status' => $paymentInfo['status'] ?? 'unknown',
                'data' => $paymentInfo
            ];
        }

        if ($topic === 'merchant_order' && $resourceId) {
            return [
                'type' => 'merchant_order',
                'order_id' => $resourceId
            ];
        }

        return [
            'type' => 'unknown',
            'topic' => $topic
        ];
    }

    private function getPaymentDetails(string $paymentId): array
    {
        // Usar la API REST directamente para obtener detalles del pago
        $url = MercadoPagoConfig::getBaseUrl() . "/v1/payments/{$paymentId}";
        
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . MercadoPagoConfig::getAccessToken(),
                'Content-Type: application/json'
            ],
            CURLOPT_TIMEOUT => 30,
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            return ['error' => 'Failed to fetch payment details'];
        }

        return json_decode($response, true) ?? [];
    }

    /**
     * Crear datos de preferencia estándar para invita
     */
    public function buildInvitaPreference(array $params): array
    {
        $baseUrl = $_ENV['APP_URL'] ?? 'http://localhost:8000';
        
        return [
            'items' => [[
                'id' => $params['orden_id'],
                'title' => $params['titulo'] ?? 'Invitación Digital',
                'description' => $params['descripcion'] ?? 'Compra de plantilla de invitación',
                'picture_url' => $params['imagen_url'] ?? '',
                'category_id' => 'services',
                'quantity' => 1,
                'currency_id' => 'MXN',
                'unit_price' => (float)$params['monto'],
            ]],
            'payer' => [
                'name' => $params['payer_name'] ?? '',
                'surname' => $params['payer_surname'] ?? '',
                'email' => $params['payer_email'] ?? '',
                'phone' => [
                    'area_code' => '',
                    'number' => $params['payer_phone'] ?? ''
                ],
                'address' => [
                    'zip_code' => $params['payer_zip'] ?? '',
                    'street_name' => $params['payer_address'] ?? ''
                ]
            ],
            'back_urls' => [
                'success' => $baseUrl . '/pago/exito',
                'failure' => $baseUrl . '/pago/fallo',
                'pending' => $baseUrl . '/pago/pendiente'
            ],
            'auto_return' => 'approved',
            'external_reference' => $params['orden_id'],
            'notification_url' => $baseUrl . '/webhook/mercadopago',
            'expires' => false,
            'metadata' => [
                'orden_id' => $params['orden_id'],
                'usuario_id' => $params['usuario_id'] ?? 0,
                'plantilla_id' => $params['plantilla_id'] ?? 0
            ]
        ];
    }
}