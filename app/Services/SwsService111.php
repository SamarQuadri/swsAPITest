<?php
namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SwsService
{
    private string $baseUrl;
    private string $projectId;
    private string $aesKey;
    private string $iv;

    public function __construct()
    {
        $this->baseUrl   = env('SWS_BASE_URL', 'https://sws.delhi.gov.in/swsdelhiservice');
        $this->projectId = env('SWS_PROJECT_ID', '5076976768971');
        $this->aesKey    = env('SWS_AES_KEY', 'L/ouEM9aCZSBZJTe8BRrrtFRSGVs9PLIcMExxMZDxTA=');
        $this->iv        = env('SWS_IV', 'aKn2y7oHIV9OvZOqGrLGfQ==');
    }

    public function getSwsProfile(string $swsAuthToken): array
    {
        try {
            Log::info('Calling SWS API', [
                'url'       => $this->baseUrl . '/api/SwsService/getswsprofile',
                'projectId' => $this->projectId,
            ]);

            $response = Http::withHeaders([
                'swskey'       => $this->projectId,
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
            ])->timeout(30)->post($this->baseUrl . '/api/SwsService/getswsprofile', [
                'swsAuthToken' => $swsAuthToken,
            ]);

            Log::info('SWS API Response', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            if ($response->successful()) {
                $data = $response->json();

                // If the response contains encrypted data, decrypt it
                if (isset($data['encryptedData'])) {
                    $decryptedData         = $this->decryptResponse($data['encryptedData']);
                    $data['decryptedData'] = $decryptedData;
                    $data['parsedData']    = $this->parseDecryptedData($decryptedData);
                }

                return [
                    'success'     => true,
                    'data'        => $data,
                    'http_status' => $response->status(),
                ];
            }

            return [
                'success'       => false,
                'error'         => 'SWS API request failed',
                'http_status'   => $response->status(),
                'response_body' => $response->body(),
            ];

        } catch (\Exception $e) {
            Log::error('SWS API Exception: ' . $e->getMessage());

            return [
                'success'     => false,
                'error'       => $e->getMessage(),
                'http_status' => 500,
            ];
        }
    }

    private function decryptResponse(string $encryptedData): ?string
    {
        try {
            $key = base64_decode($this->aesKey);
            $iv  = base64_decode($this->iv);

            // URL decode and base64 decode
            $encryptedData = urldecode($encryptedData);
            $cipherRaw     = base64_decode($encryptedData);

            if ($cipherRaw === false) {
                return null;
            }

            // Try different decryption options
            $options = [
                OPENSSL_RAW_DATA,
                OPENSSL_ZERO_PADDING,
                OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING,
            ];

            foreach ($options as $opt) {
                $decrypted = openssl_decrypt($cipherRaw, 'aes-256-cbc', $key, $opt, $iv);
                if (! empty($decrypted) && $this->isValidDecryptedData($decrypted)) {
                    return $decrypted;
                }
            }

            return null;

        } catch (\Exception $e) {
            Log::error('Decryption error: ' . $e->getMessage());
            return null;
        }
    }

    private function isValidDecryptedData(string $data): bool
    {
        return ! empty($data) && substr_count($data, '#') >= 2;
    }

    private function parseDecryptedData(string $decryptedData): array
    {
        $parts = explode('#', $decryptedData, 3);

        return [
            'flag'   => $parts[0] ?? null,
            'userId' => $parts[1] ?? null,
            'token'  => $parts[2] ?? null,
            'raw'    => $decryptedData,
        ];
    }

    // Method to encrypt data if needed for other SWS endpoints
    public function encryptData(string $data): string
    {
        $key = base64_decode($this->aesKey);
        $iv  = base64_decode($this->iv);

        $encrypted = openssl_encrypt(
            $data,
            'aes-256-cbc',
            $key,
            OPENSSL_RAW_DATA,
            $iv
        );

        return urlencode(base64_encode($encrypted));
    }
}
