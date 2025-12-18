<?php
/**
 * FcmService - Firebase Cloud Messaging integration (HTTP v1 API)
 * Sends push notifications to Android devices without external SDKs
 */

declare(strict_types=1);

namespace App\Services\Push;

class FcmService
{
    private string $projectId;
    private string $serviceAccountPath;
    private ?string $accessToken = null;
    private ?int $tokenExpiry = null;

    public function __construct(string $projectId, string $serviceAccountPath)
    {
        $this->projectId = $projectId;
        $this->serviceAccountPath = $serviceAccountPath;

        if (!file_exists($serviceAccountPath)) {
            throw new \RuntimeException("FCM service account file not found: {$serviceAccountPath}");
        }
    }

    /**
     * Send push notification to device
     *
     * @param string $fcmToken Device FCM token
     * @param array $notification Notification data (title, body, type, entity_id)
     * @return array ['success' => bool, 'error' => string|null, 'is_permanent' => bool]
     */
    public function sendToDevice(string $fcmToken, array $notification): array
    {
        try {
            // Get OAuth2 access token
            $accessToken = $this->getAccessToken();

            if (!$accessToken) {
                return [
                    'success' => false,
                    'error' => 'Failed to obtain FCM access token',
                    'is_permanent' => false,
                ];
            }

            // Build FCM payload (data-only for Android control)
            $payload = [
                'message' => [
                    'token' => $fcmToken,
                    'data' => [
                        'title' => $notification['title'] ?? 'Notification',
                        'body' => $notification['message'] ?? '',
                        'type' => $notification['type'] ?? 'default',
                        'entity_id' => (string)($notification['related_id'] ?? ''),
                        'entity_type' => $notification['related_type'] ?? '',
                        'click_action' => $this->getClickAction($notification),
                    ],
                    // Android-specific options
                    'android' => [
                        'priority' => 'high',
                        'ttl' => '86400s', // 24 hours
                    ],
                ],
            ];

            // Send HTTP request to FCM
            $url = "https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send";

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' . $accessToken,
                    'Content-Type: application/json',
                ],
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_TIMEOUT => 10,
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            // Parse response
            $responseData = json_decode($response, true);

            if ($httpCode === 200) {
                return [
                    'success' => true,
                    'error' => null,
                    'is_permanent' => false,
                ];
            }

            // Handle FCM errors
            $errorCode = $responseData['error']['status'] ?? 'UNKNOWN';
            $errorMessage = $responseData['error']['message'] ?? 'Unknown error';

            // Determine if error is permanent (invalidate token)
            $permanentErrors = [
                'NOT_FOUND',           // Token no longer valid
                'INVALID_ARGUMENT',    // Malformed token
                'UNREGISTERED',        // App uninstalled
            ];

            $isPermanent = in_array($errorCode, $permanentErrors);

            return [
                'success' => false,
                'error' => "{$errorCode}: {$errorMessage}",
                'is_permanent' => $isPermanent,
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'is_permanent' => false,
            ];
        }
    }

    /**
     * Get OAuth2 access token for FCM API
     * Uses service account JSON with JWT
     */
    private function getAccessToken(): ?string
    {
        // Return cached token if still valid
        if ($this->accessToken && $this->tokenExpiry && time() < $this->tokenExpiry - 300) {
            return $this->accessToken;
        }

        try {
            // Load service account credentials
            $credentials = json_decode(file_get_contents($this->serviceAccountPath), true);

            if (!$credentials || !isset($credentials['private_key'], $credentials['client_email'])) {
                throw new \RuntimeException('Invalid service account file');
            }

            // Create JWT
            $now = time();
            $header = ['alg' => 'RS256', 'typ' => 'JWT'];
            $payload = [
                'iss' => $credentials['client_email'],
                'sub' => $credentials['client_email'],
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            ];

            $encodedHeader = $this->base64UrlEncode(json_encode($header));
            $encodedPayload = $this->base64UrlEncode(json_encode($payload));

            $signature = '';
            openssl_sign(
                "{$encodedHeader}.{$encodedPayload}",
                $signature,
                $credentials['private_key'],
                OPENSSL_ALGO_SHA256
            );

            $encodedSignature = $this->base64UrlEncode($signature);
            $jwt = "{$encodedHeader}.{$encodedPayload}.{$encodedSignature}";

            // Exchange JWT for access token
            $ch = curl_init('https://oauth2.googleapis.com/token');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query([
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]),
                CURLOPT_TIMEOUT => 10,
            ]);

            $response = curl_exec($ch);
            curl_close($ch);

            $data = json_decode($response, true);

            if (isset($data['access_token'])) {
                $this->accessToken = $data['access_token'];
                $this->tokenExpiry = $now + ($data['expires_in'] ?? 3600);
                return $this->accessToken;
            }

            return null;

        } catch (\Exception $e) {
            error_log("FCM: Failed to get access token: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Generate Android deep link based on notification type
     */
    private function getClickAction(array $notification): string
    {
        $type = $notification['type'] ?? 'default';
        $entityId = $notification['related_id'] ?? '';

        switch ($type) {
            case 'task_assigned':
            case 'task_completed':
                return "app://tasks/{$entityId}";

            case 'calendar_alert_90':
            case 'calendar_alert_30':
                return "app://calendar/{$entityId}";

            default:
                return "app://notifications";
        }
    }

    /**
     * Base64 URL-safe encode
     */
    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
