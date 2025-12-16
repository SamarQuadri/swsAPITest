<?php
namespace App\Http\Controllers;

use App\Services\SwsApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SwsController extends Controller
{
    private SwsApiService $swsService;

    public function __construct(SwsApiService $swsService)
    {
        $this->swsService = $swsService;
    }

    /**
     * Handle incoming SWS token (when user is redirected from SWS)
     */
    public function handleSwsRedirect(Request $request): JsonResponse
    {
        Log::info('SWS Redirect Received', $request->all());

        // Get token from query parameter (as per manual section 4.2)
        $encryptedToken = $request->get('token');

        if (! $encryptedToken) {
            return response()->json([
                'success' => false,
                'error'   => 'No token provided',
            ], 400);
        }

        // Step 1: Decrypt the token
        $decryptedToken = $this->swsService->decryptSwsToken($encryptedToken);

        if (! $decryptedToken) {
            return response()->json([
                'success' => false,
                'error'   => 'Token decryption failed',
            ], 400);
        }

        // Step 2: Get user profile
        $profileResult = $this->swsService->getSwsProfile($decryptedToken['auth_token']);

        if (! $profileResult['success']) {
            return response()->json([
                'success' => false,
                'error'   => 'Failed to get profile: ' . ($profileResult['error'] ?? 'Unknown error'),
            ], 400);
        }

        // Step 3: Get application details (if application ID is present)
        $applicationDetail = null;
        if (! empty($decryptedToken['application_id'])) {
            $appDetailResult = $this->swsService->getApplicationDetail(
                $profileResult['data']['authToken'] ?? '',
                $decryptedToken['application_id']
            );

            if ($appDetailResult['success']) {
                $applicationDetail = $appDetailResult['data'];
            }
        }

        return response()->json([
            'success'             => true,
            'message'             => 'SWS integration successful',
            'decrypted_token'     => $decryptedToken,
            'user_profile'        => $profileResult['data'],
            'application_details' => $applicationDetail,
            'timestamp'           => now()->toISOString(),
        ]);
    }

    /**
     * Test SWS integration
     */
    public function testSwsIntegration(): JsonResponse
    {
        $result = $this->swsService->testIntegration();

        return response()->json([
            'integration_test' => true,
            'result'           => $result,
            'environment'      => [
                'base_url'    => env('SWS_BASE_URL'),
                'project_id'  => env('SWS_PROJECT_ID'),
                'has_aes_key' => ! empty(env('SWS_AES_KEY')),
                'has_iv'      => ! empty(env('SWS_IV')),
            ],
        ]);
    }

    /**
     * Direct profile API call
     */
    public function getProfileDirect(Request $request): JsonResponse
    {
        $request->validate([
            'swsAuthToken' => 'required|string',
        ]);

        $result = $this->swsService->getSwsProfile($request->input('swsAuthToken'));

        if ($result['success']) {
            return response()->json($result['data']);
        }

        return response()->json([
            'success' => false,
            'error'   => $result['error'],
        ], $result['http_status'] ?? 500);
    }
}
