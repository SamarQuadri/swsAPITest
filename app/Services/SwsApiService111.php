<?php
namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SwsApiService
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

    /**
     * Get SWS User Profile from Delhi Government API
     */
    public function getSwsProfile(string $swsAuthToken): array
    {
        try {
            Log::info('Calling SWS Profile API', [
                'url'        => $this->baseUrl . '/api/SwsService/getswsprofile',
                'project_id' => $this->projectId,
            ]);

            $response = Http::withHeaders([
                'swskey'       => $this->projectId,
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
            ])
                ->timeout(30)
                ->post($this->baseUrl . '/api/SwsService/getswsprofile', [
                    'swsAuthToken' => $swsAuthToken,
                ]);

            Log::info('SWS API Response Status: ' . $response->status());

            if ($response->successful()) {
                $data = $response->json();
                Log::info('SWS Profile API Success', $data);

                return [
                    'success'     => true,
                    'data'        => $data,
                    'http_status' => $response->status(),
                ];
            }

            Log::error('SWS API Error', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            return [
                'success'       => false,
                'error'         => 'SWS API returned error: ' . $response->status(),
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

    /**
     * Get Application Details from SWS API
     */
    public function getApplicationDetail(string $authToken, string $applicationNumber): array
    {
        try {
            Log::info('Calling SWS Application Detail API');

            $response = Http::withHeaders([
                'swskey'        => $this->projectId,
                'Authorization' => 'Bearer ' . $authToken,
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
            ])
                ->timeout(30)
                ->post($this->baseUrl . '/api/UnitRegistration/getapplicationdetail', [
                    'applicationNumber' => $applicationNumber,
                ]);

            Log::info('SWS Application Detail API Response Status: ' . $response->status());

            if ($response->successful()) {
                $data = $response->json();
                return [
                    'success'     => true,
                    'data'        => $data,
                    'http_status' => $response->status(),
                ];
            }

            return [
                'success'       => false,
                'error'         => 'SWS Application Detail API returned error: ' . $response->status(),
                'http_status'   => $response->status(),
                'response_body' => $response->body(),
            ];

        } catch (\Exception $e) {
            Log::error('SWS Application Detail API Exception: ' . $e->getMessage());

            return [
                'success'     => false,
                'error'       => $e->getMessage(),
                'http_status' => 500,
            ];
        }
    }

    /**
     * Decrypt SWS Token (as per the manual)
     */
    public function decryptSwsToken(string $encryptedToken): ?array
    {
        try {
            Log::info('Decrypting SWS Token');

            $key = base64_decode($this->aesKey);
            $iv  = base64_decode($this->iv);

            // URL decode first
            $encryptedToken = urldecode($encryptedToken);

            // Base64 decode
            $cipherText = base64_decode($encryptedToken);

            if ($cipherText === false) {
                Log::error('Failed to base64 decode token');
                return null;
            }

            // Decrypt using AES-256-CBC with Zero Padding (as per manual)
            $decrypted = openssl_decrypt(
                $cipherText,
                'AES-256-CBC',
                $key,
                OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING,
                $iv
            );

            if ($decrypted === false) {
                Log::error('Decryption failed');
                return null;
            }

            // Remove null padding
            $decrypted = rtrim($decrypted, "\0");

            // Split by # as per manual: serviceID#SwsApplicationId#SwsAuthToken
            $parts = explode('#', $decrypted, 3);

            if (count($parts) !== 3) {
                Log::error('Invalid decrypted token format', ['decrypted' => $decrypted]);
                return null;
            }

            Log::info('Token decrypted successfully', [
                'service_id'     => $parts[0],
                'application_id' => $parts[1],
                'auth_token'     => $parts[2],
            ]);

            return [
                'service_id'     => $parts[0],
                'application_id' => $parts[1],
                'auth_token'     => $parts[2],
            ];

        } catch (\Exception $e) {
            Log::error('Token decryption exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Test the SWS integration
     */
    public function testIntegration(): array
    {
        $testToken = "CRZPlgsdLCEImQZ%2FyshDyTX3ltzWDweEfzN4raEslr350Lh3%2BTcjaWxOwOtClp0ey9Ij%2FpOhVlnwr2BCXnFl9NxdEkfukJJbnncH0m4%2Fws8pCpZROsuCrW%2BeXSrG%2BuxxObqtfzGsOg%2FWFsOKFHkhCw%3D%3D";

        Log::info('Testing SWS Integration with sample token');

        // Step 1: Decrypt the token to get auth token
        $decrypted = $this->decryptSwsToken($testToken);

        if (! $decrypted) {
            return [
                'success' => false,
                'error'   => 'Token decryption failed',
            ];
        }

        // Step 2: Get profile using the auth token
        $profile = $this->getSwsProfile($decrypted['auth_token']);

        return [
            'success'          => true,
            'decrypted_token'  => $decrypted,
            'profile_response' => $profile,
        ];
    }
}
