<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TestAllAPIController extends Controller
{

    private $key;
    private $iv;
    private $projectId;
    private $baseUrl;

    public function __construct()
    {
        $this->key       = env('SWS_AES_KEY', 'rovwy+sb5Kw/vSs71J9a1/QuumJkuVm8Uu6i+nvA9po=');
        $this->iv        = env('SWS_IV', '2LBo05lA4yXPdld1TkTCKA==');
        $this->projectId = env('SWS_PROJECT_ID', '5078359675163');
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

        return view('fullapitest', compact('envInfo'));
    }

    public function handleTest(Request $request)
    {
        $action            = $request->input('action');
        $cipherText        = $request->input('cipherText');
        $swsAuthToken      = $request->input('swsAuthToken');
        $applicationNumber = $request->input('applicationNumber');
        $repoType          = $request->input('repoType');

        Log::info('Test request', ['action' => $action]);

        switch ($action) {
            case 'decrypt':
                return $this->handleDecryption($cipherText);
            case 'getswsprofile':
                return $this->handleGetSwsProfile($swsAuthToken);
            case 'getapplicationdetail':
                return $this->handleGetApplicationDetail($swsAuthToken, $applicationNumber);
            case 'listuserrepo':
                return $this->handleListUserRepo($swsAuthToken, $repoType);
            case 'getdistricts':
                return $this->handleGetDistricts();
            case 'getstatuscodelist':
                return $this->handleGetStatusCodeList();
            case 'updatestatus':
                return $this->handleUpdateStatus($request->all());
            default:
                return response()->json(['error' => 'Invalid action']);
        }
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

    private function handleGetSwsProfile($swsAuthToken)
    {
        if (! $swsAuthToken) {
            return response()->json([
                'success' => false,
                'error'   => 'swsAuthToken is required',
            ]);
        }

        try {
            $client = Http::withOptions([
                'verify'  => false,
                'timeout' => 30,
            ])->withHeaders([
                'swskey'       => $this->projectId,
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
            ]);

            $response = $client->post($this->baseUrl . '/api/SwsService/getswsprofile', [
                'swsAuthToken' => $swsAuthToken,
            ]);

            return response()->json([
                'success'     => $response->successful(),
                'http_status' => $response->status(),
                'body'        => $response->body(),
                'json'        => $response->json() ?? ['error' => 'Invalid JSON response'],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success'     => false,
                'error'       => $e->getMessage(),
                'http_status' => 500,
            ]);
        }
    }

    private function handleGetApplicationDetail($authToken, $applicationNumber)
    {
        if (! $authToken || ! $applicationNumber) {
            return response()->json([
                'success' => false,
                'error'   => 'authToken and applicationNumber are required',
            ]);
        }

        try {
            $client = Http::withOptions([
                'verify'  => false,
                'timeout' => 30,
            ])->withHeaders([
                'swskey'        => $this->projectId,
                'Authorization' => 'Bearer ' . $authToken,
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
            ]);

            $response = $client->post($this->baseUrl . '/api/UnitRegistration/getapplicationdetail', [
                'applicationNumber' => $applicationNumber,
            ]);

            return response()->json([
                'success'     => $response->successful(),
                'http_status' => $response->status(),
                'body'        => $response->body(),
                'json'        => $response->json() ?? ['error' => 'Invalid JSON response'],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success'     => false,
                'error'       => $e->getMessage(),
                'http_status' => 500,
            ]);
        }
    }

    private function handleListUserRepo($authToken, $repoType = null)
    {
        if (! $authToken) {
            return response()->json([
                'success' => false,
                'error'   => 'authToken is required',
            ]);
        }

        try {
            $url = $this->baseUrl . '/api/SwsService/listuserrepo';
            if ($repoType) {
                $url .= '/' . $repoType;
            }

            $client = Http::withOptions([
                'verify'  => false,
                'timeout' => 30,
            ])->withHeaders([
                'swskey'        => $this->projectId,
                'Authorization' => 'Bearer ' . $authToken,
                'Accept'        => 'application/json',
            ]);

            $response = $client->get($url);

            return response()->json([
                'success'     => $response->successful(),
                'http_status' => $response->status(),
                'body'        => $response->body(),
                'json'        => $response->json() ?? ['error' => 'Invalid JSON response'],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success'     => false,
                'error'       => $e->getMessage(),
                'http_status' => 500,
            ]);
        }
    }

    private function handleGetDistricts()
    {
        try {
            $client = Http::withOptions([
                'verify'  => false,
                'timeout' => 30,
            ])->withHeaders([
                'Accept' => 'application/json',
            ]);

            $response = $client->get($this->baseUrl . '/api/SwsService/getdistricts');

            return response()->json([
                'success'     => $response->successful(),
                'http_status' => $response->status(),
                'body'        => $response->body(),
                'json'        => $response->json() ?? ['error' => 'Invalid JSON response'],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success'     => false,
                'error'       => $e->getMessage(),
                'http_status' => 500,
            ]);
        }
    }

    private function handleGetStatusCodeList()
    {
        try {
            $client = Http::withOptions([
                'verify'  => false,
                'timeout' => 30,
            ])->withHeaders([
                'Accept' => 'application/json',
            ]);

            $response = $client->get($this->baseUrl . '/api/SwsService/getstatuscodelist');

            return response()->json([
                'success'     => $response->successful(),
                'http_status' => $response->status(),
                'body'        => $response->body(),
                'json'        => $response->json() ?? ['error' => 'Invalid JSON response'],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success'     => false,
                'error'       => $e->getMessage(),
                'http_status' => 500,
            ]);
        }
    }

    private function handleUpdateStatus($data)
    {
        try {
            $client = Http::withOptions([
                'verify'  => false,
                'timeout' => 30,
            ])->withHeaders([
                'swskey'       => $this->projectId,
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
            ]);

            // Prepare the status update data
            $statusData = [
                'swsApplicationNo'            => $data['swsApplicationNo'] ?? 0,
                'applicationNoInProject'      => $data['applicationNoInProject'] ?? '',
                'districtId'                  => $data['districtId'] ?? '',
                'swsApplicationStatusCode'    => $data['swsApplicationStatusCode'] ?? 1,
                'statusDescriptionInProject'  => $data['statusDescriptionInProject'] ?? '',
                'lastAction'                  => $data['lastAction'] ?? '',
                'actionTakenName'             => $data['actionTakenName'] ?? '',
                'actionTakenDesignation'      => $data['actionTakenDesignation'] ?? '',
                'lastActionDate'              => $data['lastActionDate'] ?? now()->toISOString(),
                'anyOtherRemark'              => $data['anyOtherRemark'] ?? '',
                'isCertificateProvided'       => $data['isCertificateProvided'] ?? 0,
                'projectCertificateNumber'    => $data['projectCertificateNumber'] ?? '',
                'inspectionDate'              => $data['inspectionDate'] ?? null,
                'applicationSubmissionDate'   => $data['applicationSubmissionDate'] ?? null,
                'applicationResubmissionDate' => $data['applicationResubmissionDate'] ?? null,
                'objectionDate'               => $data['objectionDate'] ?? null,
                'rejectionDate'               => $data['rejectionDate'] ?? null,
                'approvalDate'                => $data['approvalDate'] ?? null,
                'isModelVerified'             => $data['isModelVerified'] ?? false,
                'message'                     => $data['message'] ?? '',
                'documentList'                => $data['documentList'] ?? [],
                'certificateAmendmentNo'      => $data['certificateAmendmentNo'] ?? 0,
                'isAnySubsidyProvided'        => $data['isAnySubsidyProvided'] ?? 0,
                'subsidyAmountInRs'           => $data['subsidyAmountInRs'] ?? 0,
            ];

            $response = $client->post($this->baseUrl . '/api/SwsService/updatestatus', $statusData);

            return response()->json([
                'success'     => $response->successful(),
                'http_status' => $response->status(),
                'body'        => $response->body(),
                'json'        => $response->json() ?? ['error' => 'Invalid JSON response'],
            ]);

        } catch (\Exception $e) {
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
            throw new \Exception('All decryption attempts failed');
        }

        return $results;
    }
}
