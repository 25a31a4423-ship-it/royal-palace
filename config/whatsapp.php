<?php
declare(strict_types=1);

/**
 * Optional WhatsApp Business Cloud API Configuration.
 *
 * By default, the app uses WhatsApp Click-to-Chat (wa.me) which requires
 * zero API credentials. To enable automatic server-side sending via Meta's
 * WhatsApp Business Cloud API, set these environment variables on Apache/XAMPP
 * or update the fallback values below (never commit live tokens to git).
 */
function get_whatsapp_cloud_config(): array
{
    $token = (string) (getenv('WHATSAPP_CLOUD_ACCESS_TOKEN') ?: '');
    $phoneNumberId = (string) (getenv('WHATSAPP_CLOUD_PHONE_NUMBER_ID') ?: '');
    $apiVersion = (string) (getenv('WHATSAPP_CLOUD_API_VERSION') ?: 'v21.0');

    return [
        'access_token' => trim($token),
        'phone_number_id' => trim($phoneNumberId),
        'api_version' => trim($apiVersion) ?: 'v21.0',
        'enabled' => trim($token) !== '' && trim($phoneNumberId) !== '',
    ];
}
