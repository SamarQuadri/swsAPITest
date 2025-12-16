<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TestSwsController extends Controller
{
    private $key;
    private $iv;
    private $projectId;
    private $baseUrl;

    public function __construct()
    {
        $this->key       = env('SWS_AES_KEY', 'L/ouEM9aCZSBZJTe8BRrrtFRSGVs9PLIcMExxMZDxTA=');
        $this->iv        = env('SWS_IV', 'aKn2y7oHIV9OvZOqGrLGfQ==');
        $this->projectId = env('SWS_PROJECT_ID', '5076976768971');
        $this->baseUrl   = env('SWS_BASE_URL', 'https://sws.delhi.gov.in/swsdelhiservice');
    }

    public function testPage()
    {
        $envInfo = [
            'project_id'     => $this->projectId,
            'base_url'       => $this->baseUrl,
            'key_configured' => ! empty($this->key),
            'iv_configured'  => ! empty($this->iv),
        ];

        return view('test-sws', compact('envInfo'));
    }

    public function handleTest(Request $request)
    {
        $action       = $request->input('action');
        $cipherText   = $request->input('cipherText');
        $swsAuthToken = $request->input('swsAuthToken');

        Log::info('Test request', ['action' => $action, 'cipherText_length' => strlen($cipherText)]);

        if ($action === 'decrypt') {
            return $this->handleDecryption($cipherText);
        } elseif ($action === 'api') {
            return $this->handleApiCall($swsAuthToken);
        }

        return response()->json(['error' => 'Invalid action']);
    }

    private function handleDecryption($cipherText)
    {
        try {
            $results = $this->AES256Decrypt($cipherText);

            return response()->json([
                'success'   => true,
                'decrypted' => $results,
            ]);

        } catch (\Exception $e) {
            Log::error('Decryption error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error'   => $e->getMessage(),
            ]);
        }
    }

    private function handleApiCall($swsAuthToken)
    {
        if (! $swsAuthToken) {
            return response()->json([
                'success' => false,
                'error'   => 'swsAuthToken is required',
            ]);
        }

        try {
            Log::info('Calling SWS API', [
                'url'               => $this->baseUrl . '/api/SwsService/getswsprofile',
                'project_id'        => $this->projectId,
                'auth_token_length' => strlen($swsAuthToken),
            ]);

            // Create HTTP client with SSL verification disabled for development
            $client = Http::withOptions([
                'verify'          => false, // Disable SSL verification
                'timeout'         => 30,
                'connect_timeout' => 10,
            ])->withHeaders([
                'swskey'       => $this->projectId,
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
                'User-Agent'   => 'Laravel-SWS-Client/1.0',
            ]);

            $response = $client->post($this->baseUrl . '/api/SwsService/getswsprofile', [
                'swsAuthToken' => $swsAuthToken,
            ]);

            $responseData = [
                'success'     => $response->successful(),
                'http_status' => $response->status(),
                'headers'     => $response->headers(),
                'body'        => $response->body(),
                'json'        => $response->json() ?? ['error' => 'Invalid JSON response'],
            ];

            Log::info('SWS API Response', $responseData);

            return response()->json($responseData);

        } catch (\Exception $e) {
            Log::error('SWS API Exception: ' . $e->getMessage());

            return response()->json([
                'success'     => false,
                'error'       => $e->getMessage(),
                'http_status' => 500,
            ]);
        }
    }

    private function AES256Decrypt($cipherText)
    {
        $key = base64_decode($this->key);
        $iv  = base64_decode($this->iv);

        if ($key === false) {
            throw new \Exception('Failed to decode key from base64');
        }

        if ($iv === false) {
            throw new \Exception('Failed to decode IV from base64');
        }

        // Step 1: URL decode
        $cipherText = urldecode($cipherText);

        // Step 2: Base64 decode
        $cipherRaw = base64_decode($cipherText);

        if ($cipherRaw === false) {
            throw new \Exception('Base64 decoding failed for cipher text');
        }

        // Try different flag combinations
        $options = [
            OPENSSL_RAW_DATA                        => 'OPENSSL_RAW_DATA',
            OPENSSL_ZERO_PADDING                    => 'OPENSSL_ZERO_PADDING',
            OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING => 'OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING',
        ];

        $results = [];

        foreach ($options as $opt => $optName) {
            $decrypted = openssl_decrypt($cipherRaw, 'aes-256-cbc', $key, $opt, $iv);

            if ($decrypted !== false && ! empty(trim($decrypted))) {
                // Remove null bytes and trim
                $cleaned = rtrim($decrypted, "\0");
                $cleaned = trim($cleaned);

                if (! empty($cleaned)) {
                    $results[] = [
                        'option'     => $optName,
                        'decrypted'  => $cleaned,
                        'hex'        => bin2hex($decrypted),
                        'length'     => strlen($cleaned),
                        'raw_length' => strlen($decrypted),
                    ];
                }
            }
        }

        if (empty($results)) {
            // Try with no padding
            $decrypted = openssl_decrypt($cipherRaw, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
            if ($decrypted !== false) {
                $cleaned = rtrim($decrypted, "\0");
                $cleaned = trim($cleaned);
                if (! empty($cleaned)) {
                    $results[] = [
                        'option'     => 'OPENSSL_RAW_DATA (manual trim)',
                        'decrypted'  => $cleaned,
                        'hex'        => bin2hex($decrypted),
                        'length'     => strlen($cleaned),
                        'raw_length' => strlen($decrypted),
                    ];
                }
            }
        }

        if (empty($results)) {
            throw new \Exception('All decryption attempts failed');
        }

        return $results;
    }
}
