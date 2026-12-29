<?php

namespace App\Services;

use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmNotificationService
{
    /**
     * Send transaction validation push notification to relevant Bendahara Unit devices.
     */
    public function sendTransactionValidationNotification(Transaksi $transaksi, string $decision): void
    {
        $recipients = User::where('role', 'bendahara_unit')
            ->where('id_unit', $transaksi->id_unit)
            ->whereNotNull('fcm_token')
            ->where('fcm_token', '!=', '')
            ->get();

        if ($recipients->isEmpty()) {
            return;
        }

        $formattedNominal = 'Rp '.number_format((float) $transaksi->nominal, 0, ',', '.');
        $jenisText = $transaksi->jenis_transaksi === 'masuk' ? 'Penerimaan Kas' : 'Pengeluaran Kas';

        if ($decision === 'disetujui') {
            $title = "Transaksi {$jenisText} Disetujui";
            $body = "Pencatatan '{$transaksi->keterangan}' senilai {$formattedNominal} telah disetujui dan dibukukan.";
        } else {
            $catatan = $transaksi->catatan_validasi ?: 'Perlu perbaikan bukti atau akun transaksi.';
            $title = "Transaksi {$jenisText} Ditolak";
            $body = "Pencatatan '{$transaksi->keterangan}' senilai {$formattedNominal} ditolak. Catatan: {$catatan}";
        }

        $data = [
            'type' => $decision === 'disetujui' ? 'approved' : 'rejected',
            'id_transaksi' => (string) $transaksi->id_transaksi,
            'status' => (string) $transaksi->status,
            'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
        ];

        foreach ($recipients as $recipient) {
            $this->sendToToken($recipient->fcm_token, $title, $body, $data, $recipient);
        }
    }

    /**
     * Send a push notification to a single FCM device token via FCM HTTP v1 API.
     *
     * @param  array<string, string>  $data
     */
    public function sendToToken(string $token, string $title, string $body, array $data = [], ?User $owner = null): bool
    {
        $credentials = $this->loadCredentials();
        if ($credentials === null) {
            return false;
        }

        $accessToken = $this->getAccessToken($credentials);
        if ($accessToken === null) {
            return false;
        }

        $projectId = $credentials['project_id'];
        $endpoint = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        $payload = [
            'message' => [
                'token' => $token,
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
                'data' => $data,
                'android' => [
                    'priority' => 'HIGH',
                    'notification' => [
                        'channel_id' => 'bjfin_high_priority_channel',
                        'sound' => 'default',
                    ],
                ],
            ],
        ];

        try {
            $response = Http::withToken($accessToken)
                ->timeout(10)
                ->post($endpoint, $payload);

            if ($response->successful()) {
                return true;
            }

            // Clear stale token if Firebase reports the registration is no longer valid
            if (in_array($response->status(), [404, 410], true) && $owner !== null) {
                $owner->update(['fcm_token' => null]);
            }

            Log::warning('FCM push notification failed.', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return false;
        } catch (\Throwable $e) {
            Log::warning('FCM push notification exception: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Load Firebase Service Account credentials JSON from configured path.
     *
     * @return array<string, mixed>|null
     */
    protected function loadCredentials(): ?array
    {
        $path = config('services.fcm.credentials_path');
        if (empty($path) || !is_file($path)) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (!is_array($decoded) || empty($decoded['project_id']) || empty($decoded['client_email']) || empty($decoded['private_key'])) {
            Log::warning('FCM credentials JSON is invalid or incomplete.', ['path' => $path]);

            return null;
        }

        return $decoded;
    }

    /**
     * Exchange a signed JWT (RS256) for a short-lived Google OAuth2 access token.
     *
     * @param  array<string, mixed>  $credentials
     */
    protected function getAccessToken(array $credentials): ?string
    {
        $cacheKey = 'fcm_oauth_token_'.md5((string) $credentials['client_email']);

        return Cache::remember($cacheKey, now()->addMinutes(50), function () use ($credentials) {
            $now = time();
            $header = $this->base64UrlEncode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claims = $this->base64UrlEncode((string) json_encode([
                'iss' => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            $signingInput = "{$header}.{$claims}";
            $signature = '';
            $signed = openssl_sign($signingInput, $signature, (string) $credentials['private_key'], OPENSSL_ALGO_SHA256);

            if (!$signed) {
                Log::warning('Failed to sign FCM JWT with service account private key.');

                return null;
            }

            $jwt = "{$signingInput}.".$this->base64UrlEncode($signature);

            $response = Http::asForm()
                ->timeout(10)
                ->post('https://oauth2.googleapis.com/token', [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);

            if (!$response->successful()) {
                Log::warning('Failed to obtain FCM OAuth2 access token.', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return null;
            }

            return $response->json('access_token');
        });
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
