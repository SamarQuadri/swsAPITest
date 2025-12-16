<?php
namespace App\Http\Controllers;

use App\Services\SwsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SwsServiceController extends Controller
{
    private SwsService $swsService;

    public function __construct(SwsService $swsService)
    {
        $this->swsService = $swsService;
    }

    /**
     * Proxy endpoint to get SWS profile from Delhi government API
     */
    public function getSwsProfile(Request $request): JsonResponse
    {
        Log::info('Received SWS profile request', $request->all());

        // Validate request
        $request->validate([
            'swsAuthToken' => 'required|string',
        ]);

        $swsAuthToken = $request->input('swsAuthToken');

        // Call the actual SWS API
        $result = $this->swsService->getSwsProfile($swsAuthToken);

        if ($result['success']) {
            return response()->json([
                'success'   => true,
                'message'   => 'Profile retrieved successfully',
                'data'      => $result['data'],
                'timestamp' => now()->toISOString(),
            ]);
        }

        return response()->json([
            'success'     => false,
            'error'       => $result['error'],
            'http_status' => $result['http_status'] ?? 500,
            'timestamp'   => now()->toISOString(),
        ], $result['http_status'] ?? 500);
    }

    /**
     * Test endpoint to verify SWS integration
     */
    public function testSwsIntegration(Request $request): JsonResponse
    {
        $testToken = "CRZPlgsdLCEImQZ%2FyshDyTX3ltzWDweEfzN4raEslr350Lh3%2BTcjaWxOwOtClp0ey9Ij%2FpOhVlnwr2BCXnFl9NxdEkfukJJbnncH0m4%2Fws8pCpZROsuCrW%2BeXSrG%2BuxxObqtfzGsOg%2FWFsOKFHkhCw%3D%3D";

        $result = $this->swsService->getSwsProfile($testToken);

        return response()->json([
            'integration_test' => true,
            'sws_api_response' => $result,
            'environment'      => [
                'project_id_configured' => ! empty(env('SWS_PROJECT_ID')),
                'base_url_configured'   => ! empty(env('SWS_BASE_URL')),
                'key_configured'        => ! empty(env('SWS_AES_KEY')),
                'iv_configured'         => ! empty(env('SWS_IV')),
            ],
            'timestamp'        => now()->toISOString(),
        ]);
    }
}
